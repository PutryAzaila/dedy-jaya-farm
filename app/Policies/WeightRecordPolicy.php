<?php

namespace App\Policies;

use App\Enums\PermissionKey;
use App\Models\User;
use App\Models\WeightRecord;

/**
 * Weighing records. Owners pass every ability via Gate::before (AuthorizationServiceProvider).
 */
class WeightRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionKey::WeightsView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionKey::WeightsCreate);
    }

    public function update(User $user, WeightRecord $weightRecord): bool
    {
        return $user->hasPermission(PermissionKey::WeightsUpdate);
    }

    public function delete(User $user, WeightRecord $weightRecord): bool
    {
        return $user->hasPermission(PermissionKey::WeightsDelete);
    }

    /**
     * Undo of a delete, so it needs the delete permission.
     */
    public function restore(User $user, WeightRecord $weightRecord): bool
    {
        return $user->hasPermission(PermissionKey::WeightsDelete);
    }
}
