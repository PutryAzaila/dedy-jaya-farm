<?php

namespace App\Data\Sales;

use App\Enums\Species;

/**
 * Filters shared by the bookings and sales lists on /dashboard/penjualan.
 */
final readonly class SalesListFilters
{
    /**
     * @param  ?string  $month  YYYY-MM (sales list only)
     * @param  bool  $expiringOnly  bookings due within the warning window or overdue (bookings list only)
     */
    public function __construct(
        public ?Species $species = null,
        public ?string $search = null,
        public ?string $month = null,
        public bool $expiringOnly = false,
        public int $perPage = 15,
    ) {}
}
