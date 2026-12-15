<?php

namespace App\Repositories\Contracts;

use App\Models\Animal;
use App\Models\SaleCorrection;
use App\Repositories\Eloquent\EloquentSaleCorrectionRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Audit trail of cancelled (corrected) sales.
 */
#[Bind(EloquentSaleCorrectionRepository::class)]
interface SaleCorrectionRepository
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): SaleCorrection;

    /**
     * Newest correction first.
     *
     * @return LengthAwarePaginator<int, SaleCorrection>
     */
    public function paginate(int $perPage = 15): LengthAwarePaginator;

    /**
     * @return Collection<int, SaleCorrection>
     */
    public function forAnimal(Animal $animal): Collection;

    public function count(): int;

    /**
     * Whether the (since deleted) sale with this id was already corrected.
     */
    public function existsForSale(int $saleId): bool;
}
