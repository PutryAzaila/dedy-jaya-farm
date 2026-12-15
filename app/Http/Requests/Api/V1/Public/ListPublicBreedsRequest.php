<?php

namespace App\Http\Requests\Api\V1\Public;

use App\Data\CatalogFilters;
use App\Enums\Species;
use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Query of GET /api/v1/public/breeds.
 */
class ListPublicBreedsRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'species' => ['nullable', 'string', Rule::in([
                ...array_column(Species::cases(), 'value'),
                ...array_map(fn (Species $species): string => $species->urlPrefix(), Species::cases()),
            ])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['species.in' => 'Jenis ternak tidak dikenal.'];
    }

    public function species(): ?Species
    {
        return CatalogFilters::parseSpecies($this->validated('species'));
    }
}
