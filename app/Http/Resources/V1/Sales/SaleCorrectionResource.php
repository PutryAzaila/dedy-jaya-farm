<?php

namespace App\Http\Resources\V1\Sales;

use App\Models\SaleCorrection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Audit entry of a cancelled sale. restored_status = the status the animal returned to.
 *
 * @mixin SaleCorrection
 */
class SaleCorrectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'animal' => new SalesAnimalResource($this->whenLoaded('animal')),
            'buyer' => new BuyerResource($this->whenLoaded('buyer')),
            'booking_id' => $this->booking_id,
            'sale_amount' => $this->sale_amount,
            'sold_at' => $this->sold_at->toDateString(),
            'sale_note' => $this->sale_note,
            'reason' => $this->reason,
            'restored_status' => [
                'value' => $this->previous_status->value,
                'label' => $this->previous_status->label(),
                'tone' => $this->previous_status->color(),
            ],
            'corrected_at' => $this->corrected_at->toIso8601String(),
            'corrected_by' => $this->relationLoaded('corrector') ? $this->corrector?->name : null,
        ];
    }
}
