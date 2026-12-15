<?php

namespace App\Services\Rbac;

use App\Enums\PermissionKey;
use App\Exceptions\BusinessRuleException;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Repositories\Contracts\RoleRepository;
use App\Repositories\Contracts\UserRepository;
use App\Services\Auth\AuthService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Staff accounts management (dashboard:users:*) with anti-escalation rules:
 * - only owners ("manage-owners") may give/remove the owner role or touch an owner account;
 * - a manager may only give or take away roles whose permissions they hold themselves
 *   ("grant-permission"), so user management alone never leads to more access;
 * - a manager may only edit, deactivate or reset the password of accounts whose access
 *   is within their own (otherwise they could take that account over);
 * - there is always at least one active owner;
 * - nobody deactivates their own account.
 */
class UserManagementService
{
    public const string OWNER_ONLY_MESSAGE = 'Hanya pemilik yang bisa mengubah akun atau peran pemilik.';

    public const string HIGHER_ACCESS_MESSAGE = 'Akun ini punya hak akses yang tidak Anda miliki. Minta pemilik untuk mengubahnya.';

    public function __construct(
        private readonly UserRepository $users,
        private readonly RoleRepository $roles,
    ) {}

    /**
     * @param  array{q?: ?string, status?: ?string}  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function list(array $filters): LengthAwarePaginator
    {
        return $this->users->paginate($filters);
    }

    public function show(User $user): User
    {
        return $this->users->loadForDisplay($user);
    }

    /**
     * @param  array{name: string, email: string, phone?: ?string, password: string, role_ids: list<int>}  $data
     */
    public function create(User $actor, array $data): User
    {
        $roleIds = $this->uniqueIds($data['role_ids']);
        $this->authorizeRoleChanges($actor, $this->roles->findMany($roleIds));

        return DB::transaction(function () use ($data, $roleIds): User {
            $this->lockAssignableRoles($roleIds);

            return $this->users->loadForDisplay($this->users->create([
                'name' => trim($data['name']),
                'email' => mb_strtolower(trim($data['email'])),
                'phone' => AuthService::normalizePhone($data['phone'] ?? null),
                'password' => $data['password'],
                'is_active' => true,
            ], $roleIds));
        });
    }

    /**
     * @param  array{name: string, email: string, phone?: ?string, role_ids: list<int>}  $data
     */
    public function update(User $actor, User $target, array $data): User
    {
        $this->users->loadForDisplay($target);
        $this->authorizeAccount($actor, $target);

        $roleIds = $this->uniqueIds($data['role_ids']);
        $currentIds = $target->roles->modelKeys();
        $changedIds = array_values(array_merge(array_diff($roleIds, $currentIds), array_diff($currentIds, $roleIds)));
        $this->authorizeRoleChanges($actor, $this->roles->findMany($changedIds));

        $wasOwner = $this->hasOwnerRole($target);
        $willBeOwner = $this->roles->findMany($roleIds)->contains(fn (Role $role): bool => $role->is_owner);

        return DB::transaction(function () use ($target, $data, $roleIds, $wasOwner, $willBeOwner): User {
            $target = $this->users->lockForUpdate($target);
            $this->lockAssignableRoles($roleIds);

            if ($wasOwner && ! $willBeOwner && $target->is_active && $this->users->countActiveOwnersForUpdate() <= 1) {
                throw BusinessRuleException::withMessages([
                    'role_ids' => 'Harus ada minimal satu pemilik yang aktif. Jadikan orang lain pemilik terlebih dahulu.',
                ]);
            }

            $this->users->update($target, [
                'name' => trim($data['name']),
                'email' => mb_strtolower(trim($data['email'])),
                'phone' => AuthService::normalizePhone($data['phone'] ?? null),
            ]);
            $this->users->syncRoles($target, $roleIds);

            return $this->users->loadForDisplay($target);
        });
    }

    /**
     * Lock the roles being assigned so a concurrent role delete waits (and then sees the new member)
     * and an assignment cannot attach a role that was just deleted. Call inside a transaction.
     *
     * @param  list<int>  $roleIds
     */
    private function lockAssignableRoles(array $roleIds): void
    {
        if ($roleIds === []) {
            return;
        }

        if ($this->roles->lockManyForUpdate($roleIds)->count() !== count($roleIds)) {
            throw BusinessRuleException::withMessages(['role_ids' => 'Salah satu peran yang dipilih sudah dihapus. Muat ulang halaman lalu pilih lagi.']);
        }
    }

