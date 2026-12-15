<?php

namespace App\Policies;

use App\Enums\PermissionKey;
use App\Models\HealthRecord;
use App\Models\User;

/**
 * Health records and scheduled health tasks. Owners pass every ability via Gate::before
 * (AuthorizationServiceProvider).
 */
class HealthRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionKey::HealthView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionKey::HealthCreate);
    }

    public function update(User $user, HealthRecord $healthRecord): bool
    {
        return $user->hasPermission(PermissionKey::HealthUpdate);
    }

    /**
     * Mark a scheduled task done, skip it or reopen it; asked class-wide by the bulk complete.
     */
    public function complete(User $user, ?HealthRecord $healthRecord = null): bool
    {
        return $user->hasPermission(PermissionKey::HealthComplete);
    }

    public function delete(User $user, HealthRecord $healthRecord): bool
    {
        return $user->hasPermission(PermissionKey::HealthDelete);
    }

    /**
     * Undo of a delete, so it needs the delete permission.
     */
    public function restore(User $user, HealthRecord $healthRecord): bool
    {
        return $user->hasPermission(PermissionKey::HealthDelete);
    }
}
