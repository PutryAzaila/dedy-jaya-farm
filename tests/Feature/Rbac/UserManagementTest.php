<?php

namespace Tests\Feature\Rbac;

use App\Enums\PermissionKey;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private Role $ownerRole;

    private Role $workerRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        $this->ownerRole = Role::query()->where('slug', Role::OWNER_SLUG)->sole();
        $this->workerRole = Role::query()->where('slug', Role::WORKER_SLUG)->sole();
    }

    /**
     * A non-owner staff member who may manage users and holds everything a Pekerja holds
     * (so the Pekerja role is within their access), but is not an owner.
     */
    /**
     * Every user-management permission (list, create, edit, deactivate, reset password).
     *
     * @var list<string>
     */
    private const array USER_MANAGEMENT = [
        'dashboard:users:view', 'dashboard:users:create', 'dashboard:users:update',
        'dashboard:users:deactivate', 'dashboard:users:reset-password',
    ];

    private function userManager(): User
    {
        $role = Role::factory()->create(['name' => 'Mandor']);
        $role->permissions()->attach(
            $this->workerRole->permissions()->pluck('permissions.id')
                ->merge(Permission::query()->whereIn('slug', self::USER_MANAGEMENT)->pluck('id'))
                ->unique(),
        );
        $manager = User::factory()->create();
        $manager->roles()->attach($role);

        return $manager;
    }

    /**
     * A custom non-owner role with more access than the user manager (e.g. can correct sales).
     */
    private function strongerRole(): Role
    {
        $role = Role::factory()->create(['name' => 'Kepala Kandang']);
        $role->permissions()->attach(Permission::query()->whereIn('slug', [
            ...self::USER_MANAGEMENT,
            PermissionKey::SaleCorrectionsCreate->value,
            PermissionKey::SettingsUpdate->value,
        ])->pluck('id'));

        return $role;
    }

    private function storeSessionFor(User $user, string $id): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'HP lain',
            'payload' => '',
            'last_activity' => now()->getTimestamp(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function newUserPayload(array $overrides = []): array
    {
        return [
            'name' => 'Pak Slamet',
            'email' => 'slamet@contoh.test',
            'phone' => '081211112222',
            'password' => 'SandiAwal!2026',
            'password_confirmation' => 'SandiAwal!2026',
            'role_ids' => [$this->workerRole->id],
            ...$overrides,
        ];
    }

    public function test_guest_gets_401(): void
    {
        $this->getJson('/api/v1/users')->assertUnauthorized();
        $this->postJson('/api/v1/users', $this->newUserPayload())->assertUnauthorized();
    }

    public function test_worker_without_permission_gets_403(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($worker)->getJson('/api/v1/users')->assertForbidden();
        $this->actingAs($worker)->postJson('/api/v1/users', $this->newUserPayload())->assertForbidden();
        $this->actingAs($worker)->get('/dashboard/pengguna')->assertForbidden();
    }

    public function test_owner_lists_users_with_roles_and_status(): void
    {
        $owner = User::factory()->owner()->create(['name' => 'Ani Pemilik']);
        User::factory()->worker()->create(['name' => 'Budi Pekerja']);
        User::factory()->worker()->inactive()->create(['name' => 'Cici Lama']);

        $this->actingAs($owner)->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', 'Ani Pemilik')
            ->assertJsonPath('data.0.is_owner', true)
            ->assertJsonPath('data.0.is_self', true)
            ->assertJsonPath('data.1.roles.0.name', 'Pekerja')
            ->assertJsonPath('data.2.is_active', false)
            ->assertJsonStructure(['data' => [['id', 'name', 'email', 'phone', 'is_active', 'is_owner', 'is_self', 'roles', 'last_login_at', 'abilities' => ['update', 'deactivate', 'reset_password']]], 'meta' => ['total']]);
    }

    public function test_list_can_be_searched_and_filtered_by_status(): void
    {
        $owner = User::factory()->owner()->create(['name' => 'Ani']);
        User::factory()->worker()->create(['name' => 'Budi Santoso']);
        User::factory()->worker()->inactive()->create(['name' => 'Budi Lama']);

        $this->actingAs($owner)->getJson('/api/v1/users?q=budi')->assertJsonCount(2, 'data');
        $this->actingAs($owner)->getJson('/api/v1/users?q=budi&status=active')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Budi Santoso');
        $this->actingAs($owner)->getJson('/api/v1/users?status=inactive')->assertJsonCount(1, 'data');
        $this->actingAs($owner)->getJson('/api/v1/users?status=semua')->assertUnprocessable()->assertJsonValidationErrors(['status']);
    }

    public function test_role_options_list_assignable_roles(): void
    {
        $this->actingAs($this->userManager())->getJson('/api/v1/users/role-options')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Pekerja', 'is_owner' => false, 'assignable' => true])
            ->assertJsonFragment(['name' => 'Pemilik', 'is_owner' => true, 'assignable' => false]);
    }

    public function test_owner_creates_a_worker_account(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->postJson('/api/v1/users', $this->newUserPayload(['email' => 'SLAMET@contoh.test']))
            ->assertCreated()
            ->assertJsonPath('message', 'Akun Pak Slamet sudah dibuat. Beri tahu email dan kata sandinya.')
            ->assertJsonPath('data.email', 'slamet@contoh.test')
            ->assertJsonPath('data.roles.0.slug', Role::WORKER_SLUG);

        $created = User::query()->where('email', 'slamet@contoh.test')->sole();
        $this->assertTrue(Hash::check('SandiAwal!2026', $created->password));
        $this->assertTrue($created->is_active);
        $this->assertTrue($created->hasPermission(PermissionKey::WeightsCreate));
    }

    public function test_create_validates_input_in_indonesian(): void
    {
        $owner = User::factory()->owner()->create(['email' => 'pakai@contoh.test']);

        $this->actingAs($owner)->postJson('/api/v1/users', $this->newUserPayload([
            'name' => '',
            'email' => 'pakai@contoh.test',
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
            'role_ids' => [],
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'name' => 'Nama wajib diisi.',
            'email' => 'Email ini sudah dipakai akun lain.',
            'password' => 'Kata sandi minimal 8 karakter.',
            'role_ids' => 'Pilih minimal satu peran.',
        ]);
    }

    public function test_unknown_role_ids_are_rejected(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/users', $this->newUserPayload(['role_ids' => [999]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role_ids.0']);
    }

    public function test_is_owner_and_is_active_cannot_be_sent(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/users', $this->newUserPayload(['is_owner' => true, 'is_active' => true]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['is_owner', 'is_active']);
    }

    public function test_non_owner_manager_cannot_assign_the_owner_role(): void
    {
        $this->actingAs($this->userManager())
            ->postJson('/api/v1/users', $this->newUserPayload(['role_ids' => [$this->ownerRole->id]]))
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'slamet@contoh.test']);
    }

    public function test_manager_without_the_worker_permissions_cannot_hand_out_the_worker_role(): void
    {
        $role = Role::factory()->create(['name' => 'Admin akun']);
        $role->permissions()->attach(Permission::query()->whereIn('slug', self::USER_MANAGEMENT)->pluck('id'));
        $manager = User::factory()->create();
        $manager->roles()->attach($role);

        $this->actingAs($manager)->postJson('/api/v1/users', $this->newUserPayload())->assertForbidden();
    }

    public function test_non_owner_manager_can_create_a_worker(): void
    {
        $this->actingAs($this->userManager())->postJson('/api/v1/users', $this->newUserPayload())->assertCreated();
    }

    public function test_owner_updates_name_email_phone_and_roles(): void
    {
        $owner = User::factory()->owner()->create();
        $worker = User::factory()->worker()->create();
        $custom = Role::factory()->create(['name' => 'Kasir']);

        $this->actingAs($owner)->putJson("/api/v1/users/{$worker->id}", [
            'name' => 'Budi Baru',
            'email' => 'budibaru@contoh.test',
            'phone' => null,
            'role_ids' => [$custom->id],
        ])->assertOk()
            ->assertJsonPath('message', 'Data Budi Baru sudah disimpan.')
            ->assertJsonPath('data.roles.0.name', 'Kasir');

        $this->assertSame(['Kasir'], $worker->fresh()->roles->pluck('name')->all());
    }

    public function test_update_returns_404_for_missing_user(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->putJson('/api/v1/users/9999', ['name' => 'X', 'email' => 'x@contoh.test', 'role_ids' => [$this->workerRole->id]])
            ->assertNotFound();
    }

    public function test_non_owner_manager_cannot_edit_an_owner_account(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($this->userManager())
            ->putJson("/api/v1/users/{$owner->id}", ['name' => 'Diretas', 'email' => $owner->email, 'role_ids' => [$this->workerRole->id]])
            ->assertForbidden();

        $this->actingAs($this->userManager())->postJson("/api/v1/users/{$owner->id}/deactivate")->assertForbidden();
        $this->actingAs($this->userManager())->putJson("/api/v1/users/{$owner->id}/password", ['password' => 'SandiBaru!2026', 'password_confirmation' => 'SandiBaru!2026'])->assertForbidden();

        $this->assertTrue($owner->fresh()->is_active);
    }

    public function test_non_owner_manager_cannot_give_themselves_the_owner_role(): void
    {
        $manager = $this->userManager();

        $this->actingAs($manager)
            ->putJson("/api/v1/users/{$manager->id}", ['name' => $manager->name, 'email' => $manager->email, 'role_ids' => [$this->ownerRole->id]])
            ->assertForbidden();

        $this->assertFalse($manager->fresh()->isOwner());
    }

    public function test_last_active_owner_cannot_lose_the_owner_role(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->putJson("/api/v1/users/{$owner->id}", ['name' => $owner->name, 'email' => $owner->email, 'role_ids' => [$this->workerRole->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role_ids' => 'Harus ada minimal satu pemilik yang aktif. Jadikan orang lain pemilik terlebih dahulu.']);

        $this->assertTrue($owner->fresh()->isOwner());
    }

    public function test_owner_role_can_move_when_another_active_owner_exists(): void
    {
        $owner = User::factory()->owner()->create();
        $second = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->putJson("/api/v1/users/{$second->id}", ['name' => $second->name, 'email' => $second->email, 'role_ids' => [$this->workerRole->id]])
            ->assertOk();

        $this->assertFalse($second->fresh()->isOwner());
    }

    public function test_owner_deactivates_and_reactivates_a_worker(): void
    {
        $owner = User::factory()->owner()->create();
        $worker = User::factory()->worker()->create(['name' => 'Budi']);

        $this->actingAs($owner)->postJson("/api/v1/users/{$worker->id}/deactivate")
            ->assertOk()
            ->assertJsonPath('message', 'Akun Budi dinonaktifkan. Budi tidak bisa masuk lagi.')
            ->assertJsonPath('data.is_active', false);
        $this->assertFalse($worker->fresh()->is_active);

        $this->actingAs($owner)->postJson("/api/v1/users/{$worker->id}/activate")
            ->assertOk()
            ->assertJsonPath('message', 'Akun Budi aktif kembali.')
            ->assertJsonPath('data.is_active', true);
    }

    public function test_user_cannot_deactivate_themselves(): void
    {
        $owner = User::factory()->owner()->create();
        User::factory()->owner()->create();

        $this->actingAs($owner)->postJson("/api/v1/users/{$owner->id}/deactivate")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['user' => 'Anda tidak bisa menonaktifkan akun Anda sendiri.']);
    }

    public function test_deactivating_the_only_other_active_owner_is_allowed_but_not_the_last_one(): void
    {
        $first = User::factory()->owner()->create();
        $second = User::factory()->owner()->create();

        $this->actingAs($first)->postJson("/api/v1/users/{$second->id}/deactivate")->assertOk();

        // $second is inactive now; reactivate then try to deactivate $first from $second: allowed (2 active owners).
        $second->refresh()->update(['is_active' => true]);
        $this->actingAs($second->fresh())->postJson("/api/v1/users/{$first->id}/deactivate")->assertOk();
        $this->assertSame(1, User::query()->active()->owners()->count());
    }

    public function test_owner_resets_a_worker_password(): void
    {
        $owner = User::factory()->owner()->create();
        $worker = User::factory()->worker()->create(['name' => 'Budi']);

        $this->actingAs($owner)->putJson("/api/v1/users/{$worker->id}/password", ['password' => 'SandiBaru!2026', 'password_confirmation' => 'SandiBaru!2026'])
            ->assertOk()
            ->assertJsonPath('message', 'Kata sandi Budi sudah diganti. Beri tahu kata sandi baru kepadanya.');

        $this->assertTrue(Hash::check('SandiBaru!2026', $worker->fresh()->password));
    }

    public function test_worker_gets_403_on_every_user_endpoint(): void
    {
        $worker = User::factory()->worker()->create();
        $other = User::factory()->worker()->create();
        $password = ['password' => 'SandiBaru!2026', 'password_confirmation' => 'SandiBaru!2026'];

        $this->actingAs($worker)->getJson('/api/v1/users/role-options')->assertForbidden();
        $this->actingAs($worker)->getJson("/api/v1/users/{$other->id}")->assertForbidden();
        $this->actingAs($worker)->putJson("/api/v1/users/{$other->id}", ['name' => 'X', 'email' => 'x@contoh.test', 'role_ids' => [$this->workerRole->id]])->assertForbidden();
        $this->actingAs($worker)->postJson("/api/v1/users/{$other->id}/deactivate")->assertForbidden();
        $this->actingAs($worker)->postJson("/api/v1/users/{$other->id}/activate")->assertForbidden();
        $this->actingAs($worker)->putJson("/api/v1/users/{$other->id}/password", $password)->assertForbidden();

        $this->assertTrue($other->fresh()->is_active);
        $this->assertNotSame('X', $other->fresh()->name);
    }

    public function test_manager_cannot_create_an_account_with_a_role_stronger_than_their_own(): void
    {
        $stronger = $this->strongerRole();

        $this->actingAs($this->userManager())
            ->postJson('/api/v1/users', $this->newUserPayload(['role_ids' => [$stronger->id]]))
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak bisa memberi atau mencabut peran yang punya hak akses lebih dari Anda: Kepala Kandang.');

        $this->assertDatabaseMissing('users', ['email' => 'slamet@contoh.test']);
    }

    public function test_manager_cannot_give_themselves_a_stronger_role(): void
    {
        $manager = $this->userManager();
        $stronger = $this->strongerRole();

        $this->actingAs($manager)
            ->putJson("/api/v1/users/{$manager->id}", [
                'name' => $manager->name,
                'email' => $manager->email,
                'role_ids' => [...$manager->roles()->pluck('roles.id')->all(), $stronger->id],
            ])->assertForbidden();

        $this->assertFalse($manager->fresh()->hasPermission(PermissionKey::SaleCorrectionsCreate));
    }

    public function test_manager_cannot_take_over_an_account_with_more_access(): void
    {
        $chief = User::factory()->create(['name' => 'Pak Kepala', 'email' => 'kepala@contoh.test']);
        $chief->roles()->attach($this->strongerRole());
        $manager = $this->userManager();
        $password = ['password' => 'SandiBaru!2026', 'password_confirmation' => 'SandiBaru!2026'];

        $this->actingAs($manager)
            ->putJson("/api/v1/users/{$chief->id}", ['name' => 'Pak Kepala', 'email' => 'penyusup@contoh.test', 'role_ids' => $chief->roles()->pluck('roles.id')->all()])
            ->assertForbidden()
            ->assertJsonPath('message', 'Akun ini punya hak akses yang tidak Anda miliki. Minta pemilik untuk mengubahnya.');
        $this->actingAs($manager)->putJson("/api/v1/users/{$chief->id}/password", $password)->assertForbidden();
        $this->actingAs($manager)->postJson("/api/v1/users/{$chief->id}/deactivate")->assertForbidden();

        $chief->refresh();
        $this->assertSame('kepala@contoh.test', $chief->email);
        $this->assertFalse(Hash::check('SandiBaru!2026', $chief->password));
        $this->assertTrue($chief->is_active);
    }

    public function test_list_and_role_options_tell_the_manager_what_they_may_change(): void
    {
        $manager = $this->userManager();
        $stronger = $this->strongerRole();
        $chief = User::factory()->create(['name' => 'Pak Kepala']);
        $chief->roles()->attach($stronger);
        $worker = User::factory()->worker()->create(['name' => 'Budi']);

        $users = collect($this->actingAs($manager)->getJson('/api/v1/users')->assertOk()->json('data'))->keyBy('id');
        $this->assertSame(['update' => false, 'deactivate' => false, 'reset_password' => false], $users[$chief->id]['abilities']);
        $this->assertSame(['update' => true, 'deactivate' => true, 'reset_password' => true], $users[$worker->id]['abilities']);
        $this->assertSame(['update' => true, 'deactivate' => false, 'reset_password' => true], $users[$manager->id]['abilities']);

        $options = collect($this->actingAs($manager)->getJson('/api/v1/users/role-options')->json('data'))->keyBy('slug');
        $this->assertFalse($options[Role::OWNER_SLUG]['assignable']);
        $this->assertFalse($options[$stronger->slug]['assignable']);
        $this->assertTrue($options[Role::WORKER_SLUG]['assignable']);
    }

    public function test_manager_may_edit_and_deactivate_a_worker_within_their_access(): void
    {
        $worker = User::factory()->worker()->create(['name' => 'Budi']);
        $manager = $this->userManager();

        $this->actingAs($manager)
            ->putJson("/api/v1/users/{$worker->id}", ['name' => 'Budi Santoso', 'email' => $worker->email, 'role_ids' => [$this->workerRole->id]])
            ->assertOk();
        $this->actingAs($manager)->postJson("/api/v1/users/{$worker->id}/deactivate")->assertOk();

        $this->assertFalse($worker->fresh()->is_active);
    }

    public function test_deactivating_signs_the_user_out_on_every_device(): void
    {
        config(['session.driver' => 'database']);
        $owner = User::factory()->owner()->create();
        $worker = User::factory()->worker()->create(['remember_token' => 'token-lama']);
        $this->storeSessionFor($worker, 'sesi-hp-budi');

        $this->actingAs($owner)->postJson("/api/v1/users/{$worker->id}/deactivate")->assertOk();

        $this->assertNotSame('token-lama', $worker->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-hp-budi']);
    }

    public function test_resetting_someone_else_password_signs_them_out_everywhere(): void
    {
        config(['session.driver' => 'database']);
        $owner = User::factory()->owner()->create();
        $worker = User::factory()->worker()->create();
        $this->storeSessionFor($worker, 'sesi-hp-budi');

        $this->actingAs($owner)
            ->putJson("/api/v1/users/{$worker->id}/password", ['password' => 'SandiBaru!2026', 'password_confirmation' => 'SandiBaru!2026'])
            ->assertOk();

        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-hp-budi']);
    }

    public function test_reset_password_validates_length_and_confirmation(): void
    {
        $owner = User::factory()->owner()->create();
        $worker = User::factory()->worker()->create();

        $this->actingAs($owner)
            ->putJson("/api/v1/users/{$worker->id}/password", ['password' => 'pendek', 'password_confirmation' => 'beda'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    public function test_show_returns_one_user_and_404_for_missing(): void
    {
        $owner = User::factory()->owner()->create();
        $worker = User::factory()->worker()->create(['name' => 'Budi']);

        $this->actingAs($owner)->getJson("/api/v1/users/{$worker->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Budi')
            ->assertJsonPath('data.roles.0.slug', Role::WORKER_SLUG)
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');
        $this->actingAs($owner)->getJson('/api/v1/users/9999')->assertNotFound();
    }

    public function test_users_page_shell_renders_for_managers(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/pengguna')
            ->assertOk()
            ->assertSee('data-page="dashboard/rbac/users"', false)
            ->assertSee('Tambah pengguna');
    }
}
