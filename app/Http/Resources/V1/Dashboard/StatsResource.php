<?php

namespace App\Http\Resources\V1\Dashboard;

use App\Enums\AnimalStatus;
use App\Enums\Species;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * GET /api/v1/dashboard/stats. `finance` is null without the dashboard:finance:view permission.
 *
 * @property array<string, mixed> $resource
 */
class StatsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'stock' => self::stock($this->resource['stock']),
            'activity' => $this->resource['activity'],
            'finance' => $this->resource['finance'],
        ];
    }

    /**
     * @param  array{total_active: int, by_species: list<array{species: Species, available: int, booked: int, total: int}>, by_status: list<array{status: AnimalStatus, count: int}>}  $stock
     * @return array<string, mixed>
     */
    public static function stock(array $stock): array
    {
        return [
            'total_active' => $stock['total_active'],
            'by_species' => array_map(fn (array $row): array => [
                'species' => ['value' => $row['species']->value, 'label' => $row['species']->label()],
                'available' => $row['available'],
                'booked' => $row['booked'],
                'total' => $row['total'],
            ], $stock['by_species']),
            'by_status' => array_map(fn (array $row): array => [
                'status' => ['value' => $row['status']->value, 'label' => $row['status']->label(), 'tone' => $row['status']->color()],
                'count' => $row['count'],
            ], $stock['by_status']),
        ];
    }
}
