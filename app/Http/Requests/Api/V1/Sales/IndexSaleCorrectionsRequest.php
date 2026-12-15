<?php

namespace App\Http\Requests\Api\V1\Sales;

use App\Http\Requests\Api\V1\ApiFormRequest;
use App\Models\SaleCorrection;

class IndexSaleCorrectionsRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', SaleCorrection::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
