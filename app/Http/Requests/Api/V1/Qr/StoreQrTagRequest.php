<?php

namespace App\Http\Requests\Api\V1\Qr;

use App\Http\Requests\Api\V1\ApiFormRequest;
use App\Models\QrTag;
use App\Support\Qr\QrCodeSequence;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreQrTagRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', QrTag::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $code = QrCodeSequence::normalize($this->input('code'));
            $this->merge(['code' => $code === '' ? null : $code]);
        }

        if (is_string($this->input('label_note'))) {
            $this->merge(['label_note' => trim($this->input('label_note')) ?: null]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string', 'max:20', 'regex:/^[A-Z0-9-]+$/', Rule::unique('qr_tags', 'code')],
            'label_note' => ['nullable', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => 'Kode QR hanya boleh berisi huruf, angka, dan tanda minus (-).',
            'code.max' => 'Kode QR paling banyak 20 huruf.',
            'code.unique' => 'Kode QR '.$this->input('code').' sudah dipakai.',
            'label_note.max' => 'Catatan paling banyak 150 huruf.',
        ];
    }
}
