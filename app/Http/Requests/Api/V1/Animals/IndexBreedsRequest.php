<?php

namespace App\Http\Requests\Api\V1\Animals;

use App\Enums\PermissionKey;
use App\Enums\Species;
use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class IndexBreedsRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->canAny([PermissionKey::BreedsView->value, PermissionKey::AnimalsCreate->value, PermissionKey::AnimalsUpdate->value]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'species' => ['required', Rule::enum(Species::class)],
            'q' => ['nullable', 'string', 'max:100'],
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
        ];
    }

    public function species(): Species
    {
        return Species::from($this->validated('species'));
    }

    /**
     * Typed text from the combobox; empty means "all breeds of the species".
     */
    public function term(): string
    {
        return trim((string) $this->validated('q', ''));
    }
}
