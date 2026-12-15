<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private const string PASSWORD = 'Rahasia!2026';

    protected function setUp(): void
    {
        parent::setUp();

        // Sanctum only starts a session for requests that come from the SPA itself.
        $this->withHeader('Referer', config('app.url'));
    }

    private function makeUser(array $attributes = []): User
    {
        return User::factory()->worker()->create(['email' => 'budi@contoh.test', 'password' => self::PASSWORD, ...$attributes]);
    }

    public function test_login_page_renders_with_form_and_is_noindex(): void
    {
        $this->get('/dashboard/masuk')
            ->assertOk()
            ->assertSee('data-page="auth/login"', false)
            ->assertSee('Ingat saya')
            ->assertSee('Lupa kata sandi? Minta pemilik peternakan membuatkan kata sandi baru.')
            ->assertDontSee('lupa-sandi')
            ->assertSee('noindex', false);
    }

    public function test_self_service_password_reset_is_not_available(): void
    {
        $user = $this->makeUser();

        $this->assertFalse(Route::has('password.request'));
        $this->assertFalse(Route::has('password.reset'));
        $this->get('/dashboard/lupa-sandi')->assertNotFound();
        $this->get('/dashboard/lupa-sandi/token-apa-saja')->assertNotFound();
        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertNotFound();
        $this->postJson('/api/v1/auth/reset-password', [
            'token' => 'x', 'email' => $user->email, 'password' => 'SandiBaru!2026', 'password_confirmation' => 'SandiBaru!2026',
        ])->assertNotFound();
    }

    public function test_remember_me_checkbox_starts_unchecked(): void
    {
        $script = file_get_contents(resource_path('js/pages/auth/login.js'));

        $this->assertStringContainsString('remember: false', $script);
        $this->assertStringNotContainsString('remember: true', $script);
    }

    public function test_login_page_redirects_users_that_are_already_logged_in(): void
    {
        $this->actingAs($this->makeUser())->get('/dashboard/masuk')->assertRedirect('/dashboard');
    }

    public function test_legacy_login_urls_redirect_to_the_login_page(): void
    {
        $this->get('/login')->assertRedirect('/dashboard/masuk');
        $this->get('/admin')->assertRedirect('/dashboard/masuk');
    }

    public function test_guests_opening_a_dashboard_page_are_sent_to_the_login_page(): void
    {
        $this->get('/dashboard/profil')->assertRedirect('/dashboard/masuk');
    }

    public function test_user_can_log_in_and_receives_their_profile_and_permissions(): void
    {
        $user = $this->makeUser();

        $this->postJson('/api/v1/auth/login', ['email' => 'budi@contoh.test', 'password' => self::PASSWORD])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', 'budi@contoh.test')
            ->assertJsonPath('data.is_owner', false)
            ->assertJsonPath('redirect', '/dashboard')
            ->assertJsonFragment(['dashboard:weights:create'])
            ->assertJsonPath('message', 'Selamat datang, '.$user->name.'!');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_welcome_message_is_flashed_for_the_next_page_toast(): void
    {
        $user = $this->makeUser();

        $this->postJson('/api/v1/auth/login', ['email' => 'budi@contoh.test', 'password' => self::PASSWORD])
            ->assertOk()
            ->assertSessionHas('status', 'Selamat datang, '.$user->name.'!');
    }

    public function test_email_is_matched_case_insensitively_and_trimmed(): void
    {
        $user = $this->makeUser();

        $this->postJson('/api/v1/auth/login', ['email' => '  BUDI@Contoh.test ', 'password' => self::PASSWORD])->assertOk();

        $this->assertAuthenticatedAs($user);
    }

    public function test_remember_me_sets_a_remember_token(): void
    {
        $user = $this->makeUser(['remember_token' => null]);

        $this->postJson('/api/v1/auth/login', ['email' => 'budi@contoh.test', 'password' => self::PASSWORD, 'remember' => true])->assertOk();

        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_redirect_back_to_the_requested_dashboard_page(): void
    {
        $this->makeUser();

        $this->postJson('/api/v1/auth/login', ['email' => 'budi@contoh.test', 'password' => self::PASSWORD, 'redirect' => '/dashboard/ternak?status=booked'])
            ->assertJsonPath('redirect', '/dashboard/ternak?status=booked');
    }

    public function test_redirect_to_another_site_is_ignored(): void
    {
        $this->makeUser();

        foreach (['https://jahat.test/dashboard', '//jahat.test', '/\\jahat.test', 'javascript:alert(1)', '/kambing'] as $target) {
            $this->postJson('/api/v1/auth/login', ['email' => 'budi@contoh.test', 'password' => self::PASSWORD, 'redirect' => $target])
                ->assertJsonPath('redirect', '/dashboard');
            $this->app['auth']->guard('web')->logout();
        }
    }

    public function test_wrong_password_is_rejected_with_an_indonesian_message(): void
    {
        $this->makeUser();

        $this->postJson('/api/v1/auth/login', ['email' => 'budi@contoh.test', 'password' => 'salah-sandi'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Email atau kata sandi salah.']);

        $this->assertGuest();
    }

    public function test_unknown_email_gets_the_same_message_as_a_wrong_password(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'tidak-ada@contoh.test', 'password' => 'apa-saja'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Email atau kata sandi salah.']);
    }

    public function test_inactive_user_cannot_log_in_even_with_the_right_password(): void
    {
        $user = $this->makeUser(['is_active' => false]);

        $this->postJson('/api/v1/auth/login', ['email' => 'budi@contoh.test', 'password' => self::PASSWORD])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Akun ini sudah dinonaktifkan. Hubungi pemilik peternakan.']);

        $this->assertGuest();
        $this->assertNull($user->fresh()->last_login_at);
    }

    public function test_email_and_password_are_required(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Email wajib diisi.', 'password' => 'Kata sandi wajib diisi.']);
    }

    public function test_unknown_fields_are_refused(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'a@b.test', 'password' => 'x', 'is_owner' => true])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['is_owner']);
    }

    public function test_login_is_throttled_per_ip_across_different_emails(): void
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $this->postJson('/api/v1/auth/login', ['email' => "orang{$attempt}@contoh.test", 'password' => 'salah'])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'lain@contoh.test', 'password' => 'salah'])->assertTooManyRequests();
    }

    public function test_login_is_throttled_after_five_attempts(): void
    {
        $this->makeUser();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'budi@contoh.test', 'password' => 'salah'])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'budi@contoh.test', 'password' => self::PASSWORD])
            ->assertTooManyRequests()
            ->assertJsonPath('message', 'Terlalu banyak percobaan. Coba lagi sebentar lagi.');
        $this->assertGuest();
    }

    public function test_successful_login_resets_the_attempt_counter_of_that_account(): void
    {
        $this->makeUser();

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'budi@contoh.test', 'password' => 'salah'])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'budi@contoh.test', 'password' => self::PASSWORD])->assertOk();
        $this->postJson('/api/v1/auth/logout')->assertOk();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'budi@contoh.test', 'password' => 'salah'])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'budi@contoh.test', 'password' => 'salah'])->assertTooManyRequests();
    }

    public function test_login_regenerates_the_session_id(): void
    {
        $this->makeUser();
        $this->startSession();
        $before = session()->getId();

        $this->postJson('/api/v1/auth/login', ['email' => 'budi@contoh.test', 'password' => self::PASSWORD])->assertOk();

        $this->assertNotSame($before, session()->getId());
        $this->assertTrue(session()->has('status'));
    }
}
