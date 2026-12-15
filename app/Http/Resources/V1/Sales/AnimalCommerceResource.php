<?php

namespace App\Http\Resources\V1\Sales;

use App\Data\Sales\AnimalCommerce;
use App\Enums\AnimalStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The "Booking & Jual" tab payload of one animal.
 *
 * @property AnimalCommerce $resource
 */
class AnimalCommerceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $commerce = $this->resource;
        $status = $commerce->animal->status;
        $trashed = $commerce->animal->trashed();

        return [
            'animal' => new SalesAnimalResource($commerce->animal),
            'active_booking' => $commerce->activeBooking ? new BookingResource($commerce->activeBooking) : null,
            'sale' => $commerce->sale ? new SaleResource($commerce->sale) : null,
            'bookings' => BookingResource::collection($commerce->bookings),
            'pending_requests' => BookingRequestResource::collection($commerce->pendingRequests),
            'corrections' => SaleCorrectionResource::collection($commerce->corrections),
            'can_book' => ! $trashed && $status === AnimalStatus::Available,
            'can_sell' => ! $trashed && $status->canBeSold(),
            'default_expires_at' => today()->addDays((int) config('farm.booking_default_expiry_days', 7))->toDateString(),
        ];
    }
}
