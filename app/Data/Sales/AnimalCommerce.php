<?php

namespace App\Data\Sales;

use App\Models\Animal;
use App\Models\Booking;
use App\Models\BookingRequest;
use App\Models\Sale;
use App\Models\SaleCorrection;
use Illuminate\Support\Collection;

/**
 * Everything the "Booking & Jual" tab of one animal needs.
 */
final readonly class AnimalCommerce
{
    /**
     * @param  Collection<int, Booking>  $bookings  newest first, includes the active one
     * @param  Collection<int, BookingRequest>  $pendingRequests
     * @param  Collection<int, SaleCorrection>  $corrections
     */
    public function __construct(
        public Animal $animal,
        public ?Booking $activeBooking,
        public ?Sale $sale,
        public Collection $bookings,
        public Collection $pendingRequests,
        public Collection $corrections,
    ) {}
}
