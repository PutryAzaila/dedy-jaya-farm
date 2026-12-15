<?php

namespace App\Http\Requests\Api\V1\Animals;

use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * qurban_override: null = automatic from age, true = always eligible, false = never.
 */
class QurbanOverrideRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('animal')) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return ['qurban_override' => ['present', 'nullable', 'boolean']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'qurban_override.present' => 'Pilih status qurban.',
            'qurban_override.boolean' => 'Pilihan qurban tidak valid.',
        ];
    }

    public function override(): ?bool
    {
        $value = $this->validated('qurban_override');

        return $value === null ? null : filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
