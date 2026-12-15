<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const string GENERIC_MESSAGE = 'Jika email tersebut terdaftar, tautan untuk membuat kata sandi baru sudah kami kirim. Periksa kotak masuk atau folder spam.';

    public function test_forgot_password_page_renders(): void
    {
        $this->get('/dashboard/lupa-sandi')->assertOk()->assertSee('data-page="auth/forgot-password"', false)->assertSee('Kirim tautan');
    }

    public function test_reset_page_renders_with_token_and_email(): void
    {
        $this->get('/dashboard/lupa-sandi/token-abc?email=budi@contoh.test')
            ->assertOk()
            ->assertSee('data-page="auth/reset-password"', false)
            ->assertSee('token-abc')
            ->assertSee('budi@contoh.test');
    }

    public function test_reset_link_is_emailed_to_an_active_user(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'budi@contoh.test']);

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'budi@contoh.test'])
            ->assertOk()
            ->assertJsonPath('message', self::GENERIC_MESSAGE);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $mail = $notification->toMail($user);

            return str_contains($mail->actionUrl, '/dashboard/lupa-sandi/'.$notification->token)
                && $mail->subject === 'Buat kata sandi baru';
        });
    }

    public function test_reset_mail_is_signed_with_the_saved_farm_name(): void
    {
        app(SettingsService::class)->set(['farm_name' => 'Peternakan Makmur']);
        $user = User::factory()->create(['email' => 'budi@contoh.test']);

        $mail = (new ResetPassword('token-abc'))->toMail($user);

        $this->assertStringContainsString('Peternakan Makmur', (string) $mail->salutation);
        $this->assertStringNotContainsString(config('app.name'), (string) $mail->salutation);
    }

    public function test_unknown_or_inactive_email_gets_the_same_answer_and_no_email(): void
    {
        Notification::fake();
        $inactive = User::factory()->inactive()->create(['email' => 'nonaktif@contoh.test']);

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'tidak-ada@contoh.test'])->assertOk()->assertJsonPath('message', self::GENERIC_MESSAGE);
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nonaktif@contoh.test'])->assertOk()->assertJsonPath('message', self::GENERIC_MESSAGE);

        Notification::assertNotSentTo($inactive, ResetPassword::class);
    }

    public function test_forgot_password_requires_a_valid_email(): void
    {
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'bukan-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Email tidak valid.']);
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        $user = User::factory()->create(['email' => 'budi@contoh.test']);
        $token = Password::createToken($user);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token,
            'email' => 'budi@contoh.test',
            'password' => 'SandiBaru!2026',
            'password_confirmation' => 'SandiBaru!2026',
        ])->assertOk()->assertJsonPath('message', 'Kata sandi baru sudah disimpan. Silakan masuk.');

        $this->assertTrue(Hash::check('SandiBaru!2026', $user->fresh()->password));
    }

    public function test_reset_signs_the_account_out_on_every_device(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create(['email' => 'budi@contoh.test', 'remember_token' => 'token-lama']);
        DB::table('sessions')->insert(['id' => 'sesi-dicuri', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->getTimestamp()]);
        $token = Password::createToken($user);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token,
            'email' => 'budi@contoh.test',
            'password' => 'SandiBaru!2026',
            'password_confirmation' => 'SandiBaru!2026',
        ])->assertOk();

        $this->assertNotSame('token-lama', $user->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-dicuri']);
    }

    public function test_link_sent_before_the_account_was_deactivated_no_longer_works(): void
    {
        $user = User::factory()->create(['email' => 'budi@contoh.test', 'password' => 'SandiLama!2026']);
        $token = Password::createToken($user);
        $user->forceFill(['is_active' => false])->save();

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token,
            'email' => 'budi@contoh.test',
            'password' => 'SandiBaru!2026',
            'password_confirmation' => 'SandiBaru!2026',
        ])->assertUnprocessable();

        $this->assertTrue(Hash::check('SandiLama!2026', $user->fresh()->password));
    }

    public function test_forgot_password_is_rate_limited(): void
    {
        foreach (range(1, 3) as $attempt) {
            $this->postJson('/api/v1/auth/forgot-password', ['email' => 'budi@contoh.test'])->assertOk();
        }

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'budi@contoh.test'])->assertTooManyRequests();
    }

    public function test_reset_page_escapes_the_email_from_the_link(): void
    {
        $this->get('/dashboard/lupa-sandi/token-abc?email='.urlencode('"><script>alert(1)</script>'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_invalid_token_is_rejected(): void
    {
        User::factory()->create(['email' => 'budi@contoh.test']);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => 'palsu',
            'email' => 'budi@contoh.test',
            'password' => 'SandiBaru!2026',
            'password_confirmation' => 'SandiBaru!2026',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email' => 'Tautan untuk membuat kata sandi baru sudah tidak berlaku. Minta tautan baru.']);
    }

    public function test_reset_requires_confirmation(): void
    {
        $this->postJson('/api/v1/auth/reset-password', ['token' => 'x', 'email' => 'budi@contoh.test', 'password' => 'SandiBaru!2026', 'password_confirmation' => 'beda'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password' => 'Konfirmasi kata sandi tidak cocok.']);
    }
}
