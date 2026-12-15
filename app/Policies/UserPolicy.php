<?php

namespace App\Policies;

use App\Enums\PermissionKey;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Staff accounts, with the anti-escalation rules: an account may only be changed by someone
 * who could assign every role it holds (RolePolicy::assign), so only owners touch owner
 * accounts and a manager never takes over an account with more access than their own.
 * Owners pass every ability via Gate::before (AuthorizationServiceProvider).
 *
 * Rules that depend on the submitted data or on other accounts stay in UserManagementService:
 * which roles may be given or taken away (403), keeping one active owner and not deactivating
 * yourself (422).
 */
class UserPolicy
{
    public const string OWNER_ONLY_MESSAGE = 'Hanya pemilik yang bisa mengubah akun atau peran pemilik.';

    public const string HIGHER_ACCESS_MESSAGE = 'Akun ini punya hak akses yang tidak Anda miliki. Minta pemilik untuk mengubahnya.';

    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionKey::UsersView);
    }

    public function view(User $user, User $target): bool
    {
        return $user->hasPermission(PermissionKey::UsersView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionKey::UsersCreate);
    }

    /**
     * The role picker of the user form.
     */
    public function viewRoleOptions(User $user): bool
    {
        return $user->hasAnyPermission(PermissionKey::UsersCreate, PermissionKey::UsersUpdate);
    }

    public function update(User $user, User $target): Response
    {
        return $this->withPermission($user, PermissionKey::UsersUpdate, $target);
    }

    public function deactivate(User $user, User $target): Response
    {
        return $this->withPermission($user, PermissionKey::UsersDeactivate, $target);
    }

    public function activate(User $user, User $target): Response
    {
        return $this->withPermission($user, PermissionKey::UsersDeactivate, $target);
    }

    public function resetPassword(User $user, User $target): Response
    {
        return $this->withPermission($user, PermissionKey::UsersResetPassword, $target);
    }

    /**
     * The account holds no access beyond the actor's own (every role is assignable by the actor).
     */
    public function manage(User $user, User $target): Response
    {
        $roles = $target->loadMissing('roles.permissions')->roles;

        if ($roles->every(fn (Role $role): bool => $user->can('assign', $role))) {
            return Response::allow();
        }

        return Response::deny($roles->contains(fn (Role $role): bool => $role->is_owner)
            ? self::OWNER_ONLY_MESSAGE
            : self::HIGHER_ACCESS_MESSAGE);
    }

    private function withPermission(User $user, PermissionKey $permission, User $target): Response
    {
        return $user->hasPermission($permission) ? $this->manage($user, $target) : Response::deny();
    }
}
