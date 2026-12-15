<?php

namespace App\Http\Requests\Api\V1\Animals;

/**
 * Edit a breed (name, search aliases, order): dashboard:breeds:update.
 */
class UpdateBreedRequest extends BreedFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('breed')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['sort_order'] = ['required', 'integer', 'min:0', 'max:9999'];

        return $rules;
    }

    public function sortOrder(): int
    {
        return (int) $this->validated('sort_order');
    }
}
