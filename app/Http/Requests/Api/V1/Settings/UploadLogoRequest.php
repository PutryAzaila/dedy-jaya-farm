<?php

namespace App\Http\Requests\Api\V1\Settings;

use App\Http\Requests\Api\V1\ApiFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class UploadLogoRequest extends ApiFormRequest
{
    public const int MAX_KILOBYTES = 2048;

    /**
     * Largest accepted width/height; guards the server against huge "decompression bomb" images.
     */
    public const int MAX_DIMENSION = 6000;

    /**
     * Authorization is handled by the route's can:dashboard:settings:update middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * SVG is refused (the image rule excludes it) because it can carry scripts.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'logo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_KILOBYTES, 'dimensions:max_width='.self::MAX_DIMENSION.',max_height='.self::MAX_DIMENSION],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'logo.required' => 'Pilih gambar logo dulu.',
            'logo.file' => 'Logo gagal diunggah. Coba pilih gambarnya lagi.',
            'logo.image' => 'Logo harus berupa gambar JPG, PNG, atau WebP.',
            'logo.mimes' => 'Logo harus berupa gambar JPG, PNG, atau WebP.',
            'logo.max' => 'Ukuran logo paling besar 2 MB.',
            'logo.dimensions' => 'Gambar logo terlalu besar. Pilih gambar yang lebih kecil.',
        ];
    }
}
