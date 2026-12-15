<?php

namespace App\Http\Resources\V1\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * GET /api/v1/dashboard/reports?year=YYYY.
 *
 * @property array<string, mixed> $resource
 */
class ReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...$this->resource,
            'stock' => StatsResource::stock($this->resource['stock']),
        ];
    }
}
