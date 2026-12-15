<?php

namespace Tests\Feature\Public;

use App\Models\Animal;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_renders_hero_search_featured_and_sitewide_json_ld(): void
    {
        app(SettingsService::class)->set(['hero_title' => 'Ternak sehat dari kandang kami', 'farm_name' => 'Peternakan Uji']);
        $animal = Animal::factory()->cow()->create(['name' => 'Bima']);

        $response = $this->get('/');

        $response->assertOk()
            ->assertViewIs('pages.public.home')
            ->assertSee('Ternak sehat dari kandang kami')
            ->assertSee('id="hero-search"', false)
            ->assertSee('action="'.url('/cari').'"', false)
            ->assertSee('Bima')
            ->assertSee($animal->public_url, false)
            ->assertSee('"@type":"LocalBusiness"', false)
            ->assertSee('"@type":"WebSite"', false)
            ->assertSee('search_term_string', false)
            ->assertSee('<link rel="canonical" href="'.url('/').'">', false)
            ->assertSee('data-page="public/home"', false);
    }

    public function test_public_navigation_has_species_sold_and_contact_items_but_no_old_pages(): void
    {
        $response = $this->get('/')->assertOk();

        foreach (['/', '/sapi', '/kambing', '/terjual', '/kontak'] as $path) {
            $response->assertSee('href="'.url($path).'"', false);
        }

        $response->assertSeeInOrder(['Beranda', 'Sapi', 'Kambing', 'Terjual', 'Kontak'])
            ->assertDontSee('href="'.url('/katalog'), false)
            ->assertDontSee('href="'.url('/cari').'"', false)
            ->assertDontSee('/#kontak', false);
    }

    public function test_hero_search_routes_through_species_detection(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-species-routing', false)
            ->assertSee('Cari di Sapi')
            ->assertSee('Cari di Kambing');
    }

    public function test_featured_uses_saved_ids_in_order_and_skips_unavailable(): void
    {
        $first = Animal::factory()->cow()->create(['name' => 'Pertama']);
        $second = Animal::factory()->goat()->create(['name' => 'Kedua']);
        $sold = Animal::factory()->cow()->sold()->create(['name' => 'SudahLaku']);
        Animal::factory()->cow()->create(['name' => 'BukanPilihan']);

        app(SettingsService::class)->set(['home_featured_animal_ids' => [$second->id, $sold->id, $first->id, 99999]]);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Kedua', 'Pertama'])
            ->assertDontSee('SudahLaku')
            ->assertDontSee('BukanPilihan');
    }

    public function test_featured_falls_back_to_newest_available_animals(): void
    {
        Animal::factory()->cow()->create(['name' => 'Lama', 'arrived_at' => now()->subYear()->toDateString()]);
        Animal::factory()->cow()->create(['name' => 'Baru', 'arrived_at' => now()->toDateString()]);

        $this->get('/')->assertOk()->assertSeeInOrder(['Baru', 'Lama']);
    }

    public function test_sections_can_be_hidden_from_settings(): void
    {
        app(SettingsService::class)->set(['home_show_featured' => false, 'home_show_care_story' => false]);
        Animal::factory()->cow()->create(['name' => 'Tersembunyi']);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Tersembunyi')
            ->assertDontSee('id="cerita-perawatan"', false)
            ->assertSee('id="cara-membeli"', false);
    }

    public function test_home_shows_friendly_empty_state_when_no_animals(): void
    {
        $this->get('/')->assertOk()->assertSee('Belum ada ternak yang tersedia');
    }

    public function test_traceability_stats_count_available_animals(): void
    {
        Animal::factory()->cow()->count(2)->create();
        Animal::factory()->goat()->create();
        Animal::factory()->goat()->sold()->create();

        $this->get('/')->assertOk()->assertSee('data-stat="available" data-value="3"', false);
    }
}
