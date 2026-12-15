<?php

namespace App\Http\Resources\V1\Sales;

use App\Models\Buyer;
use App\Support\WhatsappNumber;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Buyer contact for staff only. Never use in public resources.
 *
 * @mixin Buyer
 */
class BuyerResource extends JsonResource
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
            'whatsapp_url' => WhatsappNumber::link($this->whatsapp),
            'address' => $this->address,
        ];
    }
}
