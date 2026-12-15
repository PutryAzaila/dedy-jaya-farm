<?php

namespace App\Repositories\Contracts;

use App\Models\Role;
use App\Repositories\Eloquent\EloquentRoleRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Database\Eloquent\Collection;

/**
 * Roles and their permission links.
 */
#[Bind(EloquentRoleRepository::class)]
interface RoleRepository
{
    /**
     * All roles with permissions and member counts: owner role first, then system roles, then by name.
     *
     * @return Collection<int, Role>
     */
    public function allWithDetails(): Collection;

    /**
     * Light list for pickers (id, slug, name, description, is_owner) with permission slugs.
     *
     * @return Collection<int, Role>
     */
    public function options(): Collection;

    /**
     * Roles by id with their permission slugs.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Role>
     */
    public function findMany(array $ids): Collection;

    public function loadDetails(Role $role): Role;

    public function ownerRole(): ?Role;

    public function slugExists(string $slug): bool;

    /**
     * @param  array{slug: string, name: string, description: ?string}  $attributes
     * @param  list<int>  $permissionIds
     */
    public function create(array $attributes, array $permissionIds): Role;

    /**
     * @param  array{name: string, description: ?string}  $attributes
     * @param  list<int>  $permissionIds
     */
    public function update(Role $role, array $attributes, array $permissionIds): Role;

    public function lockForUpdate(Role $role): Role;

    /**
     * Lock the given roles (ascending id, so concurrent callers cannot deadlock); roles already deleted are missing from the result.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Role>
     */
    public function lockManyForUpdate(array $ids): Collection;

    public function usersCount(Role $role): int;

    public function delete(Role $role): void;
}
