<?php

namespace App\Http\Resources\V1\Sales;

use App\Data\Sales\SalesOverview;
use App\Enums\PermissionKey;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Money totals are only shown to users with dashboard.finance.
 *
 * @property SalesOverview $resource
 */
class SalesOverviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $overview = $this->resource;
        $user = $request->user();
        $seesFinance = (bool) $user?->can(PermissionKey::DashboardFinance->value);

        return [
            'pending_requests' => $overview->pendingRequests,
            'active_bookings' => $overview->activeBookings,
            'expiring_bookings' => $overview->expiringBookings,
            'active_down_payment' => $seesFinance ? $overview->activeDownPayment : null,
            'sales_this_month' => $overview->salesThisMonth,
            'revenue_this_month' => $seesFinance ? $overview->revenueThisMonth : null,
            'sales_total' => $overview->salesTotal,
            'corrections' => $overview->corrections,
            'booking_requests_enabled' => $overview->bookingRequestsEnabled,
            'can' => [
                'bookings' => (bool) $user?->can(PermissionKey::BookingsManage->value),
                'sales' => (bool) $user?->can(PermissionKey::SalesManage->value),
                'correct' => (bool) $user?->can(PermissionKey::SalesCorrect->value),
            ],
        ];
    }
}
