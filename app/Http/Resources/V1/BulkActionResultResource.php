<?php

namespace App\Http\Resources\V1;

use App\Data\Bulk\BulkActionResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Summary of a bulk action: {processed: [{id, label}], skipped: [{id, label, reason}], counts}.
 * Controllers add the toast text as top-level `message`.
 *
 * @property-read BulkActionResult $resource
 */
class BulkActionResultResource extends JsonResource
{
    /**
     * @return array{processed: list<array{id: int, label: string}>, skipped: list<array{id: int, label: string, reason: string}>, processed_count: int, skipped_count: int}
     */
    public function toArray(Request $request): array
    {
        return [
            'processed' => $this->resource->processed,
            'skipped' => $this->resource->skipped,
            'processed_count' => $this->resource->processedCount(),
            'skipped_count' => $this->resource->skippedCount(),
        ];
    }
}
