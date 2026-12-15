<?php

namespace App\Http\Requests\Api\V1\Animals;

use App\Data\Animals\AdminAnimalFilters;
use App\Enums\Species;
use App\Http\Requests\Api\V1\ApiFormRequest;
use App\Models\Animal;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class IndexAnimalsRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Animal::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'species' => ['nullable', Rule::enum(Species::class)],
            'status' => ['nullable', Rule::in(AdminAnimalFilters::statusOptions())],
            'q' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(AdminAnimalFilters::sortOptions())],
            'sort_by' => ['nullable', 'string', Rule::in(AdminAnimalFilters::SORTABLE_COLUMNS)],
            'sort_dir' => ['nullable', 'string', Rule::in(AdminAnimalFilters::SORT_DIRECTIONS)],
            'breed_id' => ['nullable', 'integer'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'species.enum' => 'Jenis ternak tidak dikenal.',
            'status.in' => 'Pilihan status tidak dikenal.',
            'sort.in' => 'Pilihan urutan tidak dikenal.',
            'sort_by.in' => 'Kolom urutan tidak dikenal.',
            'sort_dir.in' => 'Arah urutan harus naik atau turun.',
            'q.max' => 'Kata pencarian paling panjang 100 karakter.',
            'per_page.between' => 'Jumlah per halaman antara 1 sampai 50.',
        ];
    }

    public function filters(): AdminAnimalFilters
    {
        $search = trim((string) $this->validated('q'));

        return new AdminAnimalFilters(
            species: $this->filled('species') ? Species::from($this->validated('species')) : null,
            status: $this->validated('status') ?? AdminAnimalFilters::STATUS_ACTIVE,
            search: $search === '' ? null : $search,
            breedId: $this->filled('breed_id') ? (int) $this->validated('breed_id') : null,
            perPage: (int) ($this->validated('per_page') ?? AdminAnimalFilters::DEFAULT_PER_PAGE),
            sort: $this->validated('sort') ?? AdminAnimalFilters::SORT_DEFAULT,
            sortBy: $this->validated('sort_by'),
            sortDirection: $this->validated('sort_dir') ?? 'asc',
        );
    }
}
