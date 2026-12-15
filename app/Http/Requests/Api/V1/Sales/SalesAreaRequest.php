<?php

namespace App\Http\Requests\Api\V1\Sales;

use App\Http\Requests\Api\V1\ApiFormRequest;

/**
 * The bookings & sales overview: any permission of PermissionKey::salesArea() (gate "view-sales-area").
 */
class SalesAreaRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('view-sales-area') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
