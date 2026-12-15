<?php

namespace App\Http\Controllers\Api\V1\Sales;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Sales\IndexSalesRequest;
use App\Http\Requests\Api\V1\Sales\StoreSaleRequest;
use App\Http\Resources\V1\Sales\SaleResource;
use App\Models\Animal;
use App\Repositories\Contracts\SaleRepository;
use App\Repositories\Eloquent\EloquentSaleRepository;
use App\Services\Sales\SaleService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Sales: list recorded sales and mark an animal sold.
 */
class SaleController extends ApiController
{
    public function index(IndexSalesRequest $request, SaleRepository $sales): AnonymousResourceCollection
    {
        return SaleResource::collection($sales->paginate($request->filters()));
    }

    public function store(StoreSaleRequest $request, Animal $animal, SaleService $sales): SaleResource
    {
        $result = $sales->sell($animal, $request->saleData(), $request->user());
        $sale = $result->sale->load(EloquentSaleRepository::LIST_RELATIONS);

        $message = "{$sale->animal->display_name} tercatat terjual ke {$sale->buyer->name}.";

        if ($result->releasedQrCode !== null) {
            $message .= " QR {$result->releasedQrCode} sudah dilepas dan bisa dipakai ternak lain.";
        }

        return SaleResource::make($sale)
            ->withReleasedQrCode($result->releasedQrCode)
            ->additional(['message' => $message]);
    }
}
