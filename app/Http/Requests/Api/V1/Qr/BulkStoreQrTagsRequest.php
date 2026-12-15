<?php

namespace App\Http\Requests\Api\V1\Qr;

use App\Http\Requests\Api\V1\ApiFormRequest;
use App\Models\QrTag;
use Illuminate\Contracts\Validation\ValidationRule;

class BulkStoreQrTagsRequest extends ApiFormRequest
{
    public const int MAX_PER_REQUEST = 50;

    public function authorize(): bool
    {
        return $this->user()?->can('create', QrTag::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'count' => ['required', 'integer', 'min:1', 'max:'.self::MAX_PER_REQUEST],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'count.required' => 'Isi jumlah QR yang mau dibuat.',
            'count.integer' => 'Jumlah QR harus berupa angka.',
            'count.min' => 'Jumlah QR minimal 1.',
            'count.max' => 'Jumlah QR paling banyak '.self::MAX_PER_REQUEST.' sekali buat.',
        ];
    }
}
