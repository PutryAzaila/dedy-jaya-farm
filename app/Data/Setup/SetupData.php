<?php

namespace App\Data\Setup;

use App\Rules\IndonesianWhatsapp;
use Illuminate\Validation\Rules\Password;

/**
 * Everything the first-run setup needs: farm profile, contact and the owner account.
 * Shared by the setup wizard API and the `farm:setup` command (same rules and messages).
 */
final readonly class SetupData
{
    public function __construct(
        public string $farmName,
        public ?string $farmTagline,
        public string $whatsapp,
        public ?string $address,
        public ?string $googleMapsUrl,
        public string $ownerName,
        public string $ownerEmail,
        public ?string $ownerPhone,
        public string $password,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        $optional = fn (string $key): ?string => filled($validated[$key] ?? null) ? trim((string) $validated[$key]) : null;

        return new self(
            farmName: trim((string) $validated['farm_name']),
            farmTagline: $optional('farm_tagline'),
            whatsapp: (string) $validated['whatsapp'],
            address: $optional('address'),
            googleMapsUrl: $optional('google_maps_url'),
            ownerName: trim((string) $validated['owner_name']),
            ownerEmail: mb_strtolower(trim((string) $validated['owner_email'])),
            ownerPhone: filled($validated['owner_phone'] ?? null) ? preg_replace('/[^\d+]/', '', (string) $validated['owner_phone']) : null,
            password: (string) $validated['password'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'farm_name' => ['required', 'string', 'max:100'],
            'farm_tagline' => ['nullable', 'string', 'max:150'],
            'whatsapp' => ['required', 'string', 'max:25', new IndonesianWhatsapp],
            'address' => ['nullable', 'string', 'max:500'],
            'google_maps_url' => ['nullable', 'url:http,https', 'max:500'],
            'owner_name' => ['required', 'string', 'max:100'],
            'owner_email' => ['required', 'string', 'email', 'max:150'],
            'owner_phone' => ['nullable', 'string', 'max:20', 'regex:/^[\d\s+\-().]+$/'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi. Pembeli akan menghubungi nomor ini.',
            'owner_phone.regex' => 'Nomor HP hanya boleh berisi angka.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'farm_name' => 'nama peternakan',
            'farm_tagline' => 'slogan',
            'whatsapp' => 'nomor WhatsApp',
            'address' => 'alamat',
            'google_maps_url' => 'link Google Maps',
            'owner_name' => 'nama pemilik',
            'owner_email' => 'email pemilik',
            'owner_phone' => 'nomor HP pemilik',
            'password' => 'kata sandi',
        ];
    }
}
