<?php

namespace App\Repositories\Eloquent;

use App\Data\Sales\SalesListFilters;
use App\Models\Animal;
use App\Models\Booking;
use App\Repositories\Contracts\BookingRepository;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EloquentBookingRepository implements BookingRepository
{
    /**
     * Relations every booking response needs (see BookingResource).
     *
     * @var list<string>
     */
    public const array LIST_RELATIONS = ['animal.breed', 'animal.coverPhoto', 'buyer', 'sale', 'creator'];

    public function create(array $attributes): Booking
    {
        return Booking::query()->create($attributes);
    }

    public function update(Booking $booking, array $attributes): Booking
    {
        $booking->fill($attributes)->save();

        return $booking;
    }

    public function lockForUpdate(Booking $booking): Booking
    {
        return Booking::query()->whereKey($booking->getKey())->lockForUpdate()->firstOrFail();
    }

    public function lockActiveForAnimal(Animal $animal): ?Booking
    {
        return Booking::query()
            ->active()
            ->where('animal_id', $animal->id)
            ->latest('booked_at')
            ->latest('id')
            ->lockForUpdate()
            ->first();
    }

    public function paginateActive(SalesListFilters $filters, CarbonInterface $expiringUntil): LengthAwarePaginator
    {
        return $this->activeOfLiveAnimals()
            ->with(self::LIST_RELATIONS)
            ->when($filters->expiringOnly, fn (Builder $query) => $query
                ->whereNotNull('expires_at')
                ->whereDate('expires_at', '<=', $expiringUntil->toDateString()))
            ->when($filters->species, fn (Builder $query) => $query
                ->whereHas('animal', fn (Builder $animal) => $animal->where('species', $filters->species->value)))
            ->when($filters->search, fn (Builder $query, string $search) => $this->applySearch($query, $search))
            ->orderByRaw('case when expires_at is null then 1 else 0 end')
            ->orderBy('expires_at')
            ->orderBy('id')
            ->paginate($filters->perPage)
            ->withQueryString();
    }

    public function historyForAnimal(Animal $animal): Collection
    {
        return Booking::query()
            ->with(['buyer', 'sale', 'creator'])
            ->where('animal_id', $animal->id)
            ->latest('booked_at')
            ->latest('id')
            ->get();
    }

    public function countActive(): int
    {
        return $this->activeOfLiveAnimals()->count();
    }

    public function sumActiveDownPayments(): int
    {
        return (int) $this->activeOfLiveAnimals()->sum('down_payment');
    }

    public function activeExpiringBy(CarbonInterface $until, ?int $limit = null): Collection
    {
        return $this->expiringQuery($until)
            ->with(['animal.breed', 'animal.coverPhoto', 'buyer'])
            ->orderBy('expires_at')
            ->orderBy('id')
            ->when($limit, fn (Builder $query, int $limit) => $query->limit($limit))
            ->get();
    }

    public function countActiveExpiringBy(CarbonInterface $until): int
    {
        return $this->expiringQuery($until)->count();
    }

    /**
     * @return Builder<Booking>
     */
    private function expiringQuery(CarbonInterface $until): Builder
    {
        return $this->activeOfLiveAnimals()
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '<=', $until->toDateString());
    }

    /**
     * @return Builder<Booking>
     */
    private function activeOfLiveAnimals(): Builder
    {
        return Booking::query()
            ->active()
            ->whereHas('animal', fn (Builder $animal) => $animal->withoutTrashed());
    }

    /**
     * Match the animal tag/name or the buyer name/WhatsApp digits.
     *
     * @param  Builder<Booking>  $query
     */
    private function applySearch(Builder $query, string $search): void
    {
        $like = '%'.addcslashes($search, '\\%_').'%';
        $digits = ltrim(preg_replace('/\D+/', '', $search) ?? '', '0');

        $query->where(function (Builder $where) use ($like, $digits): void {
            $where->whereHas('animal', fn (Builder $animal) => $animal->where(
                fn (Builder $match) => $match->where('tag_number', 'like', $like)->orWhere('name', 'like', $like),
            ))->orWhereHas('buyer', fn (Builder $buyer) => $buyer->where(function (Builder $match) use ($like, $digits): void {
                $match->where('name', 'like', $like);

                if (strlen($digits) >= 4) {
                    $match->orWhere('whatsapp', 'like', '%'.$digits.'%');
                }
            }));
        });
    }
}
