<?php

namespace App\Http\Controllers\Api\V1\Sales;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Sales\CorrectSaleRequest;
use App\Http\Requests\Api\V1\Sales\IndexSaleCorrectionsRequest;
use App\Http\Resources\V1\Sales\SaleCorrectionResource;
use App\Models\Sale;
use App\Repositories\Contracts\SaleCorrectionRepository;
use App\Repositories\Eloquent\EloquentSaleCorrectionRepository;
use App\Services\Sales\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * "Koreksi penjualan": cancel a recorded sale (audit trail kept) and list past corrections.
 */
class SaleCorrectionController extends ApiController
{
    public function index(IndexSaleCorrectionsRequest $request, SaleCorrectionRepository $corrections): AnonymousResourceCollection
    {
        return SaleCorrectionResource::collection($corrections->paginate());
    }

    public function store(CorrectSaleRequest $request, Sale $sale, SaleService $sales): JsonResponse
    {
        $correction = $sales->correct($sale, $request->validated('reason'), $request->user());
        $correction->load(EloquentSaleCorrectionRepository::LIST_RELATIONS);

        return SaleCorrectionResource::make($correction)
            ->additional(['message' => "Penjualan dibatalkan. Ternak kembali berstatus {$correction->previous_status->label()}."])
            ->response()
            ->setStatusCode(200);
    }
}
