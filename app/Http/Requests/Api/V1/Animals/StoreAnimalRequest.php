<?php

namespace App\Http\Requests\Api\V1\Animals;

use App\Enums\Species;
use App\Models\Animal;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreAnimalRequest extends AnimalFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Animal::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $species = $this->species();

        return [
            'species' => ['required', Rule::enum(Species::class)],
            ...$this->sharedRules(),
            'initial_weight_kg' => ['nullable', 'numeric', 'min:1', 'max:'.($species?->maxWeightKg() ?? 2000)],
        ];
    }

    protected function species(): ?Species
    {
        return is_string($this->input('species')) ? Species::tryFrom($this->input('species')) : null;
    }

    protected function ignoredAnimalId(): ?int
    {
        return null;
    }
}
