<?php

namespace App\Http\Requests\Api\V1\Sales;

/**
 * Buyer picker of the booking, sale and booking-request confirmation sheets (gate "lookup-buyers").
 */
class BuyerLookupRequest extends SalesLookupRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('lookup-buyers') ?? false;
    }
}
