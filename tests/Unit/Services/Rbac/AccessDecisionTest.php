<?php

namespace Tests\Unit\Services\Rbac;

use App\Enums\PermissionKey;
use App\Exceptions\BusinessRuleException;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Repositories\Contracts\RoleRepository;
use App\Repositories\Contracts\UserRepository;
use App\Services\Rbac\UserManagementService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * "grant-permission" / "manage-owners" decisions and last-owner protection, with fake users and repositories.
 */
class AccessDecisionTest extends TestCase
{
    private MockInterface $users;

    private MockInterface $roles;

    protected function setUp(): void
    {
        parent::setUp();

        $this->users = Mockery::mock(UserRepository::class);
        $this->roles = Mockery::mock(RoleRepository::class);
    }

    private function service(): UserManagementService
    {
        return new UserManagementService($this->users, $this->roles);
    }

    /**
     * @param  list<string>  $permissions
     */
    private function user(array $permissions, bool $owner = false, int $id = 1, bool $active = true): User
    {
        /** @var User&MockInterface $user */
        $user = Mockery::mock(User::class)->makePartial();
        $user->id = $id;
        $user->is_active = $active;
        $user->shouldReceive('hasPermission')->andReturnUsing(
            fn (PermissionKey|string $key): bool => $owner || in_array($key instanceof PermissionKey ? $key->value : $key, $permissions, true),
        );
        $user->shouldReceive('isOwner')->andReturn($owner);
        $user->setRelation('roles', new Collection);

        return $user;
    }

    /**
     * @param  list<string>  $permissionSlugs
     */
    private function role(array $permissionSlugs, bool $owner = false, int $id = 10): Role
    {
        $role = (new Role)->forceFill(['is_owner' => $owner]);
        $role->id = $id;

        return $role->setRelation('permissions', new Collection(array_map(
            fn (string $slug): Permission => (new Permission)->forceFill(['slug' => $slug]),
            $permissionSlugs,
        )));
    }

    public function test_grant_permission_gate_follows_what_the_actor_holds(): void
    {
        $actor = $this->user([PermissionKey::AnimalsView->value]);

        $this->assertTrue(Gate::forUser($actor)->allows('grant-permission', PermissionKey::AnimalsView));
        $this->assertTrue(Gate::forUser($actor)->allows('grant-permission', PermissionKey::AnimalsView->value));
        $this->assertFalse(Gate::forUser($actor)->allows('grant-permission', PermissionKey::UsersUpdate));
    }

    public function test_manage_owners_gate_is_for_owners_only(): void
    {
        $this->assertTrue(Gate::forUser($this->user([], owner: true))->allows('manage-owners'));
        $this->assertFalse(Gate::forUser($this->user([PermissionKey::UsersUpdate->value]))->allows('manage-owners'));
    }

    public function test_owner_role_can_only_be_assigned_by_an_owner(): void
    {
        $ownerRole = $this->role([], owner: true);

        $this->assertTrue($this->service()->canAssignRole($this->user([], owner: true), $ownerRole));
        $this->assertFalse($this->service()->canAssignRole($this->user([PermissionKey::UsersUpdate->value]), $ownerRole));
    }

    public function test_a_role_is_assignable_only_when_every_permission_in_it_is_held_by_the_actor(): void
    {
        $actor = $this->user([PermissionKey::AnimalsView->value]);

        $this->assertTrue($this->service()->canAssignRole($actor, $this->role([PermissionKey::AnimalsView->value])));
        $this->assertFalse($this->service()->canAssignRole($actor, $this->role([PermissionKey::AnimalsView->value, PermissionKey::UsersUpdate->value])));
        $this->assertTrue($this->service()->canAssignRole($actor, $this->role([])));
    }

    public function test_account_can_be_managed_only_when_all_its_roles_are_within_the_actor_access(): void
    {
        $actor = $this->user([PermissionKey::AnimalsView->value]);
        $within = $this->user([], id: 2)->setRelation('roles', new Collection([$this->role([PermissionKey::AnimalsView->value])]));
        $beyond = $this->user([], id: 3)->setRelation('roles', new Collection([
            $this->role([PermissionKey::AnimalsView->value], id: 11),
            $this->role([PermissionKey::UsersUpdate->value], id: 12),
        ]));

        $this->assertTrue($this->service()->canManageAccount($actor, $within));
        $this->assertFalse($this->service()->canManageAccount($actor, $beyond));
    }

    public function test_abilities_never_allow_deactivating_yourself(): void
    {
        $actor = $this->user([], owner: true, id: 5);

        $this->assertSame(
            ['update' => true, 'deactivate' => false, 'reset_password' => true],
            $this->service()->abilitiesFor($actor, $actor),
        );
    }

    public function test_has_owner_role_checks_the_owner_flag_of_the_loaded_roles(): void
    {
        $owner = $this->user([])->setRelation('roles', new Collection([$this->role([], owner: true)]));
        $staff = $this->user([])->setRelation('roles', new Collection([$this->role([])]));

        $this->assertTrue($this->service()->hasOwnerRole($owner));
        $this->assertFalse($this->service()->hasOwnerRole($staff));
    }

    public function test_the_last_active_owner_cannot_be_deactivated(): void
    {
        $actor = $this->user([], owner: true, id: 1);
        $target = $this->user([], owner: true, id: 2)->setRelation('roles', new Collection([$this->role([], owner: true)]));

        $this->users->shouldReceive('loadForDisplay')->andReturn($target);
        $this->users->shouldReceive('lockForUpdate')->andReturn($target);
        $this->users->shouldReceive('countActiveOwnersForUpdate')->andReturn(1);
        $this->users->shouldNotReceive('update');

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('minimal satu pemilik yang aktif');

        $this->service()->deactivate($actor, $target);
    }

    public function test_an_owner_can_be_deactivated_when_another_active_owner_exists(): void
    {
        $actor = $this->user([], owner: true, id: 1);
        $target = $this->user([], owner: true, id: 2)->setRelation('roles', new Collection([$this->role([], owner: true)]));

        $this->users->shouldReceive('loadForDisplay')->andReturn($target);
        $this->users->shouldReceive('lockForUpdate')->andReturn($target);
        $this->users->shouldReceive('countActiveOwnersForUpdate')->andReturn(2);
        $this->users->shouldReceive('update')->once();
        $this->users->shouldReceive('signOutEverywhere')->once();

        $this->assertSame($target, $this->service()->deactivate($actor, $target));
    }

    public function test_nobody_deactivates_their_own_account(): void
    {
        $actor = $this->user([], owner: true, id: 1);
        $this->users->shouldNotReceive('lockForUpdate');

        $this->expectException(BusinessRuleException::class);

        $this->service()->deactivate($actor, $actor);
    }

    public function test_a_non_owner_manager_cannot_deactivate_an_owner_account(): void
    {
        $actor = $this->user([PermissionKey::UsersUpdate->value], id: 1);
        $target = $this->user([], owner: true, id: 2)->setRelation('roles', new Collection([$this->role([], owner: true)]));

        $this->users->shouldReceive('loadForDisplay')->andReturn($target);
        $this->users->shouldNotReceive('lockForUpdate');

        $this->expectException(AuthorizationException::class);
        $this->expectExceptionMessage(UserManagementService::OWNER_ONLY_MESSAGE);

        $this->service()->deactivate($actor, $target);
    }
}
