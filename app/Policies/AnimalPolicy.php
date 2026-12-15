<?php

namespace App\Policies;

use App\Enums\PermissionKey;
use App\Models\Animal;
use App\Models\User;

/**
 * Authorization for animals, expressed through the permission gates.
 * Owners pass every ability via Gate::before (AppServiceProvider).
 */
class AnimalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionKey::AnimalsView);
    }

    /**
     * Guests may view published, non-archived animals (sold pages stay public);
     * staff with dashboard:animals:view may view any animal.
     */
    public function view(?User $user, Animal $animal): bool
    {
        if ($user?->hasPermission(PermissionKey::AnimalsView)) {
            return true;
        }

        return $animal->is_published && $animal->status->isPubliclyAccessible();
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionKey::AnimalsCreate);
    }

    public function update(User $user, Animal $animal): bool
    {
        return $user->hasPermission(PermissionKey::AnimalsUpdate);
    }

    public function delete(User $user, Animal $animal): bool
    {
        return $user->hasPermission(PermissionKey::AnimalsDelete);
    }

    public function restore(User $user, Animal $animal): bool
    {
        return $user->hasPermission(PermissionKey::AnimalsRestore);
    }

    public function archive(User $user, Animal $animal): bool
    {
        return $user->hasPermission(PermissionKey::AnimalsArchive);
    }

    /**
     * Show or hide the animal on the public website.
     */
    public function publish(User $user, Animal $animal): bool
    {
        return $user->hasPermission(PermissionKey::AnimalsPublish);
    }

    /**
     * Permanent deletion is never offered; soft delete + restore covers mistakes.
     */
    public function forceDelete(User $user, Animal $animal): bool
    {
        return false;
    }
}
