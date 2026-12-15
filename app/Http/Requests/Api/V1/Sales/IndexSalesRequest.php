<?php

namespace App\Http\Requests\Api\V1\Sales;

use App\Data\Sales\SalesListFilters;
use App\Enums\PermissionKey;
use App\Enums\Species;
use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Validation\Rule;

/**
 * Sales list: ?species=cow|goat&month=YYYY-MM&q=…
 */
class IndexSalesRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionKey::SalesView->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'species' => ['nullable', Rule::enum(Species::class)],
            'month' => ['nullable', 'date_format:Y-m'],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'species.enum' => 'Jenis ternak tidak dikenal.',
            'month.date_format' => 'Format bulan harus TTTT-BB, contoh 2026-06.',
        ];
    }

    public function filters(): SalesListFilters
    {
        return new SalesListFilters(
            species: Species::tryFrom((string) $this->validated('species')),
            search: $this->validated('q'),
            month: $this->validated('month'),
        );
    }
}
