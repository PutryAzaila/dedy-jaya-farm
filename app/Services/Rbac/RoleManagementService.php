<?php

namespace App\Services\Rbac;

use App\Enums\PermissionKey;
use App\Exceptions\BusinessRuleException;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Policies\RolePolicy;
use App\Repositories\Contracts\PermissionRepository;
use App\Repositories\Contracts\RoleRepository;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Roles & permissions management (dashboard:roles:*).
 * - is_system / is_owner are never set through here (new roles are always custom);
 * - the owner role is editable only by owners (RolePolicy::update) and always keeps every permission;
 * - an editor may only add or remove permissions they hold themselves ("grant-permission");
 * - system roles and roles still in use cannot be deleted.
 */
class RoleManagementService
{
    public function __construct(
        private readonly RoleRepository $roles,
        private readonly PermissionRepository $permissions,
    ) {}

    /**
     * @return Collection<int, Role>
     */
    public function list(): Collection
    {
        return $this->roles->allWithDetails();
    }

    /**
     * @return Collection<int, Role>
     */
    public function options(): Collection
    {
        return $this->roles->options();
    }

    public function show(Role $role): Role
    {
        return $this->roles->loadDetails($role);
    }

    /**
     * Permissions grouped per area and feature (PermissionKey order), with Indonesian labels;
     * each permission is flagged with whether the actor may grant it.
     *
     * @return list<array{area: string, area_label: string, feature: string, group: string, permissions: list<array{slug: string, action: string, name: string, grantable: bool}>}>
     */
    public function permissionGroups(User $actor): array
    {
        $names = $this->permissions->all()->mapWithKeys(fn (Permission $permission): array => [$permission->slug => $permission->name]);
        $gate = Gate::forUser($actor);
        $groups = [];

        foreach (PermissionKey::cases() as $key) {
            $groupKey = $key->area().':'.$key->feature();

            $groups[$groupKey] ??= [
                'area' => $key->area(),
                'area_label' => $key->areaLabel(),
                'feature' => $key->feature(),
                'group' => $key->group(),
                'permissions' => [],
            ];

            $groups[$groupKey]['permissions'][] = [
                'slug' => $key->value,
                'action' => $key->action(),
                'name' => $names[$key->value] ?? $key->label(),
                'grantable' => $gate->allows('grant-permission', $key),
            ];
        }

        return array_values($groups);
    }

    /**
     * @param  array{name: string, description?: ?string, permissions: list<string>}  $data
     */
    public function create(User $actor, array $data): Role
    {
        $slugs = $this->uniqueSlugs($data['permissions']);
        $this->authorizePermissionChanges($actor, $slugs);

        return DB::transaction(fn (): Role => $this->roles->loadDetails($this->roles->create([
            'slug' => $this->uniqueSlug($data['name']),
            'name' => trim($data['name']),
            'description' => $this->cleanDescription($data['description'] ?? null),
        ], array_values($this->permissions->idsForSlugs($slugs)))));
    }

    /**
     * @param  array{name: string, description?: ?string, permissions: list<string>}  $data
     */
    public function update(User $actor, Role $role, array $data): Role
    {
        if ($role->is_owner) {
            $this->authorizeOwnerRole($actor);
            $slugs = PermissionKey::values();
        } else {
            $slugs = $this->uniqueSlugs($data['permissions']);
            $current = $role->permissions()->pluck('slug')->all();
            $this->authorizePermissionChanges($actor, array_merge(array_diff($slugs, $current), array_diff($current, $slugs)));
        }

        return DB::transaction(function () use ($role, $data, $slugs): Role {
            $role = $this->roles->lockForUpdate($role);

            return $this->roles->loadDetails($this->roles->update($role, [
                'name' => trim($data['name']),
                'description' => $this->cleanDescription($data['description'] ?? null),
            ], array_values($this->permissions->idsForSlugs($slugs))));
        });
    }

    public function delete(User $actor, Role $role): void
    {
        if (! $role->isDeletable()) {
            throw BusinessRuleException::withMessages(['role' => 'Peran bawaan sistem tidak bisa dihapus.']);
        }

        DB::transaction(function () use ($role): void {
            $role = $this->roles->lockForUpdate($role);
            $usersCount = $this->roles->usersCount($role);

            if ($usersCount > 0) {
                throw BusinessRuleException::withMessages([
                    'role' => "Peran ini masih dipakai oleh {$usersCount} pengguna. Pindahkan mereka ke peran lain terlebih dahulu.",
                ]);
            }

            $this->roles->delete($role);
        });
    }

    /**
     * What the acting user may do with a listed role.
     *
     * @return array{update: bool, delete: bool}
     */
    public function abilitiesFor(User $actor, Role $role): array
    {
        $gate = Gate::forUser($actor);
        $canEdit = ! $role->is_owner || $gate->allows('manage-owners');

        return [
            'update' => $gate->allows('update', $role),
            'delete' => $canEdit && $role->isDeletable() && $gate->allows('delete', $role),
        ];
    }

    /**
     * @param  list<string>  $changedSlugs  permissions being added or removed
     *
     * @throws AuthorizationException
     */
    private function authorizePermissionChanges(User $actor, array $changedSlugs): void
    {
        $refused = array_values(array_filter(
            array_unique($changedSlugs),
            fn (string $slug): bool => Gate::forUser($actor)->denies('grant-permission', $slug),
        ));

        if ($refused === []) {
            return;
        }

        $labels = array_map(fn (string $slug): string => PermissionKey::from($slug)->label(), $refused);

        throw new AuthorizationException('Anda tidak bisa memberi atau mencabut hak akses yang tidak Anda miliki: '.implode(', ', $labels).'.');
    }

    /**
     * Same owner-role rule as RolePolicy::update, repeated so the service never edits the owner
     * role for a non-owner.
     *
     * @throws AuthorizationException
     */
    private function authorizeOwnerRole(User $actor): void
    {
        if (Gate::forUser($actor)->denies('manage-owners')) {
            throw new AuthorizationException(RolePolicy::OWNER_ROLE_MESSAGE);
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'peran';
        $slug = $base;
        $suffix = 2;

        while ($this->roles->slugExists($slug)) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /**
     * @param  array<string>  $slugs
     * @return list<string>
     */
    private function uniqueSlugs(array $slugs): array
    {
        return array_values(array_unique($slugs));
    }

    private function cleanDescription(?string $description): ?string
    {
        $description = trim((string) $description);

        return $description === '' ? null : $description;
    }
}
