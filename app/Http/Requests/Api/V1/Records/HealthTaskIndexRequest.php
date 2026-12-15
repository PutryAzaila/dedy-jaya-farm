<?php

namespace App\Http\Requests\Api\V1\Records;

use App\Enums\HealthTaskGroup;
use App\Enums\Species;
use App\Http\Requests\Api\V1\ApiFormRequest;
use App\Models\HealthRecord;
use Illuminate\Validation\Rule;

/**
 * Filters of the health task overview: group (default overdue), species, q (tag/name).
 */
class HealthTaskIndexRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', HealthRecord::class) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'group' => ['nullable', Rule::enum(HealthTaskGroup::class)],
            'species' => ['nullable', Rule::enum(Species::class)],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'group.enum' => 'Pilihan kelompok jadwal tidak dikenal.',
            'species.enum' => 'Pilih jenis ternak: sapi atau kambing.',
            'q.max' => 'Kata pencarian terlalu panjang.',
            'page.integer' => 'Halaman tidak valid.',
            'page.min' => 'Halaman tidak valid.',
        ];
    }

    public function group(): HealthTaskGroup
    {
        return HealthTaskGroup::tryFrom((string) $this->validated('group')) ?? HealthTaskGroup::Overdue;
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
