<?php

namespace App\Http\Controllers\Api\V1\Animals;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Api\V1\Animals\BulkPublishAnimalsRequest;
use App\Http\Requests\Api\V1\Animals\BulkRestoreAnimalsRequest;
use App\Http\Requests\Api\V1\Animals\BulkTrashAnimalsRequest;
use App\Http\Resources\V1\BulkActionResultResource;
use App\Services\Animals\AnimalBulkService;

/**
 * Bulk actions on the Ternak list (show / hide on website, move to trash) and in Sampah (restore).
 * Answers {data: {processed, skipped, processed_count, skipped_count}, message}.
 */
class AnimalBulkController extends ApiController
{
    public function __construct(private readonly AnimalBulkService $bulk) {}

    public function publish(BulkPublishAnimalsRequest $request): BulkActionResultResource
    {
        $isPublished = $request->boolean('is_published');
        $result = $this->bulk->setPublished($request->ids(), $isPublished);
        $count = $result->processedCount();

        return BulkActionResultResource::make($result)->additional(['message' => $result->summary($isPublished
            ? "{$count} ternak sekarang tampil di website."
            : "{$count} ternak disembunyikan dari website.")]);
    }

    public function trash(BulkTrashAnimalsRequest $request): BulkActionResultResource
    {
        $result = $this->bulk->trash($request->ids());

        return BulkActionResultResource::make($result)->additional(['message' => $result->summary(
            "{$result->processedCount()} ternak dipindahkan ke Sampah. Anda masih bisa memulihkannya.",
        )]);
    }

    public function restore(BulkRestoreAnimalsRequest $request): BulkActionResultResource
    {
        $result = $this->bulk->restore($request->ids());

        return BulkActionResultResource::make($result)->additional(['message' => $result->summary(
            "{$result->processedCount()} ternak dipulihkan dari Sampah.",
        )]);
    }
}
