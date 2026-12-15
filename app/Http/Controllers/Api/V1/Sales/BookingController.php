<?php

namespace App\Http\Controllers\Api\V1\Sales;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Sales\CancelBookingRequest;
use App\Http\Requests\Api\V1\Sales\IndexBookingsRequest;
use App\Http\Requests\Api\V1\Sales\StoreBookingRequest;
use App\Http\Requests\Api\V1\Sales\UpdateBookingRequest;
use App\Http\Resources\V1\Sales\BookingResource;
use App\Models\Animal;
use App\Models\Booking;
use App\Repositories\Contracts\BookingRepository;
use App\Repositories\Eloquent\EloquentBookingRepository;
use App\Services\Sales\BookingService;
use App\Services\Sales\SalesStatsService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Bookings: list active, book an animal, edit terms, cancel with a reason.
 */
class BookingController extends ApiController
{
    public function __construct(private readonly BookingService $bookings) {}

    public function index(IndexBookingsRequest $request, BookingRepository $repository, SalesStatsService $stats): AnonymousResourceCollection
    {
        return BookingResource::collection(
            $repository->paginateActive($request->filters(), $stats->expiringUntil()),
        );
    }

    public function store(StoreBookingRequest $request, Animal $animal): BookingResource
    {
        $booking = $this->bookings->book($animal, $request->buyer(), $request->bookingData(), $request->user());

        return BookingResource::make($booking->load(EloquentBookingRepository::LIST_RELATIONS))
            ->additional(['message' => "{$booking->animal->display_name} sudah di-booking oleh {$booking->buyer->name}."]);
    }

    public function update(UpdateBookingRequest $request, Booking $booking): BookingResource
    {
        $booking = $this->bookings->update($booking, $request->changes());

        return BookingResource::make($booking->load(EloquentBookingRepository::LIST_RELATIONS))
            ->additional(['message' => 'Booking diperbarui.']);
    }

    public function cancel(CancelBookingRequest $request, Booking $booking): BookingResource
    {
        $booking = $this->bookings->cancel($booking, $request->validated('reason'));

        return BookingResource::make($booking->load(EloquentBookingRepository::LIST_RELATIONS))
            ->additional(['message' => "Booking dibatalkan. {$booking->animal->display_name} kembali Tersedia."]);
    }
}
