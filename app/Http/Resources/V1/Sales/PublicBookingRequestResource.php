<?php

namespace App\Http\Resources\V1\Sales;

use App\Models\BookingRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Confirmation returned to the visitor after "Ajukan booking". Contains no buyer data.
 *
 * @mixin BookingRequest
 */
class PublicBookingRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'status' => $this->status->value,
            'animal_name' => $this->animal->display_name,
        ];
    }
}
