<?php

namespace App\Http\Controllers\Api\V1\Sales;

use App\Data\Sales\SalesOverview;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Sales\SalesAreaRequest;
use App\Http\Resources\V1\Sales\AnimalCommerceResource;
use App\Http\Resources\V1\Sales\SalesOverviewResource;
use App\Models\Animal;
use App\Services\Sales\AnimalCommerceService;
use App\Services\Sales\SalesStatsService;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Gate;

/**
 * Counters for the /dashboard/penjualan tabs and the "Booking & Jual" tab of one animal.
 */
class SalesOverviewController extends ApiController
{
    public function overview(SalesAreaRequest $request, SalesStatsService $stats, SettingsService $settings): SalesOverviewResource
    {
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        return SalesOverviewResource::make(new SalesOverview(
            pendingRequests: $stats->pendingRequestsCount(),
            activeBookings: $stats->activeBookingsCount(),
            expiringBookings: $stats->expiringBookingsCount(),
            activeDownPayment: $stats->activeDownPaymentTotal(),
            salesThisMonth: $stats->salesCount($monthStart, $monthEnd),
            revenueThisMonth: $stats->revenue($monthStart, $monthEnd),
            salesTotal: $stats->salesCount(),
            corrections: $stats->correctionsCount(),
            bookingRequestsEnabled: $settings->isBookingRequestsEnabled(),
        ));
    }

    public function animal(Animal $animal, AnimalCommerceService $commerce): AnimalCommerceResource
    {
        Gate::authorize('viewCommerce', $animal);

        return AnimalCommerceResource::make($commerce->summary($animal));
    }
}
