<?php

namespace App\Repositories\Eloquent;

use App\Data\Sales\SalesListFilters;
use App\Models\Sale;
use App\Repositories\Contracts\SaleRepository;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EloquentSaleRepository implements SaleRepository
{
    /**
     * Relations every sale response needs (see SaleResource).
     *
     * @var list<string>
     */
    public const array LIST_RELATIONS = ['animal.breed', 'animal.coverPhoto', 'buyer', 'booking', 'creator'];

    public function create(array $attributes): Sale
    {
        return Sale::query()->create($attributes);
    }

    public function lockForUpdate(Sale $sale): Sale
    {
        return Sale::query()->whereKey($sale->getKey())->lockForUpdate()->firstOrFail();
    }

    public function delete(Sale $sale): void
    {
        $sale->delete();
    }

    public function paginate(SalesListFilters $filters): LengthAwarePaginator
    {
        return Sale::query()
            ->with(self::LIST_RELATIONS)
            ->when($filters->species, fn (Builder $query) => $query
                ->whereHas('animal', fn (Builder $animal) => $animal->where('species', $filters->species->value)))
            ->when($filters->month, function (Builder $query, string $month): void {
                $start = CarbonImmutable::createFromFormat('!Y-m', $month);
                $query->whereBetween('sold_at', [$start->startOfMonth(), $start->endOfMonth()]);
            })
            ->when($filters->search, function (Builder $query, string $search): void {
                $like = '%'.$search.'%';
                $query->where(fn (Builder $where) => $where
                    ->whereHas('animal', fn (Builder $animal) => $animal->where(
                        fn (Builder $match) => $match->where('tag_number', 'like', $like)->orWhere('name', 'like', $like),
                    ))
                    ->orWhereHas('buyer', fn (Builder $buyer) => $buyer->where('name', 'like', $like)));
            })
            ->latest('sold_at')
            ->latest('id')
            ->paginate($filters->perPage)
            ->withQueryString();
    }

    public function count(?CarbonInterface $from = null, ?CarbonInterface $until = null): int
    {
        return $this->period($from, $until)->count();
    }

    public function sumAmount(?CarbonInterface $from = null, ?CarbonInterface $until = null): int
    {
        return (int) $this->period($from, $until)->sum('sale_amount');
    }

    public function soldBetween(CarbonInterface $from, CarbonInterface $until): Collection
    {
        return $this->period($from, $until)->get(['id', 'sold_at', 'sale_amount']);
    }

    /**
     * @return Builder<Sale>
     */
    private function period(?CarbonInterface $from, ?CarbonInterface $until): Builder
    {
        return Sale::query()
            ->when($from, fn (Builder $query, CarbonInterface $from) => $query->where('sold_at', '>=', $from))
            ->when($until, fn (Builder $query, CarbonInterface $until) => $query->where('sold_at', '<=', $until));
    }
}
