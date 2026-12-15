<?php

namespace App\Http\Requests\Api\V1\Search;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * GET /api/v1/search?q=&page= (public).
 */
class SearchRequest extends FormRequest
{
    public const int MAX_QUERY_LENGTH = 200;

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
            'q' => ['nullable', 'string', 'max:'.self::MAX_QUERY_LENGTH],
            'page' => ['sometimes', 'integer', 'min:1', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'q.string' => 'Kata pencarian harus berupa teks.',
            'q.max' => 'Kata pencarian terlalu panjang. Maksimal '.self::MAX_QUERY_LENGTH.' huruf.',
            'page.integer' => 'Nomor halaman tidak valid.',
            'page.min' => 'Nomor halaman tidak valid.',
            'page.max' => 'Nomor halaman tidak valid.',
        ];
    }

    public function searchQuery(): string
    {
        return (string) $this->validated('q', '');
    }

    public function page(): int
    {
        return (int) $this->validated('page', 1);
    }
}
