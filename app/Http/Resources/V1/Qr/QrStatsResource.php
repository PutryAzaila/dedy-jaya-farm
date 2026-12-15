<?php

namespace App\Http\Resources\V1\Qr;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Totals for the QR page header.
 *
 * @property-read array{total: int, assigned: int, unassigned: int, animals_without_tag: int, scans_total: int, scans_last_30_days: int, next_code: string} $resource
 */
class QrStatsResource extends JsonResource
{
    /**
     * @return array<string, int|string>
     */
    public function toArray(Request $request): array
    {
        return [
            'total' => $this->resource['total'],
            'assigned' => $this->resource['assigned'],
            'unassigned' => $this->resource['unassigned'],
            'scans_total' => $this->resource['scans_total'],
            'scans_last_30_days' => $this->resource['scans_last_30_days'],
            'animals_without_tag' => $this->resource['animals_without_tag'],
            'next_code' => $this->resource['next_code'],
        ];
    }
}
