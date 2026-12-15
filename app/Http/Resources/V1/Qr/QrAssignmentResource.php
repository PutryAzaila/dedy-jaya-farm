<?php

namespace App\Http\Resources\V1\Qr;

use App\Models\QrTagAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row of a tag's (or an animal's) assignment history.
 *
 * @mixin QrTagAssignment
 */
class QrAssignmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->whenLoaded('qrTag', fn (): string => $this->qrTag->code),
            'animal' => $this->whenLoaded('animal', fn (): ?QrAnimalResource => $this->animal ? new QrAnimalResource($this->animal) : null),
            'assigned_at' => $this->assigned_at?->toIso8601String(),
            'released_at' => $this->released_at?->toIso8601String(),
        ];
    }
}
