<?php

namespace App\Data\Sales;

/**
 * Counters shown on the /dashboard/penjualan tabs.
 */
final readonly class SalesOverview
{
    public function __construct(
        public int $pendingRequests,
        public int $activeBookings,
        public int $expiringBookings,
        public int $activeDownPayment,
        public int $salesThisMonth,
        public int $revenueThisMonth,
        public int $salesTotal,
        public int $corrections,
        public bool $bookingRequestsEnabled,
    ) {}
}
