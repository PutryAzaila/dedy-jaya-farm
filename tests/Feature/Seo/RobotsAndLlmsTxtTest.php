<?php

namespace Tests\Feature\Seo;

use App\Models\Animal;
use App\Models\HealthRecord;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RobotsAndLlmsTxtTest extends TestCase
{
    use RefreshDatabase;

    public function test_robots_blocks_everything_outside_production(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $this->assertStringContainsString("User-agent: *\nDisallow: /", $response->getContent());
        $this->assertStringNotContainsString('Allow: /', $response->getContent());
    }

    public function test_robots_in_production_allows_public_pages_and_lists_sitemap(): void
    {
        $this->app['env'] = 'production';

        $content = $this->get('/robots.txt')->assertOk()->getContent();

        $this->assertStringContainsString('Allow: /', $content);
        $this->assertStringContainsString('Disallow: /dashboard', $content);
        $this->assertStringContainsString('Disallow: /api/', $content);
        $this->assertStringContainsString('Disallow: /setup', $content);
        $this->assertStringContainsString('User-agent: GPTBot', $content);
        $this->assertStringContainsString('Sitemap: '.url('/sitemap.xml'), $content);
        $this->assertStringNotContainsString('Disallow: /build', $content);
    }

    public function test_llms_txt_summarises_farm_and_lists_available_animals(): void
    {
        app(SettingsService::class)->set(['farm_name' => 'Peternakan Uji', 'whatsapp' => '081234567890']);
        $goat = Animal::factory()->goat()->create(['name' => 'Kambing Etawa Satu', 'price_min' => 4_500_000, 'price_max' => 4_500_000]);
        $cow = Animal::factory()->cow()->booked()->create(['name' => 'Sapi Dipesan']);
        Animal::factory()->cow()->sold()->create(['name' => 'Sapi Laku']);

        $response = $this->get('/llms.txt');

        $response->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $content = $response->getContent();
        $this->assertStringStartsWith('# Peternakan Uji', $content);
        $this->assertStringContainsString("\n> ", $content);
        $this->assertStringContainsString('## Kambing tersedia', $content);
        $this->assertStringContainsString('## Sapi tersedia', $content);
        $this->assertStringContainsString('[Kambing Etawa Satu]('.$goat->public_url.')', $content);
        $this->assertStringContainsString('Rp 4.500.000', $content);
        $this->assertStringContainsString('[Sapi Dipesan]('.$cow->public_url.')', $content);
        $this->assertStringContainsString('Sudah dipesan', $content);
        $this->assertStringNotContainsString('Sapi Laku', $content);
        $this->assertStringContainsString('## Halaman', $content);
    }

    public function test_llms_full_txt_includes_weight_and_public_health_timeline(): void
    {
        $animal = Animal::factory()->cow()->withWeights(2)->create(['name' => 'Bima']);
        HealthRecord::factory()->for($animal)->create(['title' => 'Vaksin PMK', 'cost' => 123456]);
        HealthRecord::factory()->for($animal)->private()->create(['title' => 'Rahasia']);

        $content = $this->get('/llms-full.txt')->assertOk()->getContent();

        $this->assertStringContainsString('### Bima', $content);
        $this->assertStringContainsString('Riwayat timbang', $content);
        $this->assertStringContainsString('Vaksin PMK', $content);
        $this->assertStringNotContainsString('Rahasia', $content);
        $this->assertStringNotContainsString('123456', $content);
    }

    public function test_llms_txt_reflects_new_farm_name_after_settings_change(): void
    {
        $this->get('/llms.txt')->assertOk();

        app(SettingsService::class)->set(['farm_name' => 'Nama Baru Peternakan']);

        $this->assertStringStartsWith('# Nama Baru Peternakan', $this->get('/llms.txt')->getContent());
    }
}
