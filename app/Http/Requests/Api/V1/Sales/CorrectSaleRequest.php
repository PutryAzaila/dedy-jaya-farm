<?php

namespace App\Http\Requests\Api\V1\Sales;

use App\Enums\PermissionKey;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Owner-level "Koreksi penjualan": cancel a recorded sale with a reason (sales.correct).
 */
class CorrectSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionKey::SalesCorrect->value);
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
