<?php

namespace App\Http\Requests\Api\V1\Public;

use App\Data\CatalogFilters;
use App\Enums\CatalogSort;
use App\Enums\Gender;
use App\Enums\Species;
use App\Http\Requests\Api\V1\ApiFormRequest;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Query filters of GET /api/v1/public/animals.
 */
class ListPublicAnimalsRequest extends ApiFormRequest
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
        $species = [...array_column(Species::cases(), 'value'), ...array_map(fn (Species $s): string => $s->urlPrefix(), Species::cases())];

        return [
            'species' => ['nullable', 'string', Rule::in($species)],
            'breed' => ['nullable', 'string', 'max:100'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'weight_min' => ['nullable', 'numeric', 'min:0', 'max:5000'],
            'weight_max' => ['nullable', 'numeric', 'min:0', 'max:5000'],
            'price_min' => ['nullable', 'integer', 'min:0'],
            'price_max' => ['nullable', 'integer', 'min:0'],
            'qurban' => ['nullable', Rule::in(['0', '1', 'true', 'false'])],
            'status' => ['nullable', Rule::in(CatalogFilters::PUBLIC_STATUSES)],
            'sort' => ['nullable', Rule::enum(CatalogSort::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.CatalogFilters::MAX_PER_PAGE],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'species.in' => 'Jenis ternak tidak dikenal.',
            'gender.enum' => 'Jenis kelamin harus jantan atau betina.',
            'weight_min.numeric' => 'Berat minimal harus berupa angka.',
            'weight_max.numeric' => 'Berat maksimal harus berupa angka.',
            'weight_min.min' => 'Berat minimal tidak boleh kurang dari 0.',
            'price_min.integer' => 'Harga minimal harus berupa angka.',
            'price_max.integer' => 'Harga maksimal harus berupa angka.',
            'weight_max.min' => 'Berat maksimal tidak boleh kurang dari 0.',
            'weight_min.max' => 'Berat minimal terlalu besar.',
            'weight_max.max' => 'Berat maksimal terlalu besar.',
            'price_min.min' => 'Harga minimal tidak boleh kurang dari 0.',
            'price_max.min' => 'Harga maksimal tidak boleh kurang dari 0.',
            'page.*' => 'Nomor halaman tidak valid.',
            'qurban.in' => 'Pilihan qurban tidak valid.',
            'status.in' => 'Status hanya boleh tersedia, dipesan, atau terjual.',
            'sort.enum' => 'Urutan tidak dikenal.',
            'per_page.max' => 'Paling banyak :max ternak per halaman.',
            'per_page.*' => 'Jumlah per halaman tidak valid.',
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

    public function filters(): CatalogFilters
    {
        return CatalogFilters::fromValidated($this->validated());
    }
}
