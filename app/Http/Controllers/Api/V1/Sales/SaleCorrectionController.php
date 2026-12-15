<?php

namespace App\Http\Controllers\Api\V1\Sales;

use App\Enums\PermissionKey;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Sales\CorrectSaleRequest;
use App\Http\Requests\Api\V1\Sales\IndexSaleCorrectionsRequest;
use App\Http\Resources\V1\Sales\SaleCorrectionResource;
use App\Models\Sale;
use App\Repositories\Contracts\SaleCorrectionRepository;
use App\Repositories\Eloquent\EloquentSaleCorrectionRepository;
use App\Services\Sales\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * "Koreksi penjualan": cancel a recorded sale (audit trail kept) and list past corrections.
 */
class SaleCorrectionController extends ApiController
{
    public function index(IndexSaleCorrectionsRequest $request, SaleCorrectionRepository $corrections): AnonymousResourceCollection
    {
        return SaleCorrectionResource::collection($corrections->paginate());
    }

    /**
     * Route "missing" handler: a sale that is gone because it was already corrected answers 422
     * with a friendly message; a sale that never existed stays a plain 404.
     */
    public function saleMissing(Request $request, SaleCorrectionRepository $corrections): never
    {
        $saleId = $request->route('sale');

        if (is_numeric($saleId) && $request->user()?->can(PermissionKey::SaleCorrectionsCreate->value) && $corrections->existsForSale((int) $saleId)) {
            throw BusinessRuleException::withMessages(['sale' => 'Penjualan ini sudah dikoreksi sebelumnya, jadi tidak bisa dikoreksi lagi. Lihat riwayat koreksi untuk detailnya.']);
        }

        throw new NotFoundHttpException;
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
