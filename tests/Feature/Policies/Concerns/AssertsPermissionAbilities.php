<?php

namespace Tests\Feature\Policies\Concerns;

use App\Enums\PermissionKey;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Gate;

/**
 * Checks that a policy ability or gate follows its PermissionKey cases: the owner passes (Gate::before),
 * Pekerja passes only through its default permissions, a custom role holding exactly the needed
 * permission passes, a role holding every other permission and an inactive holder are refused.
 * Needs the RbacSeeder (owner / worker roles).
 */
trait AssertsPermissionAbilities
{
    /**
     * @param  Closure(): mixed  $arguments  builds the gate arguments (model, class name or list)
     * @param  list<PermissionKey>  $permissions  any one of them grants the ability, or all of them when $needsAll
     */
    protected function assertAbilityFollowsPermissions(string $ability, Closure $arguments, array $permissions, bool $needsAll = false): void
    {
        $arguments = $arguments();
        $allows = fn (User $user): bool => Gate::forUser($user)->allows($ability, $arguments);
        $workerHolds = array_filter($permissions, fn (PermissionKey $permission): bool => in_array($permission, PermissionKey::workerDefaults(), true));

        $this->assertTrue($allows(User::factory()->owner()->create()), "{$ability}: owner");
        $this->assertSame(
            $needsAll ? count($workerHolds) === count($permissions) : $workerHolds !== [],
            $allows(User::factory()->worker()->create()),
            "{$ability}: Pekerja",
        );

        foreach ($needsAll ? [$permissions] : array_map(fn (PermissionKey $permission): array => [$permission], $permissions) as $granted) {
            $this->assertTrue($allows($this->userWith($granted)), "{$ability}: role with ".$this->slugs($granted));
        }

        $others = array_values(array_filter(PermissionKey::cases(), fn (PermissionKey $permission): bool => ! in_array($permission, $permissions, true)));
        $this->assertFalse($allows($this->userWith($others)), "{$ability}: role with every other permission");
        $this->assertFalse($allows($this->userWith($permissions, active: false)), "{$ability}: inactive holder");
        $this->assertFalse($allows(User::factory()->owner()->inactive()->create()), "{$ability}: inactive owner");

        if ($needsAll) {
            foreach ($permissions as $missing) {
                $partial = array_values(array_filter($permissions, fn (PermissionKey $permission): bool => $permission !== $missing));
                $this->assertFalse($allows($this->userWith($partial)), "{$ability}: role without {$missing->value}");
            }
        }
    }

    /**
     * @param  list<PermissionKey>  $permissions
     */
    protected function userWith(array $permissions, bool $active = true): User
    {
        $role = Role::factory()->create();
        $role->permissions()->sync(Permission::query()->whereIn('slug', array_map(fn (PermissionKey $permission): string => $permission->value, $permissions))->pluck('id'));
        $user = $active ? User::factory()->create() : User::factory()->inactive()->create();
        $user->roles()->attach($role);

        return $user;
    }

    /**
     * @param  list<PermissionKey>  $permissions
     */
    private function slugs(array $permissions): string
    {
        return implode(', ', array_map(fn (PermissionKey $permission): string => $permission->value, $permissions));
    }
}
