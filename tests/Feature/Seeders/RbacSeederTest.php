<?php

namespace Tests\Feature\Seeders;

use App\Enums\PermissionKey;
use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Upgrading a database seeded with the old "feature.action" permissions: grants are translated to
 * the granular "area:feature:action" keys, obsolete rows are removed and re-running is harmless.
 */
class RbacSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_permissions_table_matches_the_enum_with_indonesian_names_and_groups(): void
    {
        $this->seed(RbacSeeder::class);

        foreach (PermissionKey::cases() as $key) {
            $permission = Permission::query()->where('slug', $key->value)->sole();
            $this->assertSame($key->label(), $permission->name);
            $this->assertSame($key->group(), $permission->group);
        }
    }

    public function test_obsolete_permissions_are_removed_with_their_grants(): void
    {
        $role = Role::factory()->create();
        $role->permissions()->attach(Permission::factory()->create(['slug' => 'something.old']));

        $this->seed(RbacSeeder::class);

        $this->assertDatabaseMissing('permissions', ['slug' => 'something.old']);
        $this->assertSame(0, $role->permissions()->count());
    }

    public function test_custom_role_keeps_what_its_legacy_permissions_allowed(): void
    {
        $role = $this->legacyRole(['bookings.manage', 'sales.correct']);

        $this->seed(RbacSeeder::class);

        $this->assertEqualsCanonicalizing([
            'dashboard:bookings:view', 'dashboard:bookings:create', 'dashboard:bookings:extend', 'dashboard:bookings:cancel',
            'dashboard:booking-requests:view', 'dashboard:booking-requests:confirm', 'dashboard:booking-requests:reject',
            'dashboard:sale-corrections:view', 'dashboard:sale-corrections:create',
        ], $role->permissions()->pluck('slug')->all());
        $this->assertDatabaseMissing('permissions', ['slug' => 'bookings.manage']);
    }

    public function test_dashboard_view_translates_to_home_and_own_profile(): void
    {
        $role = $this->legacyRole(['dashboard.view', 'dashboard.finance']);

        $this->seed(RbacSeeder::class);

        $this->assertEqualsCanonicalizing([
            'dashboard:home:view', 'dashboard:profile:view', 'dashboard:profile:update',
            'dashboard:reports:view', 'dashboard:finance:view',
        ], $role->permissions()->pluck('slug')->all());
    }

    public function test_legacy_worker_role_gets_the_new_defaults_plus_its_extra_grants(): void
    {
        $worker = $this->legacyRole(['dashboard.view', 'animals.view', 'weights.manage', 'health.manage', 'qr.manage'], [
            'slug' => Role::WORKER_SLUG,
            'is_system' => true,
        ]);

        $this->seed(RbacSeeder::class);

        $expected = [
            ...array_map(fn (PermissionKey $key): string => $key->value, PermissionKey::workerDefaults()),
            'dashboard:qr:view', 'dashboard:qr:create', 'dashboard:qr:update', 'dashboard:qr:assign',
            'dashboard:qr:release', 'dashboard:qr:delete', 'dashboard:qr:print',
        ];
        $this->assertEqualsCanonicalizing($expected, $worker->permissions()->pluck('slug')->all());
    }

    public function test_owner_role_ends_up_with_every_permission_after_an_upgrade(): void
    {
        $this->legacyRole(['animals.view'], ['slug' => Role::OWNER_SLUG, 'is_system' => true, 'is_owner' => true]);

        $this->seed(RbacSeeder::class);

        $this->assertEqualsCanonicalizing(
            PermissionKey::values(),
            Role::query()->where('slug', Role::OWNER_SLUG)->sole()->permissions()->pluck('slug')->all(),
        );
    }

    public function test_reseeding_after_the_upgrade_preserves_later_customisation(): void
    {
        $role = $this->legacyRole(['weights.manage']);
        $this->seed(RbacSeeder::class);
        $role->permissions()->detach(Permission::query()->where('slug', 'dashboard:weights:delete')->sole());

        $this->seed(RbacSeeder::class);

        $this->assertNotContains('dashboard:weights:delete', $role->permissions()->pluck('slug')->all());
        $this->assertContains('dashboard:weights:create', $role->permissions()->pluck('slug')->all());
    }

    public function test_upgrade_migration_runs_the_seeder_only_for_an_existing_permission_catalogue(): void
    {
        $migration = require database_path('migrations/2026_12_15_120000_upgrade_permissions_to_feature_keys.php');

        $migration->up();
        $this->assertSame(0, Permission::query()->count());

        $role = $this->legacyRole(['animals.view']);
        $migration->up();

        $this->assertEqualsCanonicalizing(PermissionKey::values(), Permission::query()->pluck('slug')->all());
        $this->assertContains('dashboard:animals:view', $role->permissions()->pluck('slug')->all());
    }

    /**
     * A role holding old-style permission rows, as created by the previous RbacSeeder.
     *
     * @param  list<string>  $slugs
     * @param  array<string, mixed>  $attributes
     */
    private function legacyRole(array $slugs, array $attributes = []): Role
    {
        $role = Role::factory()->create($attributes);

        foreach ($slugs as $slug) {
            $permission = Permission::query()->firstOrCreate(['slug' => $slug], ['name' => $slug, 'group' => 'Lama']);
            $role->permissions()->attach($permission);
        }

        return $role;
    }
}
