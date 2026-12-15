<?php

namespace App\Http\Requests\Api\V1\Rbac;

use App\Http\Requests\Api\V1\ApiFormRequest;
use App\Models\User;

class ListUsersRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', User::class) ?? false;
    }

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
