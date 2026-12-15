<?php

namespace Tests\Feature\Setup;

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FarmSetupCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_sets_up_the_farm_and_owner_interactively(): void
    {
        $this->artisan('farm:setup')
            ->expectsQuestion('Nama peternakan', 'Peternakan CLI')
            ->expectsQuestion('Nomor WhatsApp peternakan', '081298765432')
            ->expectsQuestion('Nama pemilik', 'Pak Dedy')
            ->expectsQuestion('Email pemilik', 'dedy@contoh.test')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'SandiKuat!2026')
            ->expectsQuestion('Ulangi kata sandi', 'SandiKuat!2026')
            ->expectsOutputToContain('Peternakan sudah siap')
            ->assertSuccessful();

        $this->assertTrue(User::query()->where('email', 'dedy@contoh.test')->sole()->isOwner());
        $this->assertTrue(app(SettingsService::class)->isSetupComplete());
        $this->assertSame('Peternakan CLI', app(SettingsService::class)->farmName());
    }

    public function test_command_reports_validation_errors(): void
    {
        $this->artisan('farm:setup')
            ->expectsQuestion('Nama peternakan', 'Peternakan CLI')
            ->expectsQuestion('Nomor WhatsApp peternakan', '12')
            ->expectsQuestion('Nama pemilik', 'Pak Dedy')
            ->expectsQuestion('Email pemilik', 'dedy@contoh.test')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'SandiKuat!2026')
            ->expectsQuestion('Ulangi kata sandi', 'SandiKuat!2026')
            ->expectsOutputToContain('Nomor WhatsApp tidak valid')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_command_refuses_when_setup_is_already_done(): void
    {
        app(SettingsService::class)->markSetupComplete();

        $this->artisan('farm:setup')->expectsOutputToContain('Peternakan sudah disiapkan. Gunakan farm:reset-password jika lupa kata sandi.')->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_command_with_empty_answers_fails_with_validation_errors_and_creates_nothing(): void
    {
        $this->artisan('farm:setup')
            ->expectsQuestion('Nama peternakan', '')
            ->expectsQuestion('Nomor WhatsApp peternakan', '')
            ->expectsQuestion('Nama pemilik', '')
            ->expectsQuestion('Email pemilik', '')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', '')
            ->expectsQuestion('Ulangi kata sandi', '')
            ->expectsOutputToContain('wajib')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
        $this->assertFalse(app(SettingsService::class)->isSetupComplete());
    }

    public function test_reset_password_command_sets_a_new_password(): void
    {
        $user = User::factory()->owner()->create(['email' => 'dedy@contoh.test']);

        $this->artisan('farm:reset-password', ['email' => 'dedy@contoh.test'])
            ->expectsQuestion('Kata sandi baru (minimal 8 karakter)', 'SandiBaru!2026')
            ->expectsQuestion('Ulangi kata sandi baru', 'SandiBaru!2026')
            ->expectsOutputToContain('Kata sandi untuk dedy@contoh.test sudah diganti')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('SandiBaru!2026', $user->fresh()->password));
    }

    public function test_reset_password_command_fails_for_unknown_email(): void
    {
        $this->artisan('farm:reset-password', ['email' => 'tidak-ada@contoh.test'])
            ->expectsOutputToContain('Tidak ada pengguna dengan email tidak-ada@contoh.test.')
            ->assertFailed();
    }

    public function test_reset_password_command_refuses_a_weak_or_unconfirmed_password(): void
    {
        $user = User::factory()->owner()->create(['email' => 'dedy@contoh.test']);
        $hash = $user->password;

        $this->artisan('farm:reset-password', ['email' => 'dedy@contoh.test'])
            ->expectsQuestion('Kata sandi baru (minimal 8 karakter)', 'pendek')
            ->expectsQuestion('Ulangi kata sandi baru', 'pendek')
            ->expectsOutputToContain('8 karakter')
            ->assertFailed();

        $this->artisan('farm:reset-password', ['email' => 'dedy@contoh.test'])
            ->expectsQuestion('Kata sandi baru (minimal 8 karakter)', 'SandiBaru!2026')
            ->expectsQuestion('Ulangi kata sandi baru', 'SandiLain!2026')
            ->expectsOutputToContain('Konfirmasi kata sandi tidak cocok.')
            ->assertFailed();

        $this->assertSame($hash, $user->fresh()->password);
    }

    public function test_reset_password_of_an_inactive_account_warns_that_it_cannot_sign_in_yet(): void
    {
        $user = User::factory()->worker()->inactive()->create(['email' => 'sari@contoh.test']);

        $this->artisan('farm:reset-password', ['email' => 'sari@contoh.test'])
            ->expectsQuestion('Kata sandi baru (minimal 8 karakter)', 'SandiBaru!2026')
            ->expectsQuestion('Ulangi kata sandi baru', 'SandiBaru!2026')
            ->expectsOutputToContain('Kata sandi untuk sari@contoh.test sudah diganti')
            ->expectsOutputToContain('Akun ini sedang nonaktif')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('SandiBaru!2026', $user->fresh()->password));
        $this->assertFalse($user->fresh()->is_active);
    }
}
