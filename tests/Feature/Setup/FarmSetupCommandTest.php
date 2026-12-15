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

        $this->artisan('farm:setup')->expectsOutputToContain('sudah disiapkan')->assertFailed();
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
            ->expectsOutputToContain('Tidak ada pengguna')
            ->assertFailed();
    }
}
