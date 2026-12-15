<?php

namespace App\Http\Requests\Api\V1\Sales;

/**
 * Animal picker of the booking and sale sheets (gate "lookup-sale-animals").
 */
class SaleAnimalLookupRequest extends SalesLookupRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('lookup-sale-animals') ?? false;
    }
}
