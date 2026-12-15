<?php

namespace App\Http\Requests\Api\V1\Animals;

use App\Enums\PermissionKey;
use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class StoreAnimalPhotosRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(PermissionKey::AnimalPhotosManage->value);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'photos' => ['required', 'array', 'min:1', 'max:12'],
            'photos.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photos.required' => 'Pilih minimal satu foto.',
            'photos.array' => 'Pilih minimal satu foto.',
            'photos.min' => 'Pilih minimal satu foto.',
            'photos.max' => 'Paling banyak 12 foto sekali unggah.',
            'photos.*.required' => 'Foto gagal terkirim. Coba pilih ulang.',
            'photos.*.file' => 'Foto gagal terkirim. Coba pilih ulang.',
            'photos.*.uploaded' => 'Foto gagal terkirim. Ukurannya mungkin terlalu besar.',
            'photos.*.image' => 'File harus berupa foto (JPG, PNG, atau WEBP).',
            'photos.*.mimes' => 'File harus berupa foto (JPG, PNG, atau WEBP).',
            'photos.*.max' => 'Ukuran foto paling besar 8 MB.',
        ];
    }

    /**
     * @return list<UploadedFile>
     */
    public function photos(): array
    {
        return array_values($this->file('photos', []));
    }
}
