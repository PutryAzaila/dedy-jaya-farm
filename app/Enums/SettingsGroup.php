<?php

namespace App\Enums;

/**
 * Tabs of the dashboard settings page; each groups a set of site_settings keys
 * and is saved on its own via PUT /api/v1/settings/{group}.
 */
enum SettingsGroup: string
{
    case Profile = 'profil';
    case Contact = 'kontak';
    case Home = 'beranda';
    case PublicUrl = 'alamat-web-qr';
    case Booking = 'booking';

    public function label(): string
    {
        return match ($this) {
            self::Profile => 'Profil peternakan',
            self::Contact => 'Kontak',
            self::Home => 'Tampilan beranda',
            self::PublicUrl => 'Alamat web & QR',
            self::Booking => 'Booking online',
        };
    }

    /**
     * Site setting keys edited in this group.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return match ($this) {
            self::Profile => ['farm_name', 'farm_tagline', 'about_title', 'about_description'],
            self::Contact => ['whatsapp', 'address', 'google_maps_url', 'instagram_url', 'contact_phone', 'contact_email', 'opening_hours'],
            self::Home => [
                'hero_eyebrow', 'hero_title', 'hero_description',
                'home_show_hero', 'home_show_traceability', 'home_show_featured', 'home_show_care_story', 'home_show_contact',
                'home_featured_animal_ids',
            ],
            self::PublicUrl => ['public_url'],
            self::Booking => ['booking_requests_enabled'],
        };
    }

    /**
     * Toast text shown after a successful save.
     *
     * @param  array<string, mixed>  $values  the saved values
     */
    public function savedMessage(array $values = []): string
    {
        return match ($this) {
            self::Profile => 'Profil peternakan sudah disimpan.',
            self::Contact => 'Kontak sudah disimpan.',
            self::Home => 'Tampilan beranda sudah disimpan.',
            self::PublicUrl => 'Alamat website sudah disimpan.',
            self::Booking => ($values['booking_requests_enabled'] ?? false)
                ? 'Booking online sudah dinyalakan.'
                : 'Booking online sudah dimatikan.',
        };
    }
}
