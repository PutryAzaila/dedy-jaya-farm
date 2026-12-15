<?php

namespace App\Http\Requests\Api\V1\Records;

use App\Enums\Species;
use App\Http\Requests\Api\V1\ApiFormRequest;
use App\Support\YouTube;

/**
 * Shared rules for creating and correcting a weighing. The weight limit comes from the
 * animal's species (Species::maxWeightKg); "32,5" is accepted as 32.5.
 */
abstract class WeightRecordRequest extends ApiFormRequest
{
    /**
     * Species of the animal being weighed.
     */
    abstract protected function species(): Species;

    protected function prepareForValidation(): void
    {
        $weight = $this->input('weight_kg');

        if (is_string($weight)) {
            $this->merge(['weight_kg' => str_replace(',', '.', trim($weight))]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'weighed_at' => ['bail', 'required', 'date', 'before_or_equal:today'],
            'weight_kg' => ['bail', 'required', 'numeric', 'min:1', 'max:'.$this->species()->maxWeightKg()],
            'note' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:12288'],
            'youtube_url' => ['nullable', 'string', 'max:255', YouTube::rule()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $species = $this->species();

        return [
            'weighed_at.required' => 'Isi tanggal timbang.',
            'weighed_at.date' => 'Tanggal timbang tidak valid.',
            'weighed_at.before_or_equal' => 'Tanggal timbang tidak boleh setelah hari ini.',
            'weight_kg.required' => 'Isi bobot ternak dalam kg.',
            'weight_kg.numeric' => 'Bobot harus berupa angka, contoh 315 atau 32,5.',
            'weight_kg.min' => 'Bobot paling sedikit 1 kg.',
            'weight_kg.max' => 'Bobot '.mb_strtolower($species->label()).' paling berat '.$species->maxWeightKg().' kg. Periksa lagi angkanya.',
            'note.string' => 'Catatan tidak valid.',
            'note.max' => 'Catatan paling banyak 2000 huruf.',
            'photo.file' => 'Foto gagal diunggah. Coba pilih foto lagi.',
            'photo.uploaded' => 'Foto gagal diunggah. Coba pilih foto lagi.',
            'photo.mimes' => 'Foto harus berupa gambar JPG, PNG atau WebP.',
            'photo.max' => 'Ukuran foto paling besar 12 MB.',
            'youtube_url.string' => YouTube::INVALID_MESSAGE,
            'youtube_url.max' => 'Tautan video terlalu panjang.',
            'remove_photo.boolean' => 'Pilihan hapus foto tidak valid.',
        ];
    }
}
