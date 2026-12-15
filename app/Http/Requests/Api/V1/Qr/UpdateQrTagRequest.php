<?php

namespace App\Http\Requests\Api\V1\Qr;

use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateQrTagRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('qrTag')) ?? false;
    }

    protected function prepareForValidation(): void
    {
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
            'label_note' => ['present', 'nullable', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'label_note.present' => 'Isi catatan untuk QR ini (boleh dikosongkan).',
            'label_note.max' => 'Catatan paling banyak 150 huruf.',
        ];
    }
}
