<?php

namespace Tests\Feature\Services\Rbac;

use App\Enums\PermissionKey;
use App\Exceptions\BusinessRuleException;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Rbac\RoleManagementService;
use App\Services\Rbac\UserManagementService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * RoleManagementService and UserManagementService against the database.
 */
class RbacServicesTest extends TestCase
{
    use RefreshDatabase;

    private function roles(): RoleManagementService
    {
        return app(RoleManagementService::class);
    }

    private function users(): UserManagementService
    {
        return app(UserManagementService::class);
    }

    /**
     * @param  list<PermissionKey>  $permissions
     */
    private function userWith(array $permissions): User
    {
        User::factory()->owner()->create();
        $role = Role::factory()->create();
        $role->permissions()->sync(Permission::query()->whereIn('slug', array_map(fn (PermissionKey $key): string => $key->value, $permissions))->pluck('id'));
        $user = User::factory()->create();
        $user->roles()->attach($role);
        $user->flushPermissionCache();

        return $user;
    }

    private function errorsOf(callable $callback): array
    {
        try {
            $callback();
        } catch (BusinessRuleException $exception) {
            return $exception->errors();
        }

        $this->fail('Expected a BusinessRuleException.');
    }

    public function test_permission_groups_cover_every_permission_key_once_in_enum_order(): void
    {
        $owner = User::factory()->owner()->create();

        $groups = $this->roles()->permissionGroups($owner);
        $slugs = collect($groups)->flatMap(fn (array $group): array => array_column($group['permissions'], 'slug'))->all();

        $this->assertSame(PermissionKey::values(), $slugs);

        foreach ($groups as $group) {
            $this->assertNotSame('', $group['group']);
            $this->assertNotSame('', $group['area_label']);

            foreach ($group['permissions'] as $permission) {
                $this->assertStringStartsWith($group['area'].':'.$group['feature'].':', $permission['slug']);
                $this->assertSame(PermissionKey::from($permission['slug'])->action(), $permission['action']);
                $this->assertTrue($permission['grantable']);
                $this->assertNotSame('', $permission['name']);
            }
        }
    }

    public function test_permissions_endpoint_returns_select_all_ready_groups(): void
    {
        $response = $this->actingAs(User::factory()->owner()->create())->getJson('/api/v1/permissions')->assertOk();

        $response->assertJsonStructure(['data' => [['area', 'area_label', 'feature', 'group', 'permissions' => [['slug', 'action', 'name', 'grantable']]]]]);
        $this->assertCount(count(PermissionKey::cases()), collect($response->json('data'))->flatMap(fn (array $group): array => $group['permissions']));
        $this->assertSame('Ternak', collect($response->json('data'))->firstWhere('feature', 'animals')['group']);
    }

    public function test_editor_cannot_create_a_role_with_permissions_they_do_not_hold(): void
    {
        $editor = $this->userWith([PermissionKey::RolesCreate, PermissionKey::AnimalsView]);

        try {
            $this->roles()->create($editor, ['name' => 'Kasir', 'permissions' => [PermissionKey::SalesCreate->value]]);
            $this->fail('Granting an unheld permission must be refused.');
        } catch (AuthorizationException $exception) {
            $this->assertStringContainsString('tidak Anda miliki', $exception->getMessage());
        }

        $this->assertDatabaseMissing('roles', ['name' => 'Kasir']);

        $role = $this->roles()->create($editor, ['name' => 'Pengamat', 'description' => '  ', 'permissions' => [PermissionKey::AnimalsView->value]]);
        $this->assertSame([PermissionKey::AnimalsView->value], $role->permissions->pluck('slug')->all());
        $this->assertNull($role->description);
    }

    public function test_system_roles_and_roles_in_use_cannot_be_deleted(): void
    {
        $owner = User::factory()->owner()->create();
        $system = Role::query()->where('slug', Role::WORKER_SLUG)->sole();
        $used = Role::factory()->create();
        User::factory()->create()->roles()->attach($used);
        $unused = Role::factory()->create();

        $this->assertSame(['role' => ['Peran bawaan sistem tidak bisa dihapus.']], $this->errorsOf(fn () => $this->roles()->delete($owner, $system)));
        $this->assertSame(['role' => ['Peran ini masih dipakai oleh 1 pengguna. Pindahkan mereka ke peran lain terlebih dahulu.']], $this->errorsOf(fn () => $this->roles()->delete($owner, $used)));

        $this->roles()->delete($owner, $unused);

        $this->assertModelExists($system);
        $this->assertModelExists($used);
        $this->assertModelMissing($unused);
    }

