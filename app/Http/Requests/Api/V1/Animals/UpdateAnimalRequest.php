<?php

namespace App\Http\Requests\Api\V1\Animals;

use App\Enums\Species;
use App\Models\Animal;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Edit an animal. Species, status and the initial weight cannot be changed here
 * (unknown fields are rejected): status changes go through booking/sale/archive actions.
 */
class UpdateAnimalRequest extends AnimalFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->animal()) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->sharedRules();
    }

    protected function species(): ?Species
    {
        return $this->animal()->species;
    }

    protected function ignoredAnimalId(): ?int
    {
        return $this->animal()->id;
    }

    private function animal(): Animal
    {
        /** @var Animal */
        return $this->route('animal');
    }
}
