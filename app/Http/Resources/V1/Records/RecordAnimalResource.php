<?php

namespace App\Http\Resources\V1\Records;

use App\Models\Animal;
use Illuminate\Http\Request;

/**
 * Animal card for the record pickers (/dashboard/catat/*): identity + weighing state + QR code.
 * Expects breed, coverPhoto, qrTag and latestWeightRecord to be eager loaded.
 *
 * @mixin Animal
 */
class RecordAnimalResource extends RecordAnimalSummaryResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $latest = $this->latestWeightRecord;

        return [
            ...parent::toArray($request),
            'gender' => ['value' => $this->gender->value, 'label' => $this->gender->label()],
            'current_weight_kg' => $latest === null ? null : (float) $latest->weight_kg,
            'last_weighed_at' => $latest?->weighed_at->toDateString(),
            'days_since_weighed' => $latest === null ? null : (int) $latest->weighed_at->copy()->startOfDay()->diffInDays(now()->startOfDay()),
            'max_weight_kg' => $this->species->maxWeightKg(),
            'birth_date' => $this->birth_date?->toDateString(),
            'qr_code' => $this->qrTag?->code,
        ];
    }
}
