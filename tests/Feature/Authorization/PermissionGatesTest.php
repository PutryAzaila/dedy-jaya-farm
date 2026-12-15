<?php

namespace Tests\Feature\Authorization;

use App\Enums\PermissionKey;
use App\Models\Animal;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Closure;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Policies\Concerns\AssertsPermissionAbilities;
use Tests\TestCase;

class PermissionGatesTest extends TestCase
{
    use AssertsPermissionAbilities, RefreshDatabase;

    /**
     * Intent gate => [gate, arguments, permissions (any one opens it)].
     *
     * @return array<string, array{0: string, 1: Closure(): mixed, 2: list<PermissionKey>}>
     */
    public static function intentGates(): array
    {
        return [
            'view-sales-area' => ['view-sales-area', fn (): array => [], PermissionKey::salesArea()],
            'view-record-picker' => ['view-record-picker', fn (): array => [], [PermissionKey::WeightsCreate, PermissionKey::HealthCreate]],
            'lookup-buyers' => ['lookup-buyers', fn (): array => [], [PermissionKey::BookingsCreate, PermissionKey::SalesCreate, PermissionKey::BookingRequestsConfirm]],
            'lookup-sale-animals' => ['lookup-sale-animals', fn (): array => [], [PermissionKey::BookingsCreate, PermissionKey::SalesCreate]],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_a_gate_is_registered_for_every_permission(): void
    {
        foreach (PermissionKey::cases() as $permission) {
            $this->assertTrue(Gate::has($permission->value), $permission->value);
        }
    }

    /**
     * @param  Closure(): mixed  $arguments
     * @param  list<PermissionKey>  $permissions
     */
    #[DataProvider('intentGates')]
    public function test_intent_gate_opens_with_any_of_its_permissions(string $gate, Closure $arguments, array $permissions): void
    {
        $this->assertAbilityFollowsPermissions($gate, $arguments, $permissions);
    }

    public function test_owner_is_allowed_every_permission(): void
    {
        $owner = User::factory()->owner()->create();

        foreach (PermissionKey::cases() as $permission) {
            $this->assertTrue(Gate::forUser($owner)->allows($permission->value), $permission->value);
        }
    }

    public function test_owner_role_bypasses_even_when_a_permission_was_unticked(): void
    {
        $owner = User::factory()->owner()->create();
        Role::query()->where('is_owner', true)->sole()->permissions()->detach();
        $owner->flushPermissionCache();

        $this->assertTrue(Gate::forUser($owner)->allows(PermissionKey::RolesUpdate->value));
    }

    public function test_worker_is_allowed_only_daily_care_permissions(): void
    {
        $worker = User::factory()->worker()->create();
        $allowed = PermissionKey::workerDefaults();

        foreach (PermissionKey::cases() as $permission) {
            $this->assertSame(
                in_array($permission, $allowed, true),
                Gate::forUser($worker)->allows($permission->value),
                $permission->value,
            );
        }
    }

    public function test_custom_role_grants_exactly_its_ticked_permissions(): void
    {
        $role = Role::factory()->create();
        $role->permissions()->attach(Permission::query()->where('slug', PermissionKey::BookingsView->value)->sole());
        $user = User::factory()->create();
        $user->roles()->attach($role);

        $this->assertTrue(Gate::forUser($user)->allows('dashboard:bookings:view'));
        $this->assertTrue($user->can(PermissionKey::BookingsView->value));
        $this->assertFalse(Gate::forUser($user)->allows('dashboard:sales:create'));
    }

    public function test_inactive_users_are_denied_everything(): void
    {
        $owner = User::factory()->owner()->inactive()->create();
        $worker = User::factory()->worker()->inactive()->create();

        $this->assertFalse(Gate::forUser($owner)->allows(PermissionKey::AnimalsView->value));
        $this->assertFalse(Gate::forUser($worker)->allows(PermissionKey::AnimalsView->value));
    }

    public function test_user_without_roles_is_denied(): void
    {
        $user = User::factory()->create();

        $this->assertFalse(Gate::forUser($user)->allows(PermissionKey::HomeView->value));
    }

    public function test_a_custom_role_can_not_become_an_owner_by_holding_every_permission(): void
    {
        $role = Role::factory()->create(['is_owner' => false]);
        $role->permissions()->attach(Permission::query()->pluck('id'));
        $user = User::factory()->create();
        $user->roles()->attach($role);

        $this->assertFalse($user->isOwner());
        $this->assertFalse(Gate::forUser($user)->allows('manage-owners'));
    }

    public function test_only_owners_may_manage_the_owner_role_and_owner_accounts(): void
    {
        $owner = User::factory()->owner()->create();
        $worker = User::factory()->worker()->create();

        $this->assertTrue(Gate::forUser($owner)->allows('manage-owners'));
        $this->assertFalse(Gate::forUser($worker)->allows('manage-owners'));
    }

    public function test_staff_can_only_grant_permissions_they_hold_themselves(): void
    {
        $role = Role::factory()->create();
        $role->permissions()->attach(Permission::query()->whereIn('slug', [
            PermissionKey::RolesUpdate->value, PermissionKey::AnimalsView->value,
        ])->pluck('id'));
        $manager = User::factory()->create();
        $manager->roles()->attach($role);

        $this->assertTrue(Gate::forUser($manager)->allows('grant-permission', PermissionKey::AnimalsView->value));
        $this->assertFalse(Gate::forUser($manager)->allows('grant-permission', PermissionKey::SaleCorrectionsCreate->value));
        $this->assertFalse(Gate::forUser($manager)->allows('grant-permission', PermissionKey::UsersUpdate));
        $this->assertTrue(Gate::forUser(User::factory()->owner()->create())->allows('grant-permission', PermissionKey::SaleCorrectionsCreate->value));
    }

    public function test_inactive_owner_gets_no_bypass(): void
    {
        $owner = User::factory()->owner()->inactive()->create();

        $this->assertFalse(Gate::forUser($owner)->allows('manage-owners'));
        $this->assertFalse(Gate::forUser($owner)->allows(PermissionKey::HomeView->value));
    }

    public function test_owner_bypass_never_grants_forbidden_abilities(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->create();

        $this->assertFalse(Gate::forUser($owner)->allows('forceDelete', $animal));
        $this->assertTrue(Gate::forUser($owner)->allows('delete', $animal));
    }
}
