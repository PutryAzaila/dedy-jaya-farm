<?php

namespace App\Http\Requests\Api\V1\Settings;

use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class FeaturedAnimalSearchRequest extends ApiFormRequest
{
    /**
     * Authorization is handled by the route's can:dashboard:settings:update middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'q.max' => 'Kata pencarian paling banyak 100 huruf.',
        ];
    }
}
