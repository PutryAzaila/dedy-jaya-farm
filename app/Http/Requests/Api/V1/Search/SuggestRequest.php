<?php

namespace App\Http\Requests\Api\V1\Search;

use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * GET /api/v1/search/suggest?q= (public typeahead).
 */
class SuggestRequest extends ApiFormRequest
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
            'q' => ['nullable', 'string', 'max:'.SearchRequest::MAX_QUERY_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'q.string' => 'Kata pencarian harus berupa teks.',
            'q.max' => 'Kata pencarian terlalu panjang. Maksimal '.SearchRequest::MAX_QUERY_LENGTH.' huruf.',
        ];
    }

    public function searchQuery(): string
    {
        return (string) $this->validated('q', '');
    }
}
