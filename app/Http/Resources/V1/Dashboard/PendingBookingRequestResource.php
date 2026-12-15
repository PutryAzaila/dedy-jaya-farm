<?php

namespace App\Http\Resources\V1\Dashboard;

use App\Models\BookingRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A booking request from the website waiting for the owner's answer.
 *
 * @mixin BookingRequest
 */
class PendingBookingRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'created_at' => $this->created_at?->toIso8601String(),
            'buyer_name' => $this->buyer?->name,
            'message' => $this->message,
            'animal' => new DashboardAnimalResource($this->animal),
        ];
    }
}
