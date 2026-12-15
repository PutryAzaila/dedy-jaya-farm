<?php

namespace Tests\Feature\Search;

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

class SearchPageTest extends TestCase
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

    private function cow(string $name, array $attributes = []): Animal
    {
        return Animal::factory()->cow()->create(array_merge([
            'name' => $name,
            'breed_id' => $this->limousin->id,
            'gender' => Gender::Male,
            'description' => null,
        ], $attributes));
    }

    public function test_results_are_server_rendered_with_chips_for_crawlers_and_sharing(): void
    {
        $bima = $this->cow('Bima');

        $this->get(route('search', ['q' => 'sapi limosin']))
            ->assertOk()
            ->assertSee('data-page="public/search"', false)
            ->assertSee('Hasil pencarian')
            ->assertSee('Bima')
            ->assertSee($bima->public_url, false)
            ->assertSee('Limousin')
            ->assertSee('1 ternak ditemukan')
            ->assertSee('value="sapi limosin"', false)
            ->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_search_page_without_query_shows_examples_and_is_indexable(): void
    {
        $this->cow('Bima');

        $this->get(route('search'))
            ->assertOk()
            ->assertSee('Cari sapi atau kambing')
            ->assertSee('kambing PE jantan')
            ->assertSee(route('search', ['q' => 'kambing PE jantan']), false)
            ->assertSee('Ternak terbaru')
            ->assertSee('Bima')
            ->assertDontSee('noindex', false);
    }

    public function test_relaxed_results_explain_that_they_are_similar(): void
    {
        $this->cow('Bima', ['gender' => Gender::Male]);

        $this->get(route('search', ['q' => 'sapi betina']))
            ->assertOk()
            ->assertSee('Tidak ada yang persis, ini yang mirip:')
            ->assertSee('Tanya stok ke peternak')
            ->assertSee('https://wa.me/6281234567890', false);
    }

    public function test_auto_corrected_typo_is_announced(): void
    {
        $this->cow('Bima');

        $this->get(route('search', ['q' => 'sapi limousn']))
            ->assertOk()
            ->assertSee('Menampilkan hasil untuk')
            ->assertSee('sapi limousin');
    }

    public function test_empty_farm_shows_a_helpful_empty_state_with_whatsapp(): void
    {
        $this->get(route('search', ['q' => 'sapi limousin']))
            ->assertOk()
            ->assertSee('Belum ada ternak yang cocok')
            ->assertSee('Tanya stok ke peternak')
            ->assertSee('https://wa.me/6281234567890', false);
    }

    public function test_sheep_hint_is_shown(): void
    {
        Animal::factory()->goat()->create(['name' => 'Melati']);

        $this->get(route('search', ['q' => 'domba']))
            ->assertOk()
            ->assertSee('Kami tidak menjual domba.');
    }

    public function test_query_is_escaped_in_the_page(): void
    {
        $this->get(route('search', ['q' => '<script>alert(1)</script>']))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_overlong_or_array_query_never_breaks_the_page(): void
    {
        $this->get(route('search', ['q' => str_repeat('sapi ', 100)]))->assertOk();
        $this->get('/cari?q[]=sapi')->assertOk();
        $this->get('/cari?q=sapi&page=abc')->assertOk();
    }

    public function test_more_than_one_page_offers_load_more_link(): void
    {
        foreach (range(1, 13) as $number) {
            $this->cow('Sapi '.$number);
        }

        $this->get(route('search', ['q' => 'limousin']))
            ->assertOk()
            ->assertSee('Muat lagi')
            ->assertSee('13 ternak ditemukan');
    }

    public function test_search_page_is_rate_limited_per_visitor(): void
    {
        $this->get(route('search', ['q' => 'sapi']))
            ->assertOk()
            ->assertHeader('X-RateLimit-Limit', SearchServiceProvider::PAGE_REQUESTS_PER_MINUTE);

        RateLimiter::for(SearchServiceProvider::PAGE_RATE_LIMITER, fn (Request $request): Limit => Limit::perMinute(1)->by($request->ip()));

        $this->get(route('search', ['q' => 'sapi']))->assertTooManyRequests();
    }

    public function test_relaxed_cow_search_does_not_jump_to_goats_when_cows_exist(): void
    {
        $this->cow('Sapi Ada', ['price_min' => 20_000_000, 'price_max' => 22_000_000]);
        Animal::factory()->goat()->create(['name' => 'Kambing Murah', 'price_min' => 2_000_000, 'price_max' => 2_500_000]);

        $this->get(route('search', ['q' => 'sapi di bawah 3jt']))
            ->assertOk()
            ->assertSee('Tidak ada yang persis, ini yang mirip:')
            ->assertSee('Sapi Ada')
            ->assertDontSee('Kambing Murah');
    }
}
