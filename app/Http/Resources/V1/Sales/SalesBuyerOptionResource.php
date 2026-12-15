<?php

namespace App\Http\Resources\V1\Sales;

use App\Models\Buyer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An earlier buyer offered when filling the sale / booking sheets.
 *
 * @mixin Buyer
 */
class SalesBuyerOptionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'whatsapp' => $this->whatsapp,
            'whatsapp_display' => $this->whatsapp_display,
            'address' => $this->address,
        ];
    }
}
