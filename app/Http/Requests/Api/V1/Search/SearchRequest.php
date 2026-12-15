<?php

namespace App\Http\Requests\Api\V1\Search;

use App\Data\Search\SearchFilters;
use App\Enums\CatalogSort;
use App\Enums\Gender;
use App\Enums\Species;
use App\Http\Requests\Api\V1\ApiFormRequest;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * GET /api/v1/search?q=&page= (public) with the optional species-catalog toolbar filters:
 * species, breed, gender, weight_min/max, price_min/max, age_min/max (months), status, qurban, sort.
 */
class SearchRequest extends ApiFormRequest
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
        $species = [...array_column(Species::cases(), 'value'), ...array_map(fn (Species $species): string => $species->urlPrefix(), Species::cases())];

        return [
            'q' => ['nullable', 'string', 'max:'.self::MAX_QUERY_LENGTH],
            'page' => ['sometimes', 'integer', 'min:1', 'max:1000'],
            'species' => ['nullable', 'string', Rule::in($species)],
            'breed' => ['nullable', 'string', 'max:100'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'weight_min' => ['nullable', 'numeric', 'min:0', 'max:5000'],
            'weight_max' => ['nullable', 'numeric', 'min:0', 'max:5000'],
            'price_min' => ['nullable', 'integer', 'min:0'],
            'price_max' => ['nullable', 'integer', 'min:0'],
            'age_min' => ['nullable', 'integer', 'min:0', 'max:600'],
            'age_max' => ['nullable', 'integer', 'min:0', 'max:600'],
            'status' => ['nullable', Rule::in(SearchFilters::STATUSES)],
            'qurban' => ['nullable', Rule::in(['0', '1', 'true', 'false'])],
            'sort' => ['nullable', Rule::enum(CatalogSort::class)],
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
            'species.*' => 'Jenis ternak tidak dikenal.',
            'breed.*' => 'Ras tidak valid.',
            'gender.*' => 'Jenis kelamin harus jantan atau betina.',
            'weight_min.min' => 'Berat minimal tidak boleh kurang dari 0.',
            'weight_max.min' => 'Berat maksimal tidak boleh kurang dari 0.',
            'weight_min.*' => 'Berat minimal harus berupa angka.',
            'weight_max.*' => 'Berat maksimal harus berupa angka.',
            'price_min.min' => 'Harga minimal tidak boleh kurang dari 0.',
            'price_max.min' => 'Harga maksimal tidak boleh kurang dari 0.',
            'price_min.*' => 'Harga minimal harus berupa angka.',
            'price_max.*' => 'Harga maksimal harus berupa angka.',
            'age_min.*' => 'Umur minimal harus berupa angka bulan.',
            'age_max.*' => 'Umur maksimal harus berupa angka bulan.',
            'status.*' => 'Status hanya boleh tersedia atau sudah dipesan.',
            'qurban.*' => 'Pilihan qurban tidak valid.',
            'sort.*' => 'Urutan tidak dikenal.',
        ];
    }

    /**
     * Range checks that only apply when both ends are given.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $ranges = [
                    'weight' => 'Berat maksimal harus lebih besar atau sama dengan berat minimal.',
                    'price' => 'Harga maksimal harus lebih besar atau sama dengan harga minimal.',
                    'age' => 'Umur maksimal harus lebih besar atau sama dengan umur minimal.',
                ];

                foreach ($ranges as $field => $message) {
                    $min = $this->query($field.'_min');
                    $max = $this->query($field.'_max');

                    if (is_numeric($min) && is_numeric($max) && (float) $max < (float) $min) {
                        $validator->errors()->add($field.'_max', $message);
                    }
                }
            },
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

    public function filters(): SearchFilters
    {
        return SearchFilters::fromQuery($this->safe()->except(['q', 'page']));
    }
}
