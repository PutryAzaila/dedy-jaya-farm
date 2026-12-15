<?php

namespace App\Http\Requests\Api\V1\Sales;

use App\Data\Sales\SalesListFilters;
use App\Enums\PermissionKey;
use App\Enums\Species;
use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Validation\Rule;

/**
 * Active bookings list: ?filter=expiring&species=cow|goat&q=…
 */
class IndexBookingsRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionKey::BookingsView->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'filter' => ['nullable', Rule::in(['expiring'])],
            'species' => ['nullable', Rule::enum(Species::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'filter.in' => 'Pilihan filter tidak dikenal.',
            'species.enum' => 'Jenis ternak tidak dikenal.',
        ];
    }

    public function filters(): SalesListFilters
    {
        return new SalesListFilters(
            species: Species::tryFrom((string) $this->validated('species')),
            search: $this->validated('q'),
            expiringOnly: $this->validated('filter') === 'expiring',
        );
    }
}
