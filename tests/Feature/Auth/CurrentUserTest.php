<?php

namespace Tests\Feature\Auth;

use App\Enums\PermissionKey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CurrentUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_401_from_me(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized()->assertExactJson(['message' => 'Silakan masuk terlebih dahulu.']);
    }

    public function test_worker_sees_their_roles_and_exact_permissions(): void
    {
        $worker = User::factory()->worker()->create(['name' => 'Pak Slamet', 'phone' => '081234567890']);

        $response = $this->actingAs($worker)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.id', $worker->id)
            ->assertJsonPath('data.name', 'Pak Slamet')
            ->assertJsonPath('data.phone', '081234567890')
            ->assertJsonPath('data.is_owner', false)
            ->assertJsonPath('data.roles.0.name', 'Pekerja')
            ->assertJsonMissingPath('data.password');

        $this->assertEqualsCanonicalizing(
            array_map(fn (PermissionKey $key): string => $key->value, PermissionKey::workerDefaults()),
            $response->json('data.permissions'),
        );
    }

    public function test_owner_gets_every_permission(): void
    {
        $this->actingAs(User::factory()->owner()->create())->getJson('/api/v1/me')
            ->assertJsonPath('data.is_owner', true)
            ->assertJsonCount(count(PermissionKey::cases()), 'data.permissions');
    }

    public function test_user_can_update_their_own_profile(): void
    {
        $user = User::factory()->worker()->create();

        $this->actingAs($user)->putJson('/api/v1/me/profile', ['name' => 'Budi Santoso', 'email' => 'BUDI@contoh.test', 'phone' => '0812 3456 7890', 'current_password' => 'password'])
            ->assertOk()
            ->assertJsonPath('message', 'Profil Anda sudah disimpan.')
            ->assertJsonPath('data.name', 'Budi Santoso')
            ->assertJsonPath('data.email', 'budi@contoh.test');

        $this->assertSame('081234567890', $user->fresh()->phone);
    }

    public function test_profile_phone_must_contain_only_digits_and_phone_symbols(): void
    {
        $user = User::factory()->worker()->create(['phone' => '081200000000']);

        foreach (['0812-abc-7890', '0812345678901234567890'] as $phone) {
            $this->actingAs($user)->putJson('/api/v1/me/profile', ['name' => $user->name, 'email' => $user->email, 'phone' => $phone])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['phone']);
        }

        $this->actingAs($user)->putJson('/api/v1/me/profile', ['name' => $user->name, 'email' => $user->email, 'phone' => '0812-abc'])
            ->assertJsonValidationErrors(['phone' => 'Nomor HP hanya boleh berisi angka.']);

        $this->assertSame('081200000000', $user->fresh()->phone);
    }

    public function test_changing_email_requires_the_current_password(): void
    {
        $user = User::factory()->worker()->create(['email' => 'saya@contoh.test']);

        $this->actingAs($user)->putJson('/api/v1/me/profile', ['name' => 'Budi', 'email' => 'baru@contoh.test'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password' => 'Masukkan kata sandi sekarang untuk mengganti email.']);

        $this->actingAs($user)->putJson('/api/v1/me/profile', ['name' => 'Budi', 'email' => 'baru@contoh.test', 'current_password' => 'salah-sandi'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password' => 'Kata sandi salah.']);

        $this->assertSame('saya@contoh.test', $user->fresh()->email);
    }

    public function test_keeping_the_same_email_does_not_need_the_password(): void
    {
        $user = User::factory()->worker()->create(['email' => 'saya@contoh.test']);

        $this->actingAs($user)->putJson('/api/v1/me/profile', ['name' => 'Budi Baru', 'email' => 'SAYA@contoh.test'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Budi Baru');
    }

    public function test_profile_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'dipakai@contoh.test']);
        $user = User::factory()->worker()->create();

        $this->actingAs($user)->putJson('/api/v1/me/profile', ['name' => 'Budi', 'email' => 'dipakai@contoh.test'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Email ini sudah dipakai akun lain.']);
    }

    public function test_profile_keeps_own_email_and_requires_a_name(): void
    {
        $user = User::factory()->worker()->create(['email' => 'saya@contoh.test']);

        $this->actingAs($user)->putJson('/api/v1/me/profile', ['name' => '', 'email' => 'saya@contoh.test'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => 'Nama wajib diisi.'])
            ->assertJsonMissingValidationErrors(['email']);
    }

    public function test_profile_cannot_change_active_flag_or_roles(): void
    {
        $user = User::factory()->worker()->create();

        $this->actingAs($user)->putJson('/api/v1/me/profile', ['name' => 'Budi', 'email' => $user->email, 'is_active' => false, 'role_ids' => [1]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['is_active', 'role_ids.0']);
    }

    public function test_user_can_change_their_password_with_the_current_one(): void
    {
        $user = User::factory()->worker()->create(['password' => 'SandiLama!2026', 'remember_token' => 'lama']);

        $this->actingAs($user)->putJson('/api/v1/me/password', [
            'current_password' => 'SandiLama!2026',
            'password' => 'SandiBaru!2026',
            'password_confirmation' => 'SandiBaru!2026',
        ])->assertOk()->assertJsonPath('message', 'Kata sandi Anda sudah diganti.');

        $user->refresh();
        $this->assertTrue(Hash::check('SandiBaru!2026', $user->password));
        $this->assertNotSame('lama', $user->remember_token);
    }

    public function test_changing_password_signs_out_other_devices_but_keeps_this_one(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->worker()->create(['password' => 'SandiLama!2026']);
        DB::table('sessions')->insert(['id' => 'sesi-hp-lain', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->getTimestamp()]);

        $this->actingAs($user)->putJson('/api/v1/me/password', [
            'current_password' => 'SandiLama!2026',
            'password' => 'SandiBaru!2026',
            'password_confirmation' => 'SandiBaru!2026',
        ])->assertOk();

        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-hp-lain']);
        $this->getJson('/api/v1/me')->assertOk();
    }

    public function test_guest_cannot_change_profile_or_password(): void
    {
        $this->putJson('/api/v1/me/profile', ['name' => 'X', 'email' => 'x@contoh.test'])->assertUnauthorized();
        $this->putJson('/api/v1/me/password', ['current_password' => 'a', 'password' => 'b', 'password_confirmation' => 'b'])->assertUnauthorized();
    }

    public function test_changing_password_requires_the_correct_current_password(): void
    {
        $user = User::factory()->worker()->create(['password' => 'SandiLama!2026']);

        $this->actingAs($user)->putJson('/api/v1/me/password', [
            'current_password' => 'keliru',
            'password' => 'SandiBaru!2026',
            'password_confirmation' => 'SandiBaru!2026',
        ])->assertUnprocessable()->assertJsonValidationErrors(['current_password' => 'Kata sandi sekarang tidak cocok.']);
    }

    public function test_new_password_must_be_confirmed_and_at_least_eight_characters(): void
    {
        $user = User::factory()->worker()->create(['password' => 'SandiLama!2026']);

        $this->actingAs($user)->putJson('/api/v1/me/password', [
            'current_password' => 'SandiLama!2026',
            'password' => 'pendek',
            'password_confirmation' => 'lain',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        $this->assertStringContainsString('minimal 8 karakter', $this->actingAs($user)->putJson('/api/v1/me/password', [
            'current_password' => 'SandiLama!2026',
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ])->json('errors.password.0'));
    }

    public function test_profile_page_shell_renders_for_logged_in_users(): void
    {
        $this->actingAs(User::factory()->worker()->create())
            ->get('/dashboard/profil')
            ->assertOk()
            ->assertSee('data-page="dashboard/profile"', false)
            ->assertSee('Ganti kata sandi');
    }
}
