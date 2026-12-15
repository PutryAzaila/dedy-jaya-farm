<?php

namespace App\Http\Requests\Api\V1\Animals;

use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class PublishAnimalRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('publish', $this->route('animal')) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return ['is_published' => ['required', 'boolean']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'is_published.required' => 'Pilih tampil atau sembunyikan dari website.',
            'is_published.boolean' => 'Pilih tampil atau sembunyikan dari website.',
        ];
    }
}