    public function test_abilities_for_a_role_follow_the_actor_permissions(): void
    {
        $owner = User::factory()->owner()->create();
        $ownerRole = Role::query()->where('slug', Role::OWNER_SLUG)->sole();
        $custom = Role::factory()->create();
        $editor = $this->userWith([PermissionKey::RolesView, PermissionKey::RolesUpdate]);

        $this->assertSame(['update' => true, 'delete' => false], $this->roles()->abilitiesFor($owner, $ownerRole));
        $this->assertSame(['update' => true, 'delete' => true], $this->roles()->abilitiesFor($owner, $custom));
        $this->assertSame(['update' => true, 'delete' => false], $this->roles()->abilitiesFor($editor, $custom));
        $this->assertSame(['update' => false, 'delete' => false], $this->roles()->abilitiesFor($editor, $ownerRole));
    }

    public function test_create_user_normalizes_input_and_hashes_the_password(): void
    {
        $owner = User::factory()->owner()->create();
        $worker = Role::query()->where('slug', Role::WORKER_SLUG)->sole();

        $user = $this->users()->create($owner, ['name' => ' Sari ', 'email' => ' Sari@Contoh.TEST ', 'phone' => '0812 3456', 'password' => 'Rahasia!2026', 'role_ids' => [$worker->id, $worker->id]]);

        $this->assertSame('Sari', $user->name);
        $this->assertSame('sari@contoh.test', $user->email);
        $this->assertSame('08123456', $user->phone);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('Rahasia!2026', $user->password));
        $this->assertSame([$worker->id], $user->roles->modelKeys());
    }

    public function test_the_last_active_owner_cannot_lose_the_owner_role_or_be_deactivated(): void
    {
        $owner = User::factory()->owner()->create();
        $worker = Role::query()->where('slug', Role::WORKER_SLUG)->sole();
        $other = User::factory()->owner()->create();

        $this->users()->deactivate($owner, $other);
        $this->assertFalse($other->fresh()->is_active);

        $this->assertArrayHasKey('role_ids', $this->errorsOf(fn () => $this->users()->update($owner, $owner, ['name' => $owner->name, 'email' => $owner->email, 'role_ids' => [$worker->id]])));
        $this->assertSame(['user' => ['Anda tidak bisa menonaktifkan akun Anda sendiri.']], $this->errorsOf(fn () => $this->users()->deactivate($owner, $owner)));
        $this->assertTrue($owner->fresh()->isOwner());
    }

    public function test_activate_and_reset_password_of_another_user(): void
    {
        $owner = User::factory()->owner()->create();
        $target = User::factory()->worker()->inactive()->create();

        $this->assertTrue($this->users()->activate($owner, $target)->is_active);

        $this->users()->resetPassword($owner, $target, 'PasswordBaru!2026');
        $this->assertTrue(Hash::check('PasswordBaru!2026', $target->fresh()->password));
    }

    public function test_non_owner_cannot_manage_an_owner_account(): void
    {
        $manager = $this->userWith([PermissionKey::UsersView, PermissionKey::UsersUpdate, PermissionKey::UsersDeactivate]);
        $owner = User::query()->whereHas('roles', fn ($query) => $query->where('is_owner', true))->firstOrFail();

        $this->assertFalse($this->users()->canManageAccount($manager, $owner));
        $this->expectException(AuthorizationException::class);
        $this->users()->deactivate($manager, $owner);
    }

    public function test_user_list_is_paginated_by_thirty_and_filters_by_status(): void
    {
        User::factory()->owner()->create();
        User::factory()->count(31)->create();
        User::factory()->inactive()->count(2)->create();

        $page = $this->users()->list([]);
        $this->assertSame(30, $page->perPage());
        $this->assertSame(34, $page->total());
        $this->assertSame(2, $this->users()->list(['status' => 'inactive'])->total());

        $this->actingAs(User::factory()->owner()->create())
            ->getJson('/api/v1/users?page=2')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonCount(5, 'data');
    }
}
