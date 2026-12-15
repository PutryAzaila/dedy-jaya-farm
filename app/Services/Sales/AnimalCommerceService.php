<?php

namespace App\Services\Sales;

use App\Data\Sales\AnimalCommerce;
use App\Models\Animal;
use App\Models\Booking;
use App\Models\BookingRequest;
use App\Models\SaleCorrection;
use App\Repositories\Contracts\BookingRepository;
use App\Repositories\Contracts\BookingRequestRepository;
use App\Repositories\Contracts\SaleCorrectionRepository;

/**
 * Collects the booking, sale, request and correction history of one animal.
 */
class AnimalCommerceService
{
    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly BookingRequestRepository $requests,
        private readonly SaleCorrectionRepository $corrections,
    ) {}

    public function summary(Animal $animal): AnimalCommerce
    {
        $animal->loadMissing(['breed', 'coverPhoto', 'sale.buyer', 'sale.booking', 'sale.creator']);

        $bookings = $this->bookings->historyForAnimal($animal)
            ->each(fn (Booking $booking) => $booking->setRelation('animal', $animal));

        $sale = $animal->sale?->setRelation('animal', $animal);

        return new AnimalCommerce(
            animal: $animal,
            activeBooking: $bookings->first(fn (Booking $booking): bool => $booking->isActive()),
            sale: $sale,
            bookings: $bookings,
            pendingRequests: $this->requests->pendingForAnimal($animal)
                ->each(fn (BookingRequest $request) => $request->setRelation('animal', $animal)),
            corrections: $this->corrections->forAnimal($animal)
                ->each(fn (SaleCorrection $correction) => $correction->setRelation('animal', $animal)),
        );
    }
}
