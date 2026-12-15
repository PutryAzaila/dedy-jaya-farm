<?php

namespace App\Repositories\Contracts;

use App\Data\Sales\SalesListFilters;
use App\Models\Animal;
use App\Models\Booking;
use App\Repositories\Eloquent\EloquentBookingRepository;
use Carbon\CarbonInterface;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Bookings (down payments). Active = not cancelled and no sale references it.
 */
#[Bind(EloquentBookingRepository::class)]
interface BookingRepository
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Booking;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Booking $booking, array $attributes): Booking;

    /**
     * Re-read the booking with a FOR UPDATE lock.
     */
    public function lockForUpdate(Booking $booking): Booking;

    /**
     * The active booking of the animal, locked FOR UPDATE.
     */
    public function lockActiveForAnimal(Animal $animal): ?Booking;

    /**
     * Active bookings of not-deleted animals: nearest deadline first, bookings without deadline last.
     *
     * @return LengthAwarePaginator<int, Booking>
     */
    public function paginateActive(SalesListFilters $filters, CarbonInterface $expiringUntil): LengthAwarePaginator;

    /**
     * Every booking of the animal, newest first.
     *
     * @return Collection<int, Booking>
     */
    public function historyForAnimal(Animal $animal): Collection;

    public function countActive(): int;

    public function sumActiveDownPayments(): int;

    /**
     * Active bookings whose expiry date is on or before $until (overdue ones first).
     *
     * @return Collection<int, Booking>
     */
    public function activeExpiringBy(CarbonInterface $until, ?int $limit = null): Collection;

    public function countActiveExpiringBy(CarbonInterface $until): int;
}
