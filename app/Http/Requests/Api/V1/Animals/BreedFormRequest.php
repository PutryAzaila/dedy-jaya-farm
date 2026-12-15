<?php

namespace App\Http\Requests\Api\V1\Animals;

use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

/**
 * Shared input rules of adding and editing a breed: name, search aliases and display order.
 */
abstract class BreedFormRequest extends ApiFormRequest
{
    public const int MAX_ALIASES = 10;

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => preg_replace('/\s+/u', ' ', trim($this->input('name')))]);
        }

        if (is_array($this->input('aliases'))) {
            $this->merge(['aliases' => $this->normalizedAliases($this->input('aliases'))]);
        }
    }

    /**
     * Trimmed, lower-case, no blanks, no repeats ("PO", " po ", "" become ["po"]).
     *
     * @param  array<mixed>  $aliases
     * @return array<int, mixed>
     */
    private function normalizedAliases(array $aliases): array
    {
        $clean = [];

        foreach ($aliases as $alias) {
            if ($alias === null) {
                continue;
            }

            if (! is_string($alias)) {
                $clean[] = $alias;

                continue;
            }

            $alias = Str::lower(preg_replace('/\s+/u', ' ', trim($alias)));

            if ($alias !== '' && ! in_array($alias, $clean, true)) {
                $clean[] = $alias;
            }
        }

        return $clean;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'aliases' => ['nullable', 'array', 'max:'.self::MAX_ALIASES],
            'aliases.*' => ['string', 'min:1', 'max:40'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * The breed slug comes from the name, so the name needs at least one letter or digit.
     *
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $validator->errors()->has('name') && Str::slug((string) $this->input('name')) === '') {
                    $validator->errors()->add('name', 'Nama ras harus berisi huruf atau angka.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'species.required' => 'Pilih jenis ternak dulu.',
            'species.enum' => 'Jenis ternak tidak dikenal.',
            'name.required' => 'Nama ras wajib diisi.',
            'name.min' => 'Nama ras paling sedikit 2 huruf.',
            'name.max' => 'Nama ras paling panjang 100 karakter.',
            'aliases.array' => 'Nama lain harus berupa daftar.',
            'aliases.max' => 'Nama lain paling banyak '.self::MAX_ALIASES.'.',
            'aliases.*.max' => 'Setiap nama lain paling panjang 40 karakter.',
            'aliases.*.string' => 'Nama lain harus berupa teks.',
            'sort_order.integer' => 'Urutan harus berupa angka.',
            'sort_order.min' => 'Urutan tidak boleh negatif.',
            'sort_order.max' => 'Urutan paling besar 9999.',
        ];
    }

    /**
     * @return list<string>
     */
    public function aliases(): array
    {
        return array_values(array_map('strval', (array) $this->validated('aliases', [])));
    }

    public function sortOrder(): ?int
    {
        $value = $this->validated('sort_order');

        return $value === null ? null : (int) $value;
    }
}
