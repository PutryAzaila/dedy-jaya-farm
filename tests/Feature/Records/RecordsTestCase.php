<?php

namespace Tests\Feature\Records;

use App\Enums\PermissionKey;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Shared helpers for the records module (weights, health records, tasks).
 */
abstract class RecordsTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    protected function owner(): User
    {
        return User::factory()->owner()->create();
    }

    protected function worker(): User
    {
        return User::factory()->worker()->create();
    }

    /**
     * A user whose only role grants the given permissions.
     */
    protected function userWith(PermissionKey ...$permissions): User
    {
        $role = Role::query()->create([
            'slug' => 'uji-'.fake()->unique()->lexify('??????'),
            'name' => 'Peran uji',
            'is_system' => false,
            'is_owner' => false,
        ]);
        $role->permissions()->sync(Permission::query()
            ->whereIn('slug', array_map(fn (PermissionKey $permission): string => $permission->value, $permissions))
            ->pluck('id'));

        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $user;
    }

    /**
     * Staff who may look at animals and their records but not record anything.
     */
    protected function viewer(): User
    {
        return $this->userWith(PermissionKey::HomeView, PermissionKey::AnimalsView, PermissionKey::WeightsView, PermissionKey::HealthView);
    }

    /**
     * Worker who may also delete (and undo deleting) weight and health records.
     */
    protected function recordKeeper(): User
    {
        return $this->userWith(...PermissionKey::workerDefaults(), ...[PermissionKey::WeightsDelete, PermissionKey::HealthDelete]);
    }
}
