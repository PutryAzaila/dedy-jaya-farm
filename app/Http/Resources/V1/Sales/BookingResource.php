<?php

namespace App\Http\Resources\V1\Sales;

use App\Models\Booking;
use App\Services\Sales\ReceiptBuilder;
use App\Services\Sales\SalesStatsService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A booking (down payment) for staff. state: active | cancelled | converted (became a sale).
 * urgency: expired | soon (due within 2 days) | normal.
 *
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $state = match (true) {
            $this->cancelled_at !== null => 'cancelled',
            $this->isConverted() => 'converted',
            default => 'active',
        };
        $daysLeft = $this->expires_at === null ? null : (int) today()->diffInDays($this->expires_at, false);

        return [
            'id' => $this->id,
            'animal' => new SalesAnimalResource($this->whenLoaded('animal')),
            'buyer' => new BuyerResource($this->whenLoaded('buyer')),
            'down_payment' => $this->down_payment,
            'booked_at' => $this->booked_at->toIso8601String(),
            'expires_at' => $this->expires_at?->toDateString(),
            'days_left' => $daysLeft,
            'is_expired' => $state === 'active' && $this->isExpired(),
            'urgency' => match (true) {
                $state !== 'active' || $daysLeft === null => 'normal',
                $daysLeft < 0 => 'expired',
                $daysLeft <= SalesStatsService::EXPIRING_WITHIN_DAYS => 'soon',
                default => 'normal',
            },
            'state' => $state,
            'state_label' => match ($state) {
                'active' => 'Aktif',
                'cancelled' => 'Dibatalkan',
                'converted' => 'Jadi terjual',
            },
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancel_reason' => $this->cancel_reason,
            'note' => $this->note,
            'created_by' => $this->whenLoaded('creator', fn (): ?string => $this->creator?->name),
            'receipt' => $this->when(
                $this->relationLoaded('animal') && $this->relationLoaded('buyer'),
                fn (): array => app(ReceiptBuilder::class)->forBooking($this->resource),
            ),
        ];
    }
}
