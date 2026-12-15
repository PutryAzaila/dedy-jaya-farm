<?php

namespace App\Http\Requests\Api\V1\Sales;

use App\Enums\PermissionKey;
use App\Http\Requests\Api\V1\ApiFormRequest;

class IndexSaleCorrectionsRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionKey::SaleCorrectionsView->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
