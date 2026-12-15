<?php

namespace App\Policies;

use App\Enums\PermissionKey;
use App\Models\User;

/**
 * Sales. Owners pass every ability via Gate::before (AuthorizationServiceProvider).
 * Correcting a sale is SaleCorrectionPolicy::create.
 */
class SalePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionKey::SalesView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionKey::SalesCreate);
    }
}
