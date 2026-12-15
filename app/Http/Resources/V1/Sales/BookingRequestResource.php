<?php

namespace App\Http\Resources\V1\Sales;

use App\Enums\AnimalStatus;
use App\Enums\BookingRequestStatus;
use App\Models\BookingRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A public booking request as seen by staff. can_confirm is false when the animal is no longer available.
 *
 * @mixin BookingRequest
 */
class BookingRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $animal = $this->relationLoaded('animal') ? $this->animal : null;

        return [
            'id' => $this->id,
            'animal' => new SalesAnimalResource($this->whenLoaded('animal')),
            'buyer' => new BuyerResource($this->whenLoaded('buyer')),
            'message' => $this->message,
            'status' => ['value' => $this->status->value, 'label' => $this->status->label(), 'tone' => $this->status->color()],
            'created_at' => $this->created_at?->toIso8601String(),
            'handled_at' => $this->handled_at?->toIso8601String(),
            'handled_by' => $this->whenLoaded('handler', fn (): ?string => $this->handler?->name),
            'rejection_reason' => $this->rejection_reason,
            'booking_id' => $this->booking_id,
            'can_confirm' => $this->status === BookingRequestStatus::Pending
                && $animal !== null
                && ! $animal->trashed()
                && $animal->status === AnimalStatus::Available,
        ];
    }
}
