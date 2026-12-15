<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Site settings schema
    |--------------------------------------------------------------------------
    |
    | Every key that may be stored in the site_settings table, with its type
    | (string, bool, int, array) and default. App\Services\SettingsService is
    | the only reader/writer and casts values according to this map.
    |
    */

    'settings' => [
        // Identity
        'farm_name' => ['type' => 'string', 'default' => 'Dedy Jaya Farm'],
        'farm_tagline' => ['type' => 'string', 'default' => 'Peternakan sapi & kambing terpercaya'],
        'public_url' => ['type' => 'string', 'default' => null],
        'logo_path' => ['type' => 'string', 'default' => null], // public disk path, set via dashboard settings

        // Contact
        'whatsapp' => ['type' => 'string', 'default' => null],
        'address' => ['type' => 'string', 'default' => null],
        'google_maps_url' => ['type' => 'string', 'default' => null],
        'instagram_url' => ['type' => 'string', 'default' => null],
        'contact_phone' => ['type' => 'string', 'default' => null],
        'contact_email' => ['type' => 'string', 'default' => null],
        'opening_hours' => ['type' => 'string', 'default' => null],

        // Home page
        'hero_eyebrow' => ['type' => 'string', 'default' => 'Peternakan keluarga'],
        'hero_title' => ['type' => 'string', 'default' => 'Sapi & kambing sehat, riwayatnya jelas'],
        'hero_description' => ['type' => 'string', 'default' => 'Setiap ternak tercatat berat, kesehatan, dan perawatannya. Pindai QR di kandang atau lihat langsung di sini.'],
        'about_title' => ['type' => 'string', 'default' => null],
        'about_description' => ['type' => 'string', 'default' => null],
        'home_show_hero' => ['type' => 'bool', 'default' => true],
        'home_show_traceability' => ['type' => 'bool', 'default' => true],
        'home_show_featured' => ['type' => 'bool', 'default' => true],
        'home_show_care_story' => ['type' => 'bool', 'default' => true],
        'home_show_contact' => ['type' => 'bool', 'default' => true],
        'home_featured_animal_ids' => ['type' => 'array', 'default' => []],

        // Features
        'booking_requests_enabled' => ['type' => 'bool', 'default' => false],

        // System
        'setup_completed_at' => ['type' => 'string', 'default' => null],
    ],

    'settings_cache_key' => 'farm.settings.v1',

    /*
    |--------------------------------------------------------------------------
    | Setup guard
    |--------------------------------------------------------------------------
    |
    | Paths (Request::is patterns) that stay reachable before the setup wizard
    | has been completed. Everything else redirects to /setup (web) or answers
    | 409 {"setup_required": true} (JSON).
    |
    */

    'setup' => [
        'path' => '/setup',
        'allowed_paths' => [
            'setup', 'setup/*',
            'api/v1/setup', 'api/v1/setup/*',
            'sanctum/csrf-cookie',
            'up',
            'build/*', 'storage/*',
            'favicon.ico', 'robots.txt', 'sitemap.xml', 'sitemaps/*', 'llms.txt', 'llms-full.txt', 'manifest.webmanifest', 'sw.js',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Operational rules
    |--------------------------------------------------------------------------
    */

    'booking_default_expiry_days' => 7,
    'not_weighed_warning_days' => 30,

    'qr' => [
        'code_prefix' => 'Q',
        'code_min_digits' => 3,
    ],

];
