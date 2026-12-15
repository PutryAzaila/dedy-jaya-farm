<?php

namespace App\Policies;

use App\Enums\PermissionKey;
use App\Models\Animal;
use App\Models\User;

/**
 * Animals, their trash, archive, website visibility and photos. Each ability maps to a
 * PermissionKey; owners pass every ability via Gate::before (AuthorizationServiceProvider).
 * Abilities with an optional animal are also asked class-wide (Animal::class) by bulk actions.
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

    public function delete(User $user, ?Animal $animal = null): bool
    {
        return $user->hasPermission(PermissionKey::AnimalsDelete);
    }

    /**
     * The trash list (restoring is the only thing to do there).
     */
    public function viewTrash(User $user): bool
    {
        return $user->hasPermission(PermissionKey::AnimalsRestore);
    }

    public function restore(User $user, ?Animal $animal = null): bool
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
    public function publish(User $user, ?Animal $animal = null): bool
    {
        return $user->hasPermission(PermissionKey::AnimalsPublish);
    }

    /**
     * Upload, reorder, pick the cover of and delete photos.
     */
    public function managePhotos(User $user, ?Animal $animal = null): bool
    {
        return $user->hasPermission(PermissionKey::AnimalPhotosManage);
    }

    /**
     * Booking / sale summary of the animal (and the buyer shown on it).
     */
    public function viewCommerce(User $user, ?Animal $animal = null): bool
    {
        return $user->hasAnyPermission(PermissionKey::BookingsView, PermissionKey::SalesView);
    }

    /**
     * Permanent deletion is never offered; soft delete + restore covers mistakes.
     */
    public function forceDelete(User $user, Animal $animal): bool
    {
        return false;
    }
}
