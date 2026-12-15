<?php

namespace App\Http\Controllers\Api\V1\Qr;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Qr\BulkDeleteQrTagsRequest;
use App\Http\Resources\V1\BulkActionResultResource;
use App\Services\Qr\QrTagBulkService;

/**
 * "Hapus terpilih" on the QR page: unused tags are deleted, the rest is reported as skipped.
 */
class QrTagBulkDeleteController extends ApiController
{
    public function __invoke(BulkDeleteQrTagsRequest $request, QrTagBulkService $bulk): BulkActionResultResource
    {
        $result = $bulk->delete($request->ids());

        return BulkActionResultResource::make($result)->additional(['message' => $result->summary(
            "{$result->processedCount()} QR sudah dihapus.",
        )]);
    }
}
