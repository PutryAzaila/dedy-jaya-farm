<?php

namespace App\Http\Requests\Api\V1\Rbac;

use App\Http\Requests\Api\V1\ApiFormRequest;

class ListUsersRequest extends ApiFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
