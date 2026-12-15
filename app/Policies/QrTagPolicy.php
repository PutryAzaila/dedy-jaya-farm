<?php

namespace App\Policies;

use App\Enums\PermissionKey;
use App\Models\QrTag;
use App\Models\User;

/**
 * QR tags: list, create, label notes, assign to / release from animals, delete and print.
 * Owners pass every ability via Gate::before (AuthorizationServiceProvider). Abilities with an
 * optional tag are also asked class-wide (QrTag::class), e.g. by bulk actions or per-animal routes.
 */
class QrTagPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionKey::QrView);
    }

    public function view(User $user, QrTag $qrTag): bool
    {
        return $user->hasPermission(PermissionKey::QrView);
    }

    /**
     * The QR image (SVG/PNG): shown in the QR list and on the print page.
     */
    public function viewImage(User $user, QrTag $qrTag): bool
    {
        return $user->hasAnyPermission(PermissionKey::QrView, PermissionKey::QrPrint);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionKey::QrCreate);
    }

    /**
     * Create a new tag and attach it to an animal in one step.
     */
    public function createAndAssign(User $user): bool
    {
        return $user->hasPermission(PermissionKey::QrCreate) && $user->hasPermission(PermissionKey::QrAssign);
    }

    /**
     * Edit the label note.
     */
    public function update(User $user, QrTag $qrTag): bool
    {
        return $user->hasPermission(PermissionKey::QrUpdate);
    }

    public function assign(User $user, ?QrTag $qrTag = null): bool
    {
        return $user->hasPermission(PermissionKey::QrAssign);
    }

    public function release(User $user, ?QrTag $qrTag = null): bool
    {
        return $user->hasPermission(PermissionKey::QrRelease);
    }

    public function delete(User $user, ?QrTag $qrTag = null): bool
    {
        return $user->hasPermission(PermissionKey::QrDelete);
    }

    public function print(User $user): bool
    {
        return $user->hasPermission(PermissionKey::QrPrint);
    }
}
