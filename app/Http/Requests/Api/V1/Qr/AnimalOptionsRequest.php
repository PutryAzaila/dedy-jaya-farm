<?php

namespace App\Http\Requests\Api\V1\Qr;

use App\Http\Requests\Api\V1\ApiFormRequest;
use App\Models\QrTag;
use Illuminate\Contracts\Validation\ValidationRule;

class AnimalOptionsRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('assign', QrTag::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'without_tag' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'q.max' => 'Kata pencarian terlalu panjang.',
        ];
    }
}
