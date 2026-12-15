<?php

namespace App\Http\Requests\Api\V1\Sales;

use App\Http\Requests\Api\V1\ApiFormRequest;
use App\Models\SaleCorrection;

/**
 * Owner-level "Koreksi penjualan": cancel a recorded sale with a reason (dashboard:sale-corrections:create).
 */
class CorrectSaleRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', SaleCorrection::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:1000']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan koreksi wajib diisi.',
            'reason.max' => 'Alasan maksimal 1000 huruf.',
        ];
    }
}
