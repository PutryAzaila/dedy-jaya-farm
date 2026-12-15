<?php

namespace App\Http\Requests\Api\V1\Sales;

use App\Http\Requests\Api\V1\ApiFormRequest;

/**
 * Search box for the buyer and animal pickers in the sale / booking sheets. Each picker has its
 * own request with its own gate (BuyerLookupRequest, SaleAnimalLookupRequest).
 */
abstract class SalesLookupRequest extends ApiFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['q' => ['nullable', 'string', 'max:100']];
    }

    public function search(): ?string
    {
        $search = trim((string) $this->validated('q'));

        return $search === '' ? null : $search;
    }
}
