<?php

namespace App\Http\Resources\V1\Sales;

use App\Enums\PermissionKey;
use App\Models\Sale;
use App\Services\Sales\ReceiptBuilder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A recorded sale for staff. down_payment / remaining_amount are set when the sale converted a booking.
 *
 * @mixin Sale
 */
class SaleResource extends JsonResource
{
    private ?string $releasedQrCode = null;

    /**
     * Mention the QR tag that was taken off the animal by this sale.
     */
    public function withReleasedQrCode(?string $code): static
    {
        $this->releasedQrCode = $code;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $booking = $this->relationLoaded('booking') ? $this->booking : null;

        return [
            'id' => $this->id,
            'animal' => new SalesAnimalResource($this->whenLoaded('animal')),
            'buyer' => new BuyerResource($this->whenLoaded('buyer')),
            'booking_id' => $this->booking_id,
            'down_payment' => $booking?->down_payment,
            'remaining_amount' => $booking ? max(0, $this->sale_amount - $booking->down_payment) : null,
            'sale_amount' => $this->sale_amount,
            'sold_at' => $this->sold_at->toDateString(),
            'note' => $this->note,
            'created_by' => $this->whenLoaded('creator', fn (): ?string => $this->creator?->name),
            'can_correct' => (bool) $request->user()?->can(PermissionKey::SaleCorrectionsCreate->value),
            'qr_released' => $this->releasedQrCode,
            'receipt' => $this->when(
                $this->relationLoaded('animal') && $this->relationLoaded('buyer'),
                fn (): array => app(ReceiptBuilder::class)->forSale($this->resource),
            ),
        ];
    }
}
