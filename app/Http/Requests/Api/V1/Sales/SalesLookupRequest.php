<?php

namespace App\Http\Requests\Api\V1\Sales;

/**
 * Search box for the buyer and animal pickers in the sale / booking sheets.
 */
class SalesLookupRequest extends SalesAreaRequest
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
