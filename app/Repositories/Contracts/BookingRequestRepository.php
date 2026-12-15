<?php

namespace App\Repositories\Contracts;

use App\Enums\BookingRequestStatus;
use App\Models\Animal;
use App\Models\BookingRequest;
use App\Repositories\Eloquent\EloquentBookingRequestRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Public "Ajukan booking" requests waiting for staff to confirm or reject.
 */
#[Bind(EloquentBookingRequestRepository::class)]
interface BookingRequestRepository
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): BookingRequest;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(BookingRequest $request, array $attributes): BookingRequest;

    public function lockForUpdate(BookingRequest $request): BookingRequest;

    public function hasPending(int $animalId, int $buyerId): bool;

    public function findPending(int $animalId, int $buyerId): ?BookingRequest;

    /**
     * Pending requests of not-deleted animals oldest first (first come, first served, same as the
     * pending counter); handled ones newest first.
     *
     * @return LengthAwarePaginator<int, BookingRequest>
     */
    public function paginateByStatus(BookingRequestStatus $status, int $perPage = 15): LengthAwarePaginator;

    /**
     * @return Collection<int, BookingRequest>
     */
    public function pendingForAnimal(Animal $animal): Collection;

    public function countPending(): int;
}
