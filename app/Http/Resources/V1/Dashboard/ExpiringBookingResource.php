<?php

namespace App\Http\Resources\V1\Dashboard;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A booking whose agreed expiry date is near or past (buyer name only, no contact details).
 *
 * @mixin Booking
 */
class ExpiringBookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'expires_at' => $this->expires_at?->toDateString(),
            'days_left' => (int) now()->startOfDay()->diffInDays($this->expires_at->copy()->startOfDay(), false),
            'is_expired' => $this->isExpired(),
            'down_payment' => $this->down_payment,
            'buyer_name' => $this->buyer?->name,
            'animal' => new DashboardAnimalResource($this->animal),
        ];
    }
}
