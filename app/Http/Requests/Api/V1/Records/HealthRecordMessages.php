<?php

namespace App\Http\Requests\Api\V1\Records;

use App\Support\YouTube;

/**
 * Indonesian messages shared by the health record requests.
 */
trait HealthRecordMessages
{
    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Pilih: sudah dilakukan atau dijadwalkan.',
            'type.in' => 'Pilih: sudah dilakukan atau dijadwalkan.',
            'category.required' => 'Pilih jenis catatan kesehatan.',
            'category.enum' => 'Pilih jenis catatan kesehatan.',
            'title.required' => 'Isi nama kegiatan, contoh: Vaksin PMK.',
            'title.string' => 'Isi nama kegiatan, contoh: Vaksin PMK.',
            'title.max' => 'Nama kegiatan paling banyak 150 huruf.',
            'description.string' => 'Keterangan tidak valid.',
            'description.max' => 'Keterangan paling banyak 3000 huruf.',
            'performed_at.required' => 'Isi tanggal kegiatan dilakukan.',
            'performed_at.date' => 'Tanggal dilakukan tidak valid.',
            'performed_at.before_or_equal' => 'Tanggal dilakukan tidak boleh setelah hari ini. Untuk rencana, pilih "Jadwalkan".',
            'performed_at.prohibited' => 'Tanggal dilakukan hanya diisi untuk kegiatan yang sudah dilakukan.',
            'scheduled_for.required' => 'Isi tanggal jadwal.',
            'scheduled_for.date' => 'Tanggal jadwal tidak valid.',
            'scheduled_for.after_or_equal' => 'Tanggal jadwal tidak boleh sebelum hari ini.',
            'scheduled_for.prohibited' => 'Tanggal jadwal hanya diisi untuk kegiatan yang dijadwalkan.',
            'next_scheduled_for.date' => 'Tanggal jadwal berikutnya tidak valid.',
            'next_scheduled_for.after' => 'Jadwal berikutnya harus setelah hari ini.',
            'next_scheduled_for.prohibited' => 'Jadwal berikutnya hanya bisa diisi saat mencatat kegiatan yang sudah dilakukan.',
            'product_or_dose.string' => 'Obat / dosis tidak valid.',
            'product_or_dose.max' => 'Obat / dosis paling banyak 150 huruf.',
            'vet_name.string' => 'Nama petugas tidak valid.',
            'vet_name.max' => 'Nama petugas paling banyak 100 huruf.',
            'cost.integer' => 'Biaya harus berupa angka rupiah.',
            'cost.min' => 'Biaya tidak boleh kurang dari 0.',
            'cost.max' => 'Biaya terlalu besar. Periksa lagi angkanya.',
            'is_public.boolean' => 'Pilihan tampil di website tidak valid.',
            'youtube_url.string' => YouTube::INVALID_MESSAGE,
            'youtube_url.max' => 'Tautan video terlalu panjang.',
            'skip_reason.required' => 'Tulis alasan singkat kenapa jadwal ini dilewati.',
            'skip_reason.string' => 'Tulis alasan singkat kenapa jadwal ini dilewati.',
            'skip_reason.max' => 'Alasan paling banyak 255 huruf.',
            'skip_reason.prohibited' => 'Alasan dilewati hanya untuk jadwal yang dilewati.',
        ];
    }

    /**
     * Rules for the optional detail fields shared by every health form.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function detailRules(): array
    {
        return [
            'description' => ['nullable', 'string', 'max:3000'],
            'product_or_dose' => ['nullable', 'string', 'max:150'],
            'vet_name' => ['nullable', 'string', 'max:100'],
            'cost' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'youtube_url' => ['nullable', 'string', 'max:255', YouTube::rule()],
        ];
    }
}
