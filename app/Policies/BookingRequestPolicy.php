<?php

namespace App\Policies;

use App\Enums\PermissionKey;
use App\Models\BookingRequest;
use App\Models\User;

/**
 * Booking requests sent from the public website. Submitting one is public (no policy); handling
 * them needs these abilities. Owners pass every ability via Gate::before (AuthorizationServiceProvider).
 */
class BookingRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionKey::BookingRequestsView);
    }

    public function confirm(User $user, BookingRequest $bookingRequest): bool
    {
        return $user->hasPermission(PermissionKey::BookingRequestsConfirm);
    }

    public function reject(User $user, BookingRequest $bookingRequest): bool
    {
        return $user->hasPermission(PermissionKey::BookingRequestsReject);
    }
}
