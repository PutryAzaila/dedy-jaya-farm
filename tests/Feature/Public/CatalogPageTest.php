<?php

namespace Tests\Feature\Public;

use App\Enums\Gender;
use App\Models\Animal;
use App\Models\Breed;
use App\Providers\SearchServiceProvider;
use App\Services\SettingsService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * /sapi and /kambing: species catalog with the smart search toolbar (search, Saring, Siap qurban,
 * Urutkan). The first page is server-rendered from the same engine the API uses.
 */
class CatalogPageTest extends TestCase
{
    use RefreshDatabase;

    private Breed $limousin;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->limousin = Breed::factory()->cow()->create(['name' => 'Limousin', 'slug' => 'limousin', 'aliases' => ['limo', 'limosin']]);
        app(SettingsService::class)->set(['whatsapp' => '081234567890']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function cow(string $name, array $attributes = []): Animal
    {
        return Animal::factory()->cow()->create(array_merge([
            'name' => $name,
            'breed_id' => $this->limousin->id,
            'gender' => Gender::Male,
            'description' => null,
        ], $attributes));
    }

    public function test_species_catalog_server_renders_only_that_species_with_item_list(): void
    {
        $this->cow('Sapiku');
        Animal::factory()->goat()->create(['name' => 'Kambingku']);
        Animal::factory()->cow()->sold()->create(['name' => 'Laku']);

        $this->get('/sapi')
            ->assertOk()
            ->assertViewIs('pages.public.catalog')
            ->assertSee('data-page="public/catalog"', false)
            ->assertSee('Sapiku')
            ->assertDontSee('Kambingku')
            ->assertDontSee('Laku')
            ->assertSee('"@type":"CollectionPage"', false)
            ->assertSee('"@type":"ItemList"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('<link rel="canonical" href="'.url('/sapi').'">', false)
            ->assertSee('<meta name="robots" content="index, follow">', false);

        $this->get('/kambing')->assertOk()->assertSee('Kambingku')->assertDontSee('Sapiku');
    }

    public function test_toolbar_has_search_filter_button_qurban_chip_and_sort(): void
    {
        $this->cow('Sapiku');

        $this->get('/sapi')
            ->assertOk()
            ->assertSeeInOrder(['<h1', 'Sapi dijual', 'Nama, Nomor Tag, atau Ras', 'Saring', 'Siap qurban', 'Urutkan'], false)
            ->assertSee('data-form-control="search"', false)
            ->assertSee('data-form-control="select"', false)
            ->assertSee('data-form-control="combobox"', false)
            ->assertSee('data-form-control="number-stepper"', false)
            ->assertDontSee('<select', false)
            ->assertDontSee('type="number"', false);
    }

    public function test_filter_panel_offers_breed_gender_weight_price_age_and_status(): void
    {
        $this->get('/kambing')
            ->assertOk()
            ->assertSee('Saring kambing')
            ->assertSee('Ras')
            ->assertSee('Jenis kelamin')
            ->assertSee('Berat badan')
            ->assertSee('Kisaran harga')
            ->assertSee('Umur')
            ->assertSee('Status');
    }

    public function test_booked_animals_show_after_available_with_badge(): void
    {
        Animal::factory()->cow()->booked()->create(['name' => 'ZetaDipesan', 'arrived_at' => now()->toDateString()]);
        $this->cow('AlfaSiap', ['arrived_at' => now()->subYear()->toDateString()]);

        $this->get('/sapi')->assertOk()->assertSeeInOrder(['AlfaSiap', 'Sudah dipesan', 'ZetaDipesan']);
    }

    public function test_smart_query_is_server_rendered_with_chips_and_is_noindex(): void
    {
        $bima = $this->cow('Bima');
        $this->cow('Bunga', ['gender' => Gender::Female]);

        $this->get('/sapi?q=limosin+jantan')
            ->assertOk()
            ->assertSee('Bima')
            ->assertSee($bima->public_url, false)
            ->assertDontSee('Bunga')
            ->assertSee('Yang kami pahami')
            ->assertSee('Limousin')
            ->assertSee('value="limosin jantan"', false)
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('<link rel="canonical" href="'.url('/sapi').'">', false);
    }

    public function test_query_filters_and_sort_apply_server_side(): void
    {
        $other = Breed::factory()->cow()->create(['name' => 'Madura Uji', 'slug' => 'madura-uji']);
        $this->cow('Cocok', ['gender' => Gender::Female]);
        $this->cow('SalahKelamin', ['gender' => Gender::Male]);
        $this->cow('SalahRas', ['gender' => Gender::Female, 'breed_id' => $other->id]);

        $this->get('/sapi?breed=limousin&gender=betina')
            ->assertOk()
            ->assertSee('Cocok')
            ->assertDontSee('SalahKelamin')
            ->assertDontSee('SalahRas')
            ->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_invalid_filters_are_ignored_instead_of_failing(): void
    {
        $this->cow('Tetap');

        $this->get('/sapi?sort=acak&weight_min=abc&gender=x&age_min=tua&status=sold&q[]=x&page=abc')
            ->assertOk()
            ->assertSee('Tetap');
        $this->get('/sapi?q='.rawurlencode(str_repeat('sapi ', 100)))->assertOk();
    }

    public function test_relaxed_results_explain_that_they_are_similar_and_offer_whatsapp(): void
    {
        $this->cow('Bima', ['gender' => Gender::Male]);

        $this->get('/sapi?q=betina')
            ->assertOk()
            ->assertSee('Tidak ada yang persis, ini yang mirip:')
            ->assertSee('Bima')
            ->assertSee('Tanya stok ke peternak')
            ->assertSee('https://wa.me/6281234567890', false);
    }

    public function test_auto_corrected_typo_is_announced(): void
    {
        $this->cow('Bima');

        $this->get('/sapi?q=limousn')
            ->assertOk()
            ->assertSee('Menampilkan hasil untuk')
            ->assertSee('limousin');
    }

    public function test_query_for_the_other_species_links_there(): void
    {
        $this->cow('Bima');
        Animal::factory()->goat()->create(['name' => 'Etty']);

        $this->get('/sapi?q=kambing')
            ->assertOk()
            ->assertSeeText('Lihat di halaman Kambing')
            ->assertSee('href="'.url('/kambing').'?q=kambing"', false)
            ->assertDontSee('Bima');
    }

    public function test_sheep_hint_is_shown_on_the_goat_page(): void
    {
        Animal::factory()->goat()->create(['name' => 'Melati']);

        $this->get('/kambing?q=domba')
            ->assertOk()
            ->assertSee('Kami tidak menjual domba.')
            ->assertSee('Melati');
    }

    public function test_query_is_escaped_in_the_page(): void
    {
        $this->get('/sapi?q='.urlencode('<script>alert(1)</script>'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_empty_species_shows_a_helpful_message(): void
    {
        $this->get('/kambing')->assertOk()->assertSee('Belum ada kambing yang tersedia');
    }

    public function test_query_without_matches_on_an_empty_farm_offers_whatsapp(): void
    {
        $this->get('/sapi?q=limousin')
            ->assertOk()
            ->assertSee('Belum ada sapi yang cocok')
            ->assertSee('Tanya stok ke peternak');
    }

    public function test_has_crawlable_next_page_link_when_more_results(): void
    {
        Animal::factory()->goat()->count(13)->create();

        $this->get('/kambing')
            ->assertOk()
            ->assertSee('<link rel="next" href="'.url('/kambing?page=2').'">', false)
            ->assertSee('href="'.url('/kambing?page=2').'"', false)
            ->assertSee('Muat lagi');
    }

    public function test_load_more_link_keeps_query_and_filters(): void
    {
        foreach (range(1, 13) as $number) {
            $this->cow('Sapi '.$number);
        }

        $this->get('/sapi?q=limousin&gender=jantan')
            ->assertOk()
            ->assertSee(e(url('/sapi').'?q=limousin&gender=jantan&page=2'), false);
    }

    public function test_page_beyond_the_last_is_noindexed(): void
    {
        $this->cow('Satu');

        $this->get('/sapi?page=50')->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_unknown_species_path_is_404(): void
    {
        $this->get('/domba')->assertNotFound();
    }

    public function test_catalog_page_is_rate_limited_per_visitor(): void
    {
        $this->get('/sapi')
            ->assertOk()
            ->assertHeader('X-RateLimit-Limit', SearchServiceProvider::PAGE_REQUESTS_PER_MINUTE);

        RateLimiter::for(SearchServiceProvider::PAGE_RATE_LIMITER, fn (Request $request): Limit => Limit::perMinute(1)->by($request->ip()));

        $this->get('/sapi')->assertTooManyRequests();
    }
}
