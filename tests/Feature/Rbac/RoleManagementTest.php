<?php

namespace Tests\Feature\Rbac;

use App\Enums\PermissionKey;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    /**
     * Non-owner who may manage roles and holds a few permissions.
     */
    private function roleManager(): User
    {
        $role = Role::factory()->create(['name' => 'Mandor']);
        $role->permissions()->attach(Permission::query()->whereIn('slug', [
            PermissionKey::RolesView->value,
            PermissionKey::RolesCreate->value,
            PermissionKey::RolesUpdate->value,
            PermissionKey::RolesDelete->value,
            PermissionKey::AnimalsView->value,
            PermissionKey::WeightsCreate->value,
        ])->pluck('id'));
        $manager = User::factory()->create();
        $manager->roles()->attach($role);

        return $manager;
    }

    private function role(string $slug): Role
    {
        return Role::query()->where('slug', $slug)->sole();
    }

    public function test_guest_and_worker_are_refused(): void
    {
        $this->getJson('/api/v1/roles')->assertUnauthorized();

        $worker = User::factory()->worker()->create();
        $this->actingAs($worker)->getJson('/api/v1/roles')->assertForbidden();
        $this->actingAs($worker)->getJson('/api/v1/permissions')->assertForbidden();
        $this->actingAs($worker)->get('/dashboard/peran')->assertForbidden();
    }

    public function test_roles_are_listed_with_counts_and_permissions(): void
    {
        $owner = User::factory()->owner()->create();
        User::factory()->worker()->count(2)->create();

        $response = $this->actingAs($owner)->getJson('/api/v1/roles')
            ->assertOk()
            ->assertJsonPath('data.0.slug', Role::OWNER_SLUG)
            ->assertJsonPath('data.0.is_owner', true)
            ->assertJsonPath('data.0.users_count', 1)
            ->assertJsonPath('data.0.abilities.delete', false)
            ->assertJsonPath('data.1.slug', Role::WORKER_SLUG)
            ->assertJsonPath('data.1.users_count', 2)
            ->assertJsonPath('data.1.is_system', true);

        $this->assertContains('dashboard:weights:create', $response->json('data.1.permissions'));
    }

    public function test_permissions_are_grouped_and_flag_what_the_editor_may_grant(): void
    {
        $response = $this->actingAs($this->roleManager())->getJson('/api/v1/permissions')->assertOk();

        $groups = collect($response->json('data'))->keyBy('feature');
        $this->assertSame(
            ['home', 'profile', 'animals', 'animal-photos', 'breeds', 'weights', 'health', 'bookings', 'booking-requests', 'sales', 'sale-corrections', 'qr', 'reports', 'finance', 'settings', 'users', 'roles'],
            $groups->keys()->all(),
        );
        $this->assertSame('dashboard', $groups['animals']['area']);
        $this->assertSame('Dashboard pengelola', $groups['animals']['area_label']);
        $this->assertSame('Ternak', $groups['animals']['group']);
        $animals = collect($groups['animals']['permissions'])->keyBy('slug');
        $this->assertTrue($animals['dashboard:animals:view']['grantable']);
        $this->assertSame('view', $animals['dashboard:animals:view']['action']);
        $this->assertFalse($animals['dashboard:animals:delete']['grantable']);
        $this->assertSame('Lihat daftar & detail ternak', $animals['dashboard:animals:view']['name']);
    }

    public function test_owner_creates_a_custom_role_with_permissions(): void
    {
        $this->actingAs(User::factory()->owner()->create())->postJson('/api/v1/roles', [
            'name' => 'Kasir Kandang',
            'description' => 'Mengurus booking',
            'permissions' => ['dashboard:bookings:view', 'dashboard:animals:view'],
        ])->assertCreated()
            ->assertJsonPath('message', 'Peran Kasir Kandang sudah dibuat.')
            ->assertJsonPath('data.slug', 'kasir-kandang')
            ->assertJsonPath('data.is_system', false)
            ->assertJsonPath('data.is_owner', false);

        $role = $this->role('kasir-kandang');
        $this->assertEqualsCanonicalizing(['dashboard:bookings:view', 'dashboard:animals:view'], $role->permissions->pluck('slug')->all());
    }

    public function test_role_slug_stays_unique_when_names_collide_after_slugging(): void
    {
        $owner = User::factory()->owner()->create();
        Role::factory()->create(['name' => 'Kasir!', 'slug' => 'kasir']);

        $this->actingAs($owner)->postJson('/api/v1/roles', ['name' => 'Kasir', 'permissions' => []])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'kasir-2');
    }

    public function test_create_validation_in_indonesian(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->postJson('/api/v1/roles', ['name' => 'Pekerja', 'permissions' => ['tidak.ada']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name' => 'Nama peran ini sudah dipakai.',
                'permissions.0' => 'Hak akses yang dipilih tidak dikenal.',
            ]);
    }

    public function test_system_and_owner_flags_cannot_be_set_through_the_api(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/roles', ['name' => 'Bos', 'permissions' => [], 'is_owner' => true, 'is_system' => true])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['is_owner', 'is_system']);

        $this->assertDatabaseMissing('roles', ['name' => 'Bos']);
    }

    public function test_editor_cannot_grant_a_permission_they_do_not_hold(): void
    {
        $this->actingAs($this->roleManager())->postJson('/api/v1/roles', ['name' => 'Penjual', 'permissions' => ['dashboard:sales:create']])
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak bisa memberi atau mencabut hak akses yang tidak Anda miliki: Catat penjualan.');
    }

    public function test_editor_may_grant_permissions_they_hold(): void
    {
        $this->actingAs($this->roleManager())->postJson('/api/v1/roles', ['name' => 'Penimbang', 'permissions' => ['dashboard:weights:create']])
            ->assertCreated();
    }

    public function test_editing_keeps_permissions_the_editor_cannot_touch(): void
    {
        $role = Role::factory()->create(['name' => 'Campuran']);
        $role->permissions()->attach(Permission::query()->whereIn('slug', ['dashboard:sales:create', 'dashboard:animals:view'])->pluck('id'));

        // Removing sales.manage (not held) is refused.
        $this->actingAs($this->roleManager())->putJson("/api/v1/roles/{$role->id}", ['name' => 'Campuran', 'permissions' => ['dashboard:animals:view']])
            ->assertForbidden();

        // Keeping sales.manage while adding weights.manage is fine.
        $this->actingAs($this->roleManager())->putJson("/api/v1/roles/{$role->id}", ['name' => 'Campuran', 'description' => null, 'permissions' => ['dashboard:sales:create', 'dashboard:animals:view', 'dashboard:weights:create']])
            ->assertOk()
            ->assertJsonPath('message', 'Peran Campuran sudah disimpan.');

        $this->assertEqualsCanonicalizing(['dashboard:sales:create', 'dashboard:animals:view', 'dashboard:weights:create'], $role->fresh()->permissions->pluck('slug')->all());
    }

    public function test_owner_edits_the_worker_role_permissions(): void
    {
        $worker = User::factory()->worker()->create();
        $this->assertFalse($worker->hasPermission('dashboard:qr:view'));

        $this->actingAs(User::factory()->owner()->create())
            ->putJson('/api/v1/roles/'.$this->role(Role::WORKER_SLUG)->id, ['name' => 'Pekerja', 'description' => 'Pekerja kandang', 'permissions' => ['dashboard:animals:view', 'dashboard:qr:view']])
            ->assertOk();

        $this->assertTrue($worker->fresh()->hasPermission('dashboard:qr:view'));
        $this->assertFalse($worker->fresh()->hasPermission('dashboard:weights:create'));
    }

    public function test_non_owner_cannot_edit_the_owner_role(): void
    {
        $this->actingAs($this->roleManager())
            ->putJson('/api/v1/roles/'.$this->role(Role::OWNER_SLUG)->id, ['name' => 'Bos', 'permissions' => []])
            ->assertForbidden();
    }

    public function test_owner_role_always_keeps_every_permission(): void
    {
        $ownerRole = $this->role(Role::OWNER_SLUG);

        $this->actingAs(User::factory()->owner()->create())
            ->putJson("/api/v1/roles/{$ownerRole->id}", ['name' => 'Pemilik Usaha', 'permissions' => ['dashboard:animals:view']])
            ->assertOk()
            ->assertJsonPath('data.name', 'Pemilik Usaha');

        $this->assertCount(count(PermissionKey::cases()), $ownerRole->fresh()->permissions);
        $this->assertTrue($ownerRole->fresh()->is_owner);
    }

    public function test_custom_role_without_users_can_be_deleted(): void
    {
        $role = Role::factory()->create(['name' => 'Sementara']);

        $this->actingAs(User::factory()->owner()->create())->deleteJson("/api/v1/roles/{$role->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Peran Sementara sudah dihapus.');

        $this->assertModelMissing($role);
    }

    public function test_system_roles_cannot_be_deleted(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->deleteJson('/api/v1/roles/'.$this->role(Role::WORKER_SLUG)->id)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role' => 'Peran bawaan sistem tidak bisa dihapus.']);
    }

    public function test_role_still_in_use_cannot_be_deleted(): void
    {
        $role = Role::factory()->create(['name' => 'Dipakai']);
        User::factory()->create()->roles()->attach($role);

        $this->actingAs(User::factory()->owner()->create())->deleteJson("/api/v1/roles/{$role->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role' => 'Peran ini masih dipakai oleh 1 pengguna. Pindahkan mereka ke peran lain terlebih dahulu.']);
    }

    public function test_missing_role_returns_404(): void
    {
        $this->actingAs(User::factory()->owner()->create())->getJson('/api/v1/roles/9999')->assertNotFound();
    }

    public function test_roles_page_shell_renders(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/peran')
            ->assertOk()
            ->assertSee('data-page="dashboard/rbac/roles"', false)
            ->assertSee('Tambah peran');
    }
}
