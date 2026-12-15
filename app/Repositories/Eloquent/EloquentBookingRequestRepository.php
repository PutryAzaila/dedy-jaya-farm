<?php

namespace App\Repositories\Eloquent;

use App\Enums\BookingRequestStatus;
use App\Models\Animal;
use App\Models\BookingRequest;
use App\Repositories\Contracts\BookingRequestRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EloquentBookingRequestRepository implements BookingRequestRepository
{
    /**
     * Relations every request response needs (see BookingRequestResource).
     *
     * @var list<string>
     */
    public const array LIST_RELATIONS = ['animal.breed', 'animal.coverPhoto', 'buyer', 'handler'];

    public function create(array $attributes): BookingRequest
    {
        return BookingRequest::query()->create($attributes);
    }

    public function update(BookingRequest $request, array $attributes): BookingRequest
    {
        $request->fill($attributes)->save();

        return $request;
    }

    public function lockForUpdate(BookingRequest $request): BookingRequest
    {
        return BookingRequest::query()->whereKey($request->getKey())->lockForUpdate()->firstOrFail();
    }

    public function hasPending(int $animalId, int $buyerId): bool
    {
        return BookingRequest::query()
            ->pending()
            ->where('animal_id', $animalId)
            ->where('buyer_id', $buyerId)
            ->exists();
    }

    public function findPending(int $animalId, int $buyerId): ?BookingRequest
    {
        return BookingRequest::query()
            ->pending()
            ->where('animal_id', $animalId)
            ->where('buyer_id', $buyerId)
            ->oldest('id')
            ->first();
    }

    public function paginateByStatus(BookingRequestStatus $status, int $perPage = 15): LengthAwarePaginator
    {
        $query = BookingRequest::query()
            ->with(self::LIST_RELATIONS)
            ->where('status', $status->value);

        $status === BookingRequestStatus::Pending
            ? $query->whereHas('animal', fn (Builder $animal) => $animal->withoutTrashed())->oldest()->oldest('id')
            : $query->latest('handled_at')->latest('id');

        return $query->paginate($perPage)->withQueryString();
    }

    public function pendingForAnimal(Animal $animal): Collection
    {
        return BookingRequest::query()
            ->with(['buyer', 'handler'])
            ->pending()
            ->where('animal_id', $animal->id)
            ->oldest()
            ->get();
    }

    public function countPending(): int
    {
        return BookingRequest::query()->pending()->whereHas('animal', fn (Builder $animal) => $animal->withoutTrashed())->count();
    }
}
