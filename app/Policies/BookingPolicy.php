<?php

namespace App\Policies;

use App\Enums\PermissionKey;
use App\Models\Booking;
use App\Models\User;

/**
 * Bookings (down payments that reserve an animal). Owners pass every ability via Gate::before
 * (AuthorizationServiceProvider).
 */
class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(PermissionKey::BookingsView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(PermissionKey::BookingsCreate);
    }

    /**
     * Change the down payment or extend the booking.
     */
    public function extend(User $user, Booking $booking): bool
    {
        return $user->hasPermission(PermissionKey::BookingsExtend);
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $user->hasPermission(PermissionKey::BookingsCancel);
    }
}
