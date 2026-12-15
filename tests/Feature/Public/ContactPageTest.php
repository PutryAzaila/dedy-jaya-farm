<?php

namespace Tests\Feature\Public;

use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * /kontak: standalone contact page with map, WhatsApp, visiting and buying guidance, FAQ and JSON-LD.
 */
class ContactPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    private function configureFarm(array $overrides = []): void
    {
        app(SettingsService::class)->set(array_merge([
            'farm_name' => 'Dedy Jaya Farm',
            'whatsapp' => '081234567890',
            'address' => 'Jl. Kandang No. 1, Bogor',
            'google_maps_url' => 'https://www.google.com/maps/place/Dedy+Jaya+Farm/@-6.5971,106.8060,17z',
            'instagram_url' => 'https://instagram.com/dedyjayafarm',
            'contact_phone' => '0251-123456',
            'contact_email' => 'halo@dedyjayafarm.test',
            'opening_hours' => 'Setiap hari 07.00 – 17.00',
        ], $overrides));
    }

    public function test_contact_page_shows_every_contact_channel(): void
    {
        $this->configureFarm();

        $this->get('/kontak')
            ->assertOk()
            ->assertViewIs('pages.public.contact')
            ->assertSee('data-page="public/contact"', false)
            ->assertSee('Jl. Kandang No. 1, Bogor')
            ->assertSee('https://wa.me/6281234567890?text=', false)
            ->assertSee('href="tel:0251123456"', false)
            ->assertSee('href="mailto:halo@dedyjayafarm.test"', false)
            ->assertSee('Setiap hari 07.00 – 17.00')
            ->assertSee('https://instagram.com/dedyjayafarm', false)
            ->assertSee('Cara berkunjung')
            ->assertSee('Cara membeli')
            ->assertSee('Pertanyaan yang sering diajukan');
    }

    public function test_map_is_embedded_lazily_from_the_maps_link_coordinates(): void
    {
        $this->configureFarm();

        $this->get('/kontak')
            ->assertOk()
            ->assertSee('src="https://www.google.com/maps?q=-6.5971%2C106.8060&amp;output=embed"', false)
            ->assertSee('loading="lazy"', false)
            ->assertSee('https://www.google.com/maps/place/Dedy+Jaya+Farm/@-6.5971,106.8060,17z', false);
    }

    public function test_map_falls_back_to_the_address_when_the_link_has_no_coordinates(): void
    {
        $this->configureFarm(['google_maps_url' => 'https://maps.app.goo.gl/abc123']);

        $this->get('/kontak')
            ->assertOk()
            ->assertSee('src="https://www.google.com/maps?q=Jl.%20Kandang%20No.%201%2C%20Bogor&amp;output=embed"', false);
    }

    public function test_page_without_contact_settings_still_renders_without_empty_blocks(): void
    {
        app(SettingsService::class)->set(['whatsapp' => null, 'address' => null, 'google_maps_url' => null, 'contact_email' => null, 'contact_phone' => null, 'instagram_url' => null, 'opening_hours' => null]);

        $this->get('/kontak')
            ->assertOk()
            ->assertDontSee('output=embed', false)
            ->assertDontSee('mailto:', false)
            ->assertSee('Cara membeli');
    }

    public function test_contact_page_has_its_own_seo_breadcrumb_and_json_ld(): void
    {
        $this->configureFarm();

        $this->get('/kontak')
            ->assertOk()
            ->assertSee('<title>Kontak &amp; lokasi - Dedy Jaya Farm</title>', false)
            ->assertSee('<link rel="canonical" href="'.url('/kontak').'">', false)
            ->assertSee('<meta name="robots" content="index, follow">', false)
            ->assertSee('"@type":"ContactPage"', false)
            ->assertSee('"@type":"LocalBusiness"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('"openingHours":"Setiap hari 07.00 – 17.00"', false);
    }

    public function test_navigation_and_footer_link_to_the_contact_page(): void
    {
        $response = $this->get('/kontak')->assertOk();

        $this->assertMatchesRegularExpression('#href="'.preg_quote(url('/kontak'), '#').'"\s+aria-current="page"#', (string) $response->getContent());
        $response->assertDontSee('/#kontak', false);
    }
}
