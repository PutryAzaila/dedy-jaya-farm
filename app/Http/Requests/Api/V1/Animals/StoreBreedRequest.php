<?php

namespace App\Http\Requests\Api\V1\Animals;

use App\Enums\Species;
use App\Models\Breed;
use Illuminate\Validation\Rule;

/**
 * Add a breed: from the animal form combobox ("Tambah ras ...", idempotent) or the breeds page
 * (`strict`: a name that already exists is an error). Needs dashboard:breeds:create.
 */
class StoreBreedRequest extends BreedFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Breed::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'species' => ['required', Rule::enum(Species::class)],
            'strict' => ['nullable', 'boolean'],
            ...parent::rules(),
        ];
    }

    public function species(): Species
    {
        return Species::from($this->validated('species'));
    }

    /**
     * The breeds page wants an error for a name that already exists; the combobox just reuses it.
     */
    public function isStrict(): bool
    {
        return (bool) $this->validated('strict', false);
    }
}
