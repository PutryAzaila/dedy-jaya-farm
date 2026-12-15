<?php

namespace App\Repositories\Contracts;

use App\Data\Sales\SalesListFilters;
use App\Models\Sale;
use App\Repositories\Eloquent\EloquentSaleRepository;
use Carbon\CarbonInterface;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Sales (one per animal). Corrected sales are deleted and kept as sale_corrections snapshots.
 */
#[Bind(EloquentSaleRepository::class)]
interface SaleRepository
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Sale;

    public function lockForUpdate(Sale $sale): Sale;

    public function delete(Sale $sale): void;

    /**
     * Newest sale first.
     *
     * @return LengthAwarePaginator<int, Sale>
     */
    public function paginate(SalesListFilters $filters): LengthAwarePaginator;

    public function count(?CarbonInterface $from = null, ?CarbonInterface $until = null): int;

    public function sumAmount(?CarbonInterface $from = null, ?CarbonInterface $until = null): int;

    /**
     * Raw rows for period aggregation: sold_at + sale_amount.
     *
     * @return Collection<int, Sale>
     */
    public function soldBetween(CarbonInterface $from, CarbonInterface $until): Collection;
}
