<?php

namespace App\Policies;

use App\Enums\PermissionKey;
use App\Models\Breed;
use App\Models\User;

/**
 * Breeds of the "Ras Ternak" page and the breed picker of the animal form.
 * Owners pass every ability via Gate::before (AuthorizationServiceProvider).
 */
class BreedPolicy
{
    /**
     * The breeds page.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionKey::BreedsView);
    }

    /**
     * The breed list API, also used by the breed picker of the animal form.
     */
    public function lookup(User $user): bool
    {
        return $user->hasAnyPermission(PermissionKey::BreedsView, PermissionKey::AnimalsCreate, PermissionKey::AnimalsUpdate);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionKey::BreedsCreate);
    }

    public function update(User $user, Breed $breed): bool
    {
        return $user->hasPermission(PermissionKey::BreedsUpdate);
    }

    /**
     * A breed still used by animals is refused by BreedService (422), not here.
     */
    public function delete(User $user, Breed $breed): bool
    {
        return $user->hasPermission(PermissionKey::BreedsDelete);
    }
}
