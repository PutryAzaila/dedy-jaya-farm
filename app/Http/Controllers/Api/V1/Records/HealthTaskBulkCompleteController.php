<?php

namespace App\Http\Controllers\Api\V1\Records;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Records\BulkCompleteHealthTasksRequest;
use App\Http\Resources\V1\BulkActionResultResource;
use App\Services\Records\HealthTaskBulkService;

/**
 * "Tandai selesai terpilih" on Kesehatan & Jadwal.
 */
class HealthTaskBulkCompleteController extends ApiController
{
    public function __invoke(BulkCompleteHealthTasksRequest $request, HealthTaskBulkService $bulk): BulkActionResultResource
    {
        $result = $bulk->complete($request->ids(), $request->validated('performed_at'), $request->user());

        return BulkActionResultResource::make($result)->additional(['message' => $result->summary(
            "{$result->processedCount()} jadwal ditandai selesai.",
        )]);
    }
}
