<?php

namespace App\Repositories\Eloquent;

use App\Models\Role;
use App\Repositories\Contracts\RoleRepository;
use Illuminate\Database\Eloquent\Collection;

class EloquentRoleRepository implements RoleRepository
{
    /**
     * @return Collection<int, Role>
     */
    public function allWithDetails(): Collection
    {
        return Role::query()
            ->with('permissions:id,slug')
            ->withCount('users')
            ->orderByDesc('is_owner')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Role>
     */
    public function options(): Collection
    {
        return Role::query()
            ->with('permissions:id,slug')
            ->orderByDesc('is_owner')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get(['id', 'slug', 'name', 'description', 'is_owner', 'is_system']);
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Role>
     */
    public function findMany(array $ids): Collection
    {
        return Role::query()->with('permissions:id,slug')->whereKey($ids)->get();
    }

    public function loadDetails(Role $role): Role
    {
        return $role->load('permissions:id,slug')->loadCount('users');
    }

    public function ownerRole(): ?Role
    {
        return Role::query()->where('is_owner', true)->orderBy('id')->first();
    }

    public function slugExists(string $slug): bool
    {
        return Role::query()->where('slug', $slug)->exists();
    }

    /**
     * @param  array{slug: string, name: string, description: ?string}  $attributes
     * @param  list<int>  $permissionIds
     */
    public function create(array $attributes, array $permissionIds): Role
    {
        $role = new Role;
        $role->forceFill([...$attributes, 'is_system' => false, 'is_owner' => false])->save();
        $role->permissions()->sync($permissionIds);

        return $role;
    }

    /**
     * @param  array{name: string, description: ?string}  $attributes
     * @param  list<int>  $permissionIds
     */
    public function update(Role $role, array $attributes, array $permissionIds): Role
    {
        $role->forceFill($attributes)->save();
        $role->permissions()->sync($permissionIds);
        $role->unsetRelation('permissions');

        return $role;
    }

    public function lockForUpdate(Role $role): Role
    {
        return Role::query()->whereKey($role->getKey())->lockForUpdate()->firstOrFail();
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Role>
     */
    public function lockManyForUpdate(array $ids): Collection
    {
        return Role::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get();
    }

    public function usersCount(Role $role): int
    {
        return $role->users()->count();
    }

    public function delete(Role $role): void
    {
        $role->permissions()->detach();
        $role->delete();
    }
}
