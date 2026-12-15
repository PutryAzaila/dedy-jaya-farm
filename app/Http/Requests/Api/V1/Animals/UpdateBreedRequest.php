<?php

namespace App\Http\Requests\Api\V1\Animals;

use App\Enums\PermissionKey;

/**
 * Edit a breed (name, search aliases, order): dashboard:breeds:update.
 */
class UpdateBreedRequest extends BreedFormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionKey::BreedsUpdate->value);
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
