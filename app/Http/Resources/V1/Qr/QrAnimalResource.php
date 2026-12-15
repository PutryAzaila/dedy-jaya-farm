<?php

namespace App\Http\Resources\V1\Qr;

use App\Models\Animal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Compact animal shape used inside QR responses.
 *
 * @mixin Animal
 */
class QrAnimalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'display_name' => $this->display_name,
            'tag_number' => $this->tag_number,
            'species' => ['value' => $this->species->value, 'label' => $this->species->label()],
            'breed' => $this->relationLoaded('breed') ? $this->breed?->name : null,
            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'tone' => $this->status->color(),
            ],
            'is_deleted' => $this->trashed(),
            'public_url' => $this->public_url,
            'dashboard_url' => url('/dashboard/ternak/'.$this->id),
            'qr_code' => $this->when($this->relationLoaded('qrTag'), fn (): ?string => $this->qrTag?->code),
        ];
    }
}
