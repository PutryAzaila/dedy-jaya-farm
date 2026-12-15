<?php

namespace App\Policies;

use App\Enums\PermissionKey;
use App\Models\User;

/**
 * Sale corrections (cancelling a recorded sale). Owners pass every ability via Gate::before
 * (AuthorizationServiceProvider).
 */
class SaleCorrectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionKey::SaleCorrectionsView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionKey::SaleCorrectionsCreate);
    }
}