    public function deactivate(User $actor, User $target): User
    {
        if ($actor->is($target)) {
            throw BusinessRuleException::withMessages(['user' => 'Anda tidak bisa menonaktifkan akun Anda sendiri.']);
        }

        $this->users->loadForDisplay($target);
        $this->authorizeAccount($actor, $target);
        $isOwner = $this->hasOwnerRole($target);

        return DB::transaction(function () use ($target, $isOwner): User {
            $target = $this->users->lockForUpdate($target);

            if (! $target->is_active) {
                return $this->users->loadForDisplay($target);
            }

            if ($isOwner && $this->users->countActiveOwnersForUpdate() <= 1) {
                throw BusinessRuleException::withMessages([
                    'user' => 'Harus ada minimal satu pemilik yang aktif. Jadikan orang lain pemilik terlebih dahulu.',
                ]);
            }

            $this->users->update($target, ['is_active' => false]);
            $this->users->signOutEverywhere($target);

            return $this->users->loadForDisplay($target);
        });
    }

    public function activate(User $actor, User $target): User
    {
        $this->users->loadForDisplay($target);
        $this->authorizeAccount($actor, $target);

        $this->users->update($target, ['is_active' => true]);

        return $this->users->loadForDisplay($target);
    }

    /**
     * @param  ?string  $currentSessionId  the actor's session, kept when they reset their own password
     */
    public function resetPassword(User $actor, User $target, string $password, ?string $currentSessionId = null): void
    {
        $this->users->loadForDisplay($target);
        $this->authorizeAccount($actor, $target);

        $this->users->update($target, ['password' => $password]);
        $this->users->signOutEverywhere($target, $actor->is($target) ? $currentSessionId : null);
    }

    /**
     * What the acting user may do with a listed account (drives the UI buttons).
     * Expects the target's roles with their permissions loaded (UserRepository::loadForDisplay).
     *
     * @return array{update: bool, deactivate: bool, reset_password: bool}
     */
    public function abilitiesFor(User $actor, User $target): array
    {
        $canTouch = $this->canManageAccount($actor, $target);
        $gate = Gate::forUser($actor);

        return [
            'update' => $canTouch && $gate->allows(PermissionKey::UsersUpdate->value),
            'deactivate' => $canTouch && ! $actor->is($target) && $gate->allows(PermissionKey::UsersDeactivate->value),
            'reset_password' => $canTouch && $gate->allows(PermissionKey::UsersResetPassword->value),
        ];
    }

    /**
     * Owner roles need "manage-owners"; any other role only bundles permissions the actor holds.
     * Expects the role's permissions loaded.
     */
    public function canAssignRole(User $actor, Role $role): bool
    {
        $gate = Gate::forUser($actor);

        if ($role->is_owner) {
            return $gate->allows('manage-owners');
        }

        return $role->permissions->every(fn (Permission $permission): bool => $gate->allows('grant-permission', $permission->slug));
    }

    /**
     * The actor may change an account only if it holds no access beyond the actor's own.
     */
    public function canManageAccount(User $actor, User $target): bool
    {
        return $target->roles->every(fn (Role $role): bool => $this->canAssignRole($actor, $role));
    }

    public function hasOwnerRole(User $user): bool
    {
        return $user->roles->contains(fn (Role $role): bool => $role->is_owner);
    }

    /**
     * @throws AuthorizationException
     */
    private function authorizeAccount(User $actor, User $target): void
    {
        if (! $this->canManageAccount($actor, $target)) {
            throw new AuthorizationException($this->hasOwnerRole($target) ? self::OWNER_ONLY_MESSAGE : self::HIGHER_ACCESS_MESSAGE);
        }
    }

    /**
     * @param  Collection<int, Role>  $roles  roles being given or taken away
     *
     * @throws AuthorizationException
     */
    private function authorizeRoleChanges(User $actor, Collection $roles): void
    {
        $refused = $roles->reject(fn (Role $role): bool => $this->canAssignRole($actor, $role));

        if ($refused->isEmpty()) {
            return;
        }

        if ($refused->contains(fn (Role $role): bool => $role->is_owner)) {
            throw new AuthorizationException(self::OWNER_ONLY_MESSAGE);
        }

        throw new AuthorizationException('Anda tidak bisa memberi atau mencabut peran yang punya hak akses lebih dari Anda: '.$refused->pluck('name')->implode(', ').'.');
    }

    /**
     * @param  array<int|string>  $ids
     * @return list<int>
     */
    private function uniqueIds(array $ids): array
    {
        return array_values(array_unique(array_map('intval', $ids)));
    }
}
