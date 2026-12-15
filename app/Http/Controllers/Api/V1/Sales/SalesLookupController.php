<?php

namespace App\Http\Controllers\Api\V1\Sales;

use App\Enums\AnimalStatus;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Sales\BuyerLookupRequest;
use App\Http\Requests\Api\V1\Sales\SaleAnimalLookupRequest;
use App\Http\Resources\V1\Sales\SalesAnimalResource;
use App\Http\Resources\V1\Sales\SalesBuyerOptionResource;
use App\Models\Animal;
use App\Models\Buyer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Small pickers for the sale sheet: earlier buyers, and animals that can still be sold (available or booked).
 */
class SalesLookupController extends ApiController
{
    private const int LIMIT = 15;

    public function buyers(BuyerLookupRequest $request): AnonymousResourceCollection
    {
        $search = $request->search();
        $digits = $search === null ? '' : (preg_replace('/\D+/', '', $search) ?? '');

        $buyers = Buyer::query()
            ->when($search !== null, fn (Builder $query) => $query->where(function (Builder $inner) use ($search, $digits): void {
                $inner->where('name', 'like', '%'.$this->escapeLike((string) $search).'%');

                if (strlen($digits) >= 3) {
                    $inner->orWhere('whatsapp', 'like', '%'.ltrim($digits, '0').'%');
                }
            }))
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get();

        return SalesBuyerOptionResource::collection($buyers);
    }

    public function animals(SaleAnimalLookupRequest $request): AnonymousResourceCollection
    {
        $search = $request->search();

        $animals = Animal::query()
            ->withStatus(AnimalStatus::Available, AnimalStatus::Booked)
            ->with(['breed', 'coverPhoto'])
            ->when($search !== null, fn (Builder $query) => $query->where(fn (Builder $inner) => $inner
                ->where('name', 'like', '%'.$this->escapeLike((string) $search).'%')
                ->orWhere('tag_number', 'like', '%'.$this->escapeLike((string) $search).'%')))
            ->orderByDesc('arrived_at')
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get();

        return SalesAnimalResource::collection($animals);
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }
}
