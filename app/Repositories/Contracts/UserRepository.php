<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use App\Repositories\Eloquent\EloquentUserRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Persistence and queries for staff accounts (users) and their role links.
 */
#[Bind(EloquentUserRepository::class)]
interface UserRepository
{
    public function findByEmail(string $email): ?User;

    /**
     * Staff list for the users management page: owners first, then by name.
     *
     * @param  array{q?: ?string, status?: ?string}  $filters  status: active|inactive|null (all)
     * @return LengthAwarePaginator<int, User>
     */
    public function paginate(array $filters, int $perPage = 30): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<int>  $roleIds
     */
    public function create(array $attributes, array $roleIds): User;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $user, array $attributes): User;

    /**
     * @param  list<int>  $roleIds
     */
    public function syncRoles(User $user, array $roleIds): void;

    /**
     * Re-read the user row with a write lock (call inside a transaction).
     */
    public function lockForUpdate(User $user): User;

    /**
     * Number of active users holding an owner role, locking those rows (call inside a transaction).
     */
    public function countActiveOwnersForUpdate(): int;

    public function ownerExists(): bool;

    /**
     * Forget "remember me" tokens and stored sessions so the user is signed out everywhere
     * (except the session id given, e.g. the device that just changed its own password).
     */
    public function signOutEverywhere(User $user, ?string $exceptSessionId = null): void;

    /**
     * Load the roles (with their permission slugs) shown on the users page and used for the
     * "may the actor manage this account" check.
     */
    public function loadForDisplay(User $user): User;
}
