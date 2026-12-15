<?php

namespace App\Policies;

use App\Enums\PermissionKey;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Roles & permissions, with the owner-role restriction. Owners pass every ability via
 * Gate::before (AuthorizationServiceProvider).
 *
 * Rules that depend on the submitted data or on the role's state stay in RoleManagementService:
 * which permissions an editor may tick ("grant-permission", 403) and that system roles or roles
 * still in use cannot be deleted (422).
 */
class RolePolicy
{
    public const string OWNER_ROLE_MESSAGE = 'Hanya pemilik yang bisa mengubah peran Pemilik.';

    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionKey::RolesView);
    }

    public function view(User $user, Role $role): bool
    {
        return $user->hasPermission(PermissionKey::RolesView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionKey::RolesCreate);
    }

    /**
     * The owner role is editable only by owners ("manage-owners").
     */
    public function update(User $user, Role $role): Response
    {
        if (! $user->hasPermission(PermissionKey::RolesUpdate)) {
            return Response::deny();
        }

        return $role->is_owner && Gate::forUser($user)->denies('manage-owners')
            ? Response::deny(self::OWNER_ROLE_MESSAGE)
            : Response::allow();
    }

    public function delete(User $user, Role $role): bool
    {
        return $user->hasPermission(PermissionKey::RolesDelete);
    }

    /**
     * Give this role to an account or take it away: the owner role needs "manage-owners"; any
     * other role may only bundle permissions the actor holds ("grant-permission"), so managing
     * users never leads to more access.
     */
    public function assign(User $user, Role $role): bool
    {
        $gate = Gate::forUser($user);

        if ($role->is_owner) {
            return $gate->allows('manage-owners');
        }

        return $role->loadMissing('permissions')->permissions
            ->every(fn (Permission $permission): bool => $gate->allows('grant-permission', $permission->slug));
    }
}
