<?php

namespace App\Http\Requests\Api\V1\Settings;

use App\Enums\AnimalStatus;
use App\Enums\SettingsGroup;
use App\Http\Requests\Api\V1\ApiFormRequest;
use App\Support\PublicBaseUrl;
use App\Support\WhatsappNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Validates one settings tab; the rules depend on the {group} route parameter.
 * Fields of other groups are rejected (FormRequest::failOnUnknownFields).
 */
class UpdateSettingsRequest extends ApiFormRequest
{
    public const int MAX_FEATURED = 9;

    /**
     * Authorization is handled by the route's can:dashboard:settings:update middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function group(): SettingsGroup
    {
        $group = $this->route('group');

        return $group instanceof SettingsGroup ? $group : SettingsGroup::from((string) $group);
    }

    /**
     * @return array<string, ValidationRule|Closure|array<mixed>|string>
     */
    public function rules(): array
    {
        return match ($this->group()) {
            SettingsGroup::Profile => [
                'farm_name' => ['required', 'string', 'max:80'],
                'farm_tagline' => ['nullable', 'string', 'max:150'],
                'about_title' => ['nullable', 'string', 'max:150'],
                'about_description' => ['nullable', 'string', 'max:3000'],
            ],
            SettingsGroup::Contact => [
                'whatsapp' => ['required', 'string', 'max:30', $this->whatsappRule()],
                'address' => ['required', 'string', 'max:255'],
                'google_maps_url' => ['nullable', 'string', 'max:500', $this->googleMapsRule()],
                'instagram_url' => ['nullable', 'string', 'max:500', $this->instagramRule()],
                'contact_phone' => ['nullable', 'string', 'max:40'],
                'contact_email' => ['nullable', 'email', 'max:150'],
                'opening_hours' => ['nullable', 'string', 'max:150'],
            ],
            SettingsGroup::Home => [
                'hero_eyebrow' => ['required', 'string', 'max:100'],
                'hero_title' => ['required', 'string', 'max:150'],
                'hero_description' => ['required', 'string', 'max:500'],
                'home_show_hero' => ['required', 'boolean'],
                'home_show_traceability' => ['required', 'boolean'],
                'home_show_featured' => ['required', 'boolean'],
                'home_show_care_story' => ['required', 'boolean'],
                'home_show_contact' => ['required', 'boolean'],
                'home_featured_animal_ids' => ['present', 'array', 'max:'.self::MAX_FEATURED],
                'home_featured_animal_ids.*' => [
                    'bail', 'integer', 'distinct',
                    Rule::exists('animals', 'id')
                        ->where('status', AnimalStatus::Available->value)
                        ->where('is_published', true)
                        ->whereNull('deleted_at'),
                ],
            ],
            SettingsGroup::PublicUrl => [
                'public_url' => ['required', 'string', 'max:255', $this->publicUrlRule()],
                'confirm_change' => ['sometimes', 'boolean'],
            ],
            SettingsGroup::Booking => [
                'booking_requests_enabled' => ['required', 'boolean'],
            ],
        };
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'farm_name.required' => 'Nama peternakan wajib diisi.',
            'farm_name.max' => 'Nama peternakan paling banyak 80 huruf.',
            'farm_tagline.max' => 'Slogan paling banyak 150 huruf.',
            'about_title.max' => 'Judul "Tentang kami" paling banyak 150 huruf.',
            'about_description.max' => 'Cerita "Tentang kami" paling banyak 3.000 huruf.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.max' => 'Nomor WhatsApp tidak valid. Contoh: 0812-3456-7890.',
            'address.required' => 'Alamat peternakan wajib diisi.',
            'address.max' => 'Alamat paling banyak 255 huruf.',
            'google_maps_url.max' => 'Tautan Google Maps terlalu panjang.',
            'instagram_url.max' => 'Tautan Instagram terlalu panjang.',
            'contact_phone.max' => 'Nomor telepon paling banyak 40 karakter.',
            'contact_email.email' => 'Alamat email tidak valid.',
            'contact_email.max' => 'Alamat email terlalu panjang.',
            'opening_hours.max' => 'Jam buka paling banyak 150 huruf.',
            'hero_eyebrow.required' => 'Tulisan kecil di atas judul wajib diisi.',
            'hero_eyebrow.max' => 'Tulisan kecil paling banyak 100 huruf.',
            'hero_title.required' => 'Judul besar wajib diisi.',
            'hero_title.max' => 'Judul besar paling banyak 150 huruf.',
            'hero_description.required' => 'Kalimat penjelasan wajib diisi.',
            'hero_description.max' => 'Kalimat penjelasan paling banyak 500 huruf.',
            'home_show_*.required' => 'Pilih tampil atau sembunyikan.',
            'home_show_*.boolean' => 'Pilih tampil atau sembunyikan.',
            'home_featured_animal_ids.present' => 'Daftar ternak unggulan wajib dikirim (boleh kosong).',
            'home_featured_animal_ids.array' => 'Daftar ternak unggulan tidak valid.',
            'home_featured_animal_ids.max' => 'Pilih paling banyak '.self::MAX_FEATURED.' ternak unggulan.',
            'home_featured_animal_ids.*.integer' => 'Ternak unggulan tidak valid.',
            'home_featured_animal_ids.*.distinct' => 'Ternak unggulan tidak boleh dipilih dua kali.',
            'home_featured_animal_ids.*.exists' => 'Ternak unggulan harus ternak yang tersedia dan tampil di website.',
            'public_url.required' => 'Alamat website wajib diisi.',
            'public_url.max' => 'Alamat website terlalu panjang.',
            'confirm_change.boolean' => 'Konfirmasi tidak valid.',
            'booking_requests_enabled.required' => 'Pilih nyala atau mati.',
            'booking_requests_enabled.boolean' => 'Pilih nyala atau mati.',
        ];
    }

    private function whatsappRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || preg_match('/^[0-9+().\s-]{8,30}$/', $value) !== 1 || WhatsappNumber::normalize($value) === null) {
                $fail('Nomor WhatsApp tidak valid. Contoh: 0812-3456-7890.');
            }
        };
    }

    private function googleMapsRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $parts = is_string($value) ? parse_url($value) : false;
            $host = strtolower((string) ($parts['host'] ?? ''));
            $path = (string) ($parts['path'] ?? '');

            $valid = is_array($parts)
                && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
                && (
                    (in_array($host, ['google.com', 'www.google.com', 'maps.google.com'], true) && str_starts_with($path, '/maps'))
                    || in_array($host, ['maps.app.goo.gl', 'goo.gl'], true)
                    || ($host === 'maps.google.co.id')
                    || ($host === 'www.google.co.id' && str_starts_with($path, '/maps'))
                );

            if (! $valid) {
                $fail('Tautan Google Maps tidak valid. Salin tautan dari tombol "Bagikan" di Google Maps.');
            }
        };
    }

    private function instagramRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $parts = is_string($value) ? parse_url($value) : false;

            $valid = is_array($parts)
                && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
                && in_array(strtolower((string) ($parts['host'] ?? '')), ['instagram.com', 'www.instagram.com'], true)
                && trim((string) ($parts['path'] ?? ''), '/') !== '';

            if (! $valid) {
                $fail('Tautan Instagram tidak valid. Contoh: https://instagram.com/namaakun.');
            }
        };
    }

    private function publicUrlRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || PublicBaseUrl::normalize($value) === null) {
                $fail('Masukkan alamat website saja, contoh: https://dedyjayafarm.com (tanpa /halaman di belakangnya).');
            }
        };
    }
}
