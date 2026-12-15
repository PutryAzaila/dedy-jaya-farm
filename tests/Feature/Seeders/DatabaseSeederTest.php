<?php

namespace Tests\Feature\Seeders;

use App\Enums\PermissionKey;
use App\Enums\Species;
use App\Models\Breed;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_every_permission_from_the_enum(): void
    {
        $this->seed();

        $this->assertEqualsCanonicalizing(PermissionKey::values(), Permission::query()->pluck('slug')->all());
    }

    public function test_seeds_owner_role_with_all_permissions_and_worker_with_defaults(): void
    {
        $this->seed();

        $owner = Role::query()->where('slug', 'pemilik')->sole();
        $worker = Role::query()->where('slug', 'pekerja')->sole();

        $this->assertTrue($owner->is_owner);
        $this->assertTrue($owner->is_system);
        $this->assertSame(count(PermissionKey::cases()), $owner->permissions()->count());
        $this->assertFalse($worker->is_owner);
        $this->assertTrue($worker->is_system);
        $this->assertEqualsCanonicalizing(
            array_map(fn (PermissionKey $permission): string => $permission->value, PermissionKey::workerDefaults()),
            $worker->permissions()->pluck('slug')->all(),
        );
    }

    public function test_seeds_breeds_for_both_species_with_search_aliases(): void
    {
        $this->seed();

        $etawa = Breed::query()->where('slug', 'peranakan-etawa')->sole();
        $limousin = Breed::query()->where('slug', 'limousin')->sole();

        $this->assertSame(Species::Goat, $etawa->species);
        $this->assertContains('pe', $etawa->aliases);
        $this->assertSame(Species::Cow, $limousin->species);
        $this->assertContains('limosin', $limousin->aliases);
    }

    public function test_creates_no_users_so_the_setup_wizard_can_run(): void
    {
        $this->seed();

        $this->assertSame(0, User::query()->count());
    }

    public function test_seeding_twice_does_not_duplicate_rows(): void
    {
        $this->seed();
        $counts = [Permission::query()->count(), Role::query()->count(), Breed::query()->count()];

        $this->seed();

        $this->assertSame($counts, [Permission::query()->count(), Role::query()->count(), Breed::query()->count()]);
    }

    public function test_reseeding_keeps_owner_permissions_complete_but_preserves_worker_customisation(): void
    {
        $this->seed();
        $worker = Role::query()->where('slug', 'pekerja')->sole();
        $worker->permissions()->attach(Permission::query()->where('slug', 'dashboard:qr:view')->sole());

        $this->seed();

        $this->assertContains('dashboard:qr:view', $worker->permissions()->pluck('slug')->all());
    }
}
