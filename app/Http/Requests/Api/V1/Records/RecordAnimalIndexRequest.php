<?php

namespace App\Http\Requests\Api\V1\Records;

use App\Enums\Species;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Picker search: q matches tag number, name or exact QR code; optional species.
 */
class RecordAnimalIndexRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'species' => ['nullable', Rule::enum(Species::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'q.max' => 'Kata pencarian terlalu panjang.',
            'species.enum' => 'Pilih jenis ternak: sapi atau kambing.',
            'page.integer' => 'Halaman tidak valid.',
            'page.min' => 'Halaman tidak valid.',
        ];
    }

    public function species(): ?Species
    {
        return Species::tryFrom((string) $this->validated('species'));
    }

    public function search(): ?string
    {
        $term = trim((string) $this->validated('q'));

        return $term === '' ? null : $term;
    }
}
