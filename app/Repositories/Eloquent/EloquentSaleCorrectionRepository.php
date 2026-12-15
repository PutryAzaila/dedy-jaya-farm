<?php

namespace App\Repositories\Eloquent;

use App\Models\Animal;
use App\Models\SaleCorrection;
use App\Repositories\Contracts\SaleCorrectionRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentSaleCorrectionRepository implements SaleCorrectionRepository
{
    /**
     * Relations every correction response needs (see SaleCorrectionResource).
     *
     * @var list<string>
     */
    public const array LIST_RELATIONS = ['animal.breed', 'animal.coverPhoto', 'buyer', 'corrector'];

    public function create(array $attributes): SaleCorrection
    {
        return SaleCorrection::query()->create($attributes);
    }

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return SaleCorrection::query()
            ->with(self::LIST_RELATIONS)
            ->latest('corrected_at')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function forAnimal(Animal $animal): Collection
    {
        return SaleCorrection::query()
            ->with(['buyer', 'corrector'])
            ->where('animal_id', $animal->id)
            ->latest('corrected_at')
            ->latest('id')
            ->get();
    }

    public function count(): int
    {
        return SaleCorrection::query()->count();
    }

    public function existsForSale(int $saleId): bool
    {
        return SaleCorrection::query()->where('sale_id', $saleId)->exists();
    }
}
