<?php

namespace App\Http\Requests\Api\V1\Sales;

use App\Enums\PermissionKey;
use Illuminate\Foundation\Http\FormRequest;

class IndexSaleCorrectionsRequest extends FormRequest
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
