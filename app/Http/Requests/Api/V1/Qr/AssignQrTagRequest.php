<?php

namespace App\Http\Requests\Api\V1\Qr;

use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class AssignQrTagRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('assign', $this->route('qrTag')) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'animal_id' => ['required', 'integer', Rule::exists('animals', 'id')->withoutTrashed()],
            'move' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'animal_id.required' => 'Pilih ternak yang mau dipasangi QR.',
            'animal_id.integer' => 'Ternak yang dipilih tidak ditemukan.',
            'animal_id.exists' => 'Ternak yang dipilih tidak ditemukan.',
            'move.boolean' => 'Pilihan pindahkan QR tidak valid.',
        ];
    }
}
