<?php

namespace App\Http\Requests\Api\V1\Animals;

use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class ReorderAnimalPhotosRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('managePhotos', $this->route('animal')) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['required', 'integer', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'order.required' => 'Urutan foto tidak cocok. Muat ulang halaman lalu coba lagi.',
            'order.*' => 'Urutan foto tidak cocok. Muat ulang halaman lalu coba lagi.',
        ];
    }

    /**
     * @return list<int>
     */
    public function orderedIds(): array
    {
        return array_map('intval', array_values($this->validated('order')));
    }
}
