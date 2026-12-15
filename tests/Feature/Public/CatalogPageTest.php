<?php

namespace Tests\Feature\Public;

use App\Models\Animal;
use App\Models\Breed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_catalog_server_renders_cows_and_goats_with_item_list(): void
    {
        Animal::factory()->cow()->create(['name' => 'Sapiku']);
        Animal::factory()->goat()->create(['name' => 'Kambingku']);
        Animal::factory()->cow()->sold()->create(['name' => 'Laku']);

        $this->get('/katalog')
            ->assertOk()
            ->assertViewIs('pages.public.catalog')
            ->assertSee('Sapiku')
            ->assertSee('Kambingku')
            ->assertDontSee('Laku')
            ->assertSee('"@type":"CollectionPage"', false)
            ->assertSee('"@type":"ItemList"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('<link rel="canonical" href="'.url('/katalog').'">', false)
            ->assertSee('data-page="public/catalog"', false);
    }

    public function test_species_catalog_lists_only_that_species(): void
    {
        Animal::factory()->cow()->create(['name' => 'Sapiku']);
        Animal::factory()->goat()->create(['name' => 'Kambingku']);

        $this->get('/sapi')->assertOk()->assertSee('Sapiku')->assertDontSee('Kambingku')->assertSee('Sapi');
        $this->get('/kambing')->assertOk()->assertSee('Kambingku')->assertDontSee('Sapiku');
    }

    public function test_booked_animals_show_after_available_with_badge(): void
    {
        Animal::factory()->cow()->booked()->create(['name' => 'ZetaDipesan', 'arrived_at' => now()->toDateString()]);
        Animal::factory()->cow()->create(['name' => 'AlfaSiap', 'arrived_at' => now()->subYear()->toDateString()]);

        $this->get('/sapi')->assertOk()->assertSeeInOrder(['AlfaSiap', 'Sudah dipesan', 'ZetaDipesan']);
    }

    public function test_filtered_catalog_is_noindex_and_applies_filters_server_side(): void
    {
        $breed = Breed::factory()->cow()->create(['name' => 'Bali Uji', 'slug' => 'bali-uji']);
        $other = Breed::factory()->cow()->create(['name' => 'Madura Uji', 'slug' => 'madura-uji']);
        Animal::factory()->cow()->create(['name' => 'Cocok', 'breed_id' => $breed->id]);
        Animal::factory()->cow()->create(['name' => 'TidakCocok', 'breed_id' => $other->id]);

        $this->get('/sapi?breed=bali-uji')
            ->assertOk()
            ->assertSee('Cocok')
            ->assertDontSee('TidakCocok')
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('<link rel="canonical" href="'.url('/sapi').'">', false);
    }

    public function test_invalid_filters_are_ignored_instead_of_failing(): void
    {
        Animal::factory()->cow()->create(['name' => 'Tetap']);

        $this->get('/sapi?sort=acak&weight_min=abc&gender=x')->assertOk()->assertSee('Tetap');
    }

    public function test_empty_catalog_shows_a_helpful_message(): void
    {
        $this->get('/kambing')->assertOk()->assertSee('Belum ada kambing yang tersedia');
    }

    public function test_has_crawlable_next_page_link_when_more_results(): void
    {
        Animal::factory()->goat()->count(13)->create();

        $this->get('/kambing')
            ->assertOk()
            ->assertSee('<link rel="next" href="'.url('/kambing?page=2').'">', false)
            ->assertSee('href="'.url('/kambing?page=2').'"', false);
    }

    public function test_unknown_species_path_is_404(): void
    {
        $this->get('/domba')->assertNotFound();
    }

    public function test_species_query_on_all_catalog_is_kept_for_load_more_and_noindexed(): void
    {
        Animal::factory()->cow()->create(['name' => 'Sapiku']);
        Animal::factory()->goat()->create(['name' => 'Kambingku']);

        $response = $this->get('/katalog?species=cow')
            ->assertOk()
            ->assertSee('Sapiku')
            ->assertDontSee('Kambingku')
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('<link rel="canonical" href="'.url('/katalog').'">', false);

        $this->assertSame('cow', $response->viewData('filters')->toQuery()['species']);
        $this->assertStringContainsString('\\u0022filters\\u0022:{\\u0022species\\u0022:\\u0022cow\\u0022}', (string) $response->getContent());
    }

    public function test_species_query_on_all_catalog_uses_species_heading_but_keeps_canonical(): void
    {
        Animal::factory()->cow()->create(['name' => 'Sapiku']);

        $this->get('/katalog?species=sapi')
            ->assertOk()
            ->assertSee('<h1 class="text-3xl font-extrabold text-brand-900 sm:text-4xl">Sapi dijual</h1>', false)
            ->assertSee('<title>Sapi dijual - ', false)
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('<link rel="canonical" href="'.url('/katalog').'">', false);
    }

    public function test_page_beyond_the_last_is_noindexed(): void
    {
        Animal::factory()->cow()->create();

        $this->get('/sapi?page=50')->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_catalog_uses_custom_controls_instead_of_native_ones(): void
    {
        Animal::factory()->cow()->create();

        $this->get('/katalog')
            ->assertOk()
            ->assertSee('data-form-control="select"', false)
            ->assertSee('data-form-control="combobox"', false)
            ->assertSee('data-form-control="search"', false)
            ->assertSee('data-form-control="number-stepper"', false)
            ->assertSee('Hapus semua')
            ->assertDontSee('<select', false)
            ->assertDontSee('type="number"', false);
    }
}
