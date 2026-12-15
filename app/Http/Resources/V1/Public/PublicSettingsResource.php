<?php

namespace App\Http\Resources\V1\Public;

use App\Support\WhatsappNumber;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public subset of site settings (contact + feature flags). Wraps the array returned
 * by SettingsService::all(); internal keys (setup, home layout) are never exposed.
 */
class PublicSettingsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $settings = (array) $this->resource;
        $whatsapp = filled($settings['whatsapp'] ?? null) ? WhatsappNumber::normalize((string) $settings['whatsapp']) : null;

        return [
            'farm_name' => $settings['farm_name'] ?? null,
            'farm_tagline' => $settings['farm_tagline'] ?? null,
            'whatsapp' => $whatsapp,
            'whatsapp_display' => $whatsapp ? WhatsappNumber::display($whatsapp) : null,
            'whatsapp_url' => $whatsapp ? WhatsappNumber::link($whatsapp) : null,
            'address' => $settings['address'] ?? null,
            'google_maps_url' => $settings['google_maps_url'] ?? null,
            'instagram_url' => $settings['instagram_url'] ?? null,
            'contact_phone' => $settings['contact_phone'] ?? null,
            'contact_email' => $settings['contact_email'] ?? null,
            'opening_hours' => $settings['opening_hours'] ?? null,
            'booking_requests_enabled' => (bool) ($settings['booking_requests_enabled'] ?? false),
        ];
    }
}
