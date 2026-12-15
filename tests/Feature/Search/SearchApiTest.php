<?php

namespace Tests\Feature\Search;

use App\Enums\AnimalStatus;
use App\Enums\Gender;
use App\Models\Animal;
use App\Models\Breed;
use App\Models\User;
use App\Models\WeightRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SearchApiTest extends TestCase
{
    use RefreshDatabase;

    private Breed $limousin;

    private Breed $simental;

    private Breed $etawa;

    private Breed $boer;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->limousin = Breed::factory()->cow()->create(['name' => 'Limousin', 'slug' => 'limousin', 'aliases' => ['limo', 'limosin']]);
        $this->simental = Breed::factory()->cow()->create(['name' => 'Simental', 'slug' => 'simental', 'aliases' => ['simmental']]);
        $this->etawa = Breed::factory()->goat()->create(['name' => 'Peranakan Etawa', 'slug' => 'peranakan-etawa', 'aliases' => ['pe', 'etawa']]);
        $this->boer = Breed::factory()->goat()->create(['name' => 'Boer', 'slug' => 'boer', 'aliases' => ['bor']]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function cow(array $attributes = []): Animal
    {
        return Animal::factory()->cow()->create(array_merge([
            'name' => 'Sapi Uji',
            'breed_id' => $this->limousin->id,
            'gender' => Gender::Male,
            'description' => null,
            'coat_color' => 'Cokelat',
            'price_min' => 25_000_000,
            'price_max' => 27_000_000,
            'birth_date' => now()->subYears(3)->toDateString(),
            'arrived_at' => now()->subMonth()->toDateString(),
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function goat(array $attributes = []): Animal
    {
        return Animal::factory()->goat()->create(array_merge([
            'name' => 'Kambing Uji',
            'breed_id' => $this->etawa->id,
            'gender' => Gender::Male,
            'description' => null,
            'coat_color' => 'Putih',
            'price_min' => 3_000_000,
            'price_max' => 3_500_000,
            'birth_date' => now()->subMonths(18)->toDateString(),
            'arrived_at' => now()->subMonth()->toDateString(),
        ], $attributes));
    }

    /**
     * @return list<string>
     */
    private function namesFor(string $query): array
    {
        return array_column($this->getJson(route('api.v1.search', ['q' => $query]))->assertOk()->json('data'), 'name');
    }

    public function test_search_returns_public_cards_with_interpretation_and_facets(): void
    {
        $bima = $this->cow(['name' => 'Bima']);
        $this->goat(['name' => 'Melati']);

        $response = $this->getJson(route('api.v1.search', ['q' => 'sapi limosin jantan']));

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $bima->id)
            ->assertJsonPath('data.0.species.value', 'cow')
            ->assertJsonPath('data.0.url', $bima->public_url)
            ->assertJsonPath('data.0.status.value', 'available')
            ->assertJsonPath('query', 'sapi limosin jantan')
            ->assertJsonPath('interpretation.0', ['key' => 'species', 'label' => 'Sapi', 'remove_query' => 'limosin jantan'])
            ->assertJsonPath('interpretation.1.label', 'Limousin')
            ->assertJsonPath('interpretation.2.label', 'Jantan')
            ->assertJsonPath('suggestion', null)
            ->assertJsonPath('relaxed', false)
            ->assertJsonPath('hint', null)
            ->assertJsonPath('facets', [
                ['value' => 'cow', 'label' => 'Sapi', 'count' => 1],
                ['value' => 'goat', 'label' => 'Kambing', 'count' => 0],
            ])
            ->assertJsonPath('meta.total', 1)
            ->assertJsonStructure([
                'data' => [['id', 'species' => ['value', 'label'], 'slug', 'url', 'display_name', 'name', 'tag_number', 'breed', 'gender' => ['value', 'label'], 'age_label', 'current_weight_kg', 'price_range_label', 'price_min', 'price_max', 'status' => ['value', 'label', 'tone'], 'is_qurban_eligible', 'photo']],
                'links' => ['next'],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
                'query', 'interpretation', 'suggestion', 'relaxed', 'relaxed_message', 'hint', 'facets', 'examples',
            ]);
    }

    public function test_cards_never_expose_buyer_or_cost_data(): void
    {
        $this->cow(['name' => 'Bima']);

        $json = $this->getJson(route('api.v1.search', ['q' => 'bima']))->assertOk()->json('data.0');

        foreach (['buyer', 'bookings', 'sale', 'cost', 'qurban_override', 'is_published', 'deleted_at'] as $privateKey) {
            $this->assertArrayNotHasKey($privateKey, $json);
        }
    }

    public function test_only_available_and_booked_published_animals_are_searchable(): void
    {
        $this->cow(['name' => 'Tersedia']);
        $this->cow(['name' => 'Dipesan', 'status' => AnimalStatus::Booked]);
        Animal::factory()->cow()->sold()->create(['name' => 'Laku', 'breed_id' => $this->limousin->id]);
        Animal::factory()->cow()->archived()->create(['name' => 'Arsip', 'breed_id' => $this->limousin->id]);
        Animal::factory()->cow()->unpublished()->create(['name' => 'Draf', 'breed_id' => $this->limousin->id]);
        $this->cow(['name' => 'Terhapus'])->delete();

        $this->assertSame(['Tersedia', 'Dipesan'], $this->namesFor('sapi'));
    }

    public function test_booked_animals_rank_after_available_ones(): void
    {
        $this->cow(['name' => 'Dipesan Baru', 'status' => AnimalStatus::Booked, 'arrived_at' => now()->toDateString()]);
        $this->cow(['name' => 'Tersedia Lama', 'arrived_at' => now()->subYear()->toDateString()]);

        $this->assertSame(['Tersedia Lama', 'Dipesan Baru'], $this->namesFor('limousin'));
    }

    public function test_every_free_text_word_must_match_somewhere(): void
    {
        $this->cow(['name' => 'Bima', 'coat_color' => 'Putih']);
        $this->cow(['name' => 'Bima Kecil', 'coat_color' => 'Hitam']);
        $this->cow(['name' => 'Gatot', 'coat_color' => 'Putih']);

        $this->assertSame(['Bima'], $this->namesFor('bima putih'));
    }

    public function test_free_text_matches_tag_name_description_colour_and_breed(): void
    {
        $this->cow(['name' => 'Tag', 'tag_number' => 'DJF-7777']);
        $this->cow(['name' => 'Deskripsi', 'description' => 'Sapi jinak dan sehat sekali']);
        $this->goat(['name' => 'Ras', 'breed_id' => $this->boer->id]);

        $this->assertSame(['Tag'], $this->namesFor('7777'));
        $this->assertSame(['Deskripsi'], $this->namesFor('jinak'));
        $this->assertSame(['Ras'], $this->namesFor('boe'));
    }

    public function test_like_wildcards_alone_behave_like_an_empty_search(): void
    {
        $this->cow(['name' => 'Bima']);

        $this->getJson(route('api.v1.search', ['q' => '%_%']))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('interpretation', [])
            ->assertJsonPath('relaxed', false);
    }

    public function test_breed_alias_filters_by_breed_and_implies_species(): void
    {
        $this->cow(['name' => 'Limo']);
        $this->cow(['name' => 'Simen', 'breed_id' => $this->simental->id]);
        $this->goat(['name' => 'Kambing PE']);

        $this->assertSame(['Kambing PE'], $this->namesFor('pe'));
        $this->assertSame(['Simen'], $this->namesFor('simmental'));
    }

    public function test_gender_and_species_filters(): void
    {
        $this->goat(['name' => 'Jantan', 'gender' => Gender::Male]);
        $this->goat(['name' => 'Betina', 'gender' => Gender::Female]);
        $this->cow(['name' => 'Sapi Betina', 'gender' => Gender::Female]);

        $this->assertSame(['Betina'], $this->namesFor('kambing btn'));
        $this->assertSame(['Jantan'], $this->namesFor('wedus pejantan'));
    }

    public function test_price_range_matches_overlapping_price_ranges_and_skips_unpriced_animals(): void
    {
        $this->cow(['name' => 'Murah', 'price_min' => 18_000_000, 'price_max' => 22_000_000]);
        $this->cow(['name' => 'Pas', 'price_min' => 24_000_000, 'price_max' => 26_000_000]);
        $this->cow(['name' => 'Mahal', 'price_min' => 40_000_000, 'price_max' => 45_000_000]);
        $this->cow(['name' => 'Tanpa Harga', 'price_min' => null, 'price_max' => null]);

        $this->assertEqualsCanonicalizing(['Murah', 'Pas'], $this->namesFor('sapi 20 sampai 25jt'));
        $this->assertSame(['Murah'], $this->namesFor('sapi di bawah 21jt'));
        $this->assertSame(['Mahal'], $this->namesFor('sapi di atas 30 juta'));
    }

    public function test_sort_words_order_the_results(): void
    {
        $this->cow(['name' => 'Sedang', 'price_min' => 25_000_000, 'price_max' => 25_000_000]);
        $this->cow(['name' => 'Murah', 'price_min' => 18_000_000, 'price_max' => 18_000_000]);
        $this->cow(['name' => 'Mahal', 'price_min' => 40_000_000, 'price_max' => 40_000_000]);

        $this->assertSame(['Murah', 'Sedang', 'Mahal'], $this->namesFor('sapi murah'));
        $this->assertSame(['Mahal', 'Sedang', 'Murah'], $this->namesFor('sapi termahal'));
    }

    public function test_weight_filter_and_sort_use_the_latest_weighing(): void
    {
        $light = $this->cow(['name' => 'Ringan']);
        $heavy = $this->cow(['name' => 'Berat']);
        WeightRecord::factory()->for($light)->create(['weighed_at' => now()->subMonths(2)->toDateString(), 'weight_kg' => 450]);
        WeightRecord::factory()->for($light)->create(['weighed_at' => now()->toDateString(), 'weight_kg' => 280]);
        WeightRecord::factory()->for($heavy)->create(['weighed_at' => now()->toDateString(), 'weight_kg' => 420]);
        $this->cow(['name' => 'Belum Ditimbang']);

        $this->assertSame(['Berat'], $this->namesFor('sapi bobot 400-450 kg'));
        $this->assertSame(['Ringan'], $this->namesFor('sapi 280kg'));
        $this->assertSame(['Berat', 'Ringan', 'Belum Ditimbang'], $this->namesFor('sapi gede'));
    }

    public function test_age_filter_uses_birth_date(): void
    {
        $this->goat(['name' => 'Cempe', 'birth_date' => now()->subMonths(5)->toDateString()]);
        $this->goat(['name' => 'Remaja', 'birth_date' => now()->subMonths(14)->toDateString()]);
        $this->goat(['name' => 'Tua', 'birth_date' => now()->subMonths(40)->toDateString()]);
        $this->goat(['name' => 'Tanpa Tanggal', 'birth_date' => null]);

        $this->assertSame(['Remaja'], $this->namesFor('kambing umur 1 tahun'));
        $this->assertSame(['Cempe'], $this->namesFor('anakan'));
        $this->assertEqualsCanonicalizing(['Remaja', 'Tua'], $this->namesFor('kambing dewasa'));
    }

    public function test_qurban_filter_follows_age_rules_and_manual_override(): void
    {
        $this->cow(['name' => 'Cukup Umur', 'birth_date' => now()->subYears(3)->toDateString()]);
        $this->cow(['name' => 'Terlalu Muda', 'birth_date' => now()->subYear()->toDateString()]);
        $this->cow(['name' => 'Dipaksa Ya', 'birth_date' => now()->subYear()->toDateString(), 'qurban_override' => true]);
        $this->cow(['name' => 'Dipaksa Tidak', 'birth_date' => now()->subYears(3)->toDateString(), 'qurban_override' => false]);
        $this->goat(['name' => 'Kambing Setahun', 'birth_date' => now()->subMonths(13)->toDateString()]);

        $this->assertEqualsCanonicalizing(['Cukup Umur', 'Dipaksa Ya'], $this->namesFor('sapi qurban'));
        $this->assertSame(['Kambing Setahun'], $this->namesFor('kambing kurban'));
    }

    public function test_status_words_narrow_to_available_or_booked(): void
    {
        $this->cow(['name' => 'Siap']);
        $this->cow(['name' => 'Dipesan', 'status' => AnimalStatus::Booked]);

        $this->assertSame(['Siap'], $this->namesFor('sapi ready'));
        $this->assertSame(['Dipesan'], $this->namesFor('sapi dp'));
    }

    public function test_tag_code_finds_the_exact_animal_first(): void
    {
        $this->cow(['name' => 'Target', 'tag_number' => 'DJF-1001']);
        $this->cow(['name' => 'Lain', 'tag_number' => 'DJF-2001']);

        $this->assertSame(['Target'], $this->namesFor('djf1001'));
        $this->assertSame(['Target'], $this->namesFor('nomor DJF-1001'));
    }

    public function test_qr_code_finds_the_animal_wearing_that_tag(): void
    {
        Animal::factory()->cow()->withTag('Q015')->create(['name' => 'Berkalung', 'tag_number' => 'DJF-3000', 'breed_id' => $this->limousin->id]);
        $this->cow(['name' => 'Polos', 'tag_number' => 'DJF-2000']);

        $this->assertSame(['Berkalung'], $this->namesFor('q015'));
        $this->assertSame(['Berkalung'], $this->namesFor('#15'));
    }

    public function test_sheep_words_show_goats_with_a_hint(): void
    {
        $this->goat(['name' => 'Kambing Saja']);

        $this->getJson(route('api.v1.search', ['q' => 'domba']))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Kambing Saja')
            ->assertJsonPath('hint', 'Kami tidak menjual domba. Kami menjual kambing & sapi — ini kambing yang tersedia.');
    }

    public function test_asking_for_sold_animals_points_to_the_sold_gallery(): void
    {
        $this->cow(['name' => 'Tersedia']);
        Animal::factory()->cow()->sold()->create(['name' => 'Laku', 'breed_id' => $this->limousin->id]);

        $this->getJson(route('api.v1.search', ['q' => 'sapi terjual']))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Tersedia')
            ->assertJsonMissingPath('data.1')
            ->assertJsonPath('hint', 'Ternak yang sudah terjual ada di halaman "Sudah terjual". Di bawah ini yang masih bisa dibeli.');
    }

    public function test_typo_with_no_results_is_corrected_automatically(): void
    {
        $this->cow(['name' => 'Bima']);

        $this->getJson(route('api.v1.search', ['q' => 'sapi limousn']))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Bima')
            ->assertJsonPath('suggestion', ['query' => 'sapi limousin', 'applied' => true])
            ->assertJsonPath('relaxed', false);
    }

    public function test_typo_suggestion_is_offered_when_the_misspelling_still_found_something(): void
    {
        $this->cow(['name' => 'Muda', 'breed_id' => $this->simental->id, 'description' => 'Mirip limousn asli']);
        $this->cow(['name' => 'Bima']);

        $this->getJson(route('api.v1.search', ['q' => 'limousn']))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Muda')
            ->assertJsonPath('suggestion', ['query' => 'limousin', 'applied' => false]);
    }

    public function test_animal_names_feed_the_typo_vocabulary(): void
    {
        $this->cow(['name' => 'Gembul']);

        $this->getJson(route('api.v1.search', ['q' => 'gembol']))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Gembul')
            ->assertJsonPath('suggestion.query', 'gembul');
    }

    public function test_no_exact_match_relaxes_filters_and_says_so(): void
    {
        $this->goat(['name' => 'Betina Saja', 'gender' => Gender::Female]);

        $this->getJson(route('api.v1.search', ['q' => 'kambing jantan']))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Betina Saja')
            ->assertJsonPath('relaxed', true)
            ->assertJsonPath('relaxed_message', 'Tidak ada yang persis, ini yang mirip:');
    }

    public function test_relaxation_widens_the_price_before_dropping_the_species(): void
    {
        $this->goat(['name' => 'Sedikit Mahal', 'price_min' => 3_400_000, 'price_max' => 3_500_000]);
        $this->cow(['name' => 'Sapi Murah', 'price_min' => 2_000_000, 'price_max' => 2_000_000]);

        $this->assertSame(['Sedikit Mahal'], $this->namesFor('kambing di bawah 3jt'));
    }

    public function test_relaxation_keeps_the_species_and_shows_the_closest_prices_before_other_species(): void
    {
        $this->cow(['name' => 'Sapi Termurah', 'price_min' => 18_000_000, 'price_max' => 19_000_000]);
        $this->cow(['name' => 'Sapi Mahal', 'price_min' => 40_000_000, 'price_max' => 45_000_000]);
        $this->goat(['name' => 'Kambing Murah', 'price_min' => 3_000_000, 'price_max' => 3_500_000]);

        $this->getJson(route('api.v1.search', ['q' => 'sapi limosin di bawah 5jt']))
            ->assertOk()
            ->assertJsonPath('relaxed', true)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Sapi Termurah')
            ->assertJsonPath('data.1.name', 'Sapi Mahal');
    }

    public function test_buyer_chat_words_do_not_turn_an_exact_match_into_a_relaxed_one(): void
    {
        $this->cow(['name' => 'Bima']);
        $this->goat(['name' => 'Gembul']);

        $this->getJson(route('api.v1.search', ['q' => 'sapi bisa nego']))
            ->assertOk()
            ->assertJsonPath('relaxed', false)
            ->assertJsonPath('suggestion', null)
            ->assertJsonPath('data.0.name', 'Bima')
            ->assertJsonCount(1, 'data');

        $this->getJson(route('api.v1.search', ['q' => 'kambing buat aqiqah 2 ekor']))
            ->assertOk()
            ->assertJsonPath('relaxed', false)
            ->assertJsonPath('data.0.name', 'Gembul');
    }

    public function test_signed_in_staff_get_the_same_public_results_as_guests(): void
    {
        $this->cow(['name' => 'Tersedia']);
        Animal::factory()->cow()->unpublished()->create(['name' => 'Draf', 'breed_id' => $this->limousin->id]);
        Animal::factory()->cow()->sold()->create(['name' => 'Laku', 'breed_id' => $this->limousin->id]);

        foreach ([User::factory()->owner()->create(), User::factory()->worker()->create()] as $user) {
            $this->actingAs($user)
                ->getJson(route('api.v1.search', ['q' => 'sapi']))
                ->assertOk()
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.name', 'Tersedia');
        }
    }

    public function test_page_number_boundaries(): void
    {
        $this->cow(['name' => 'Bima']);

        $this->getJson(route('api.v1.search', ['q' => 'sapi', 'page' => 1000]))
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 1);

        foreach ([1001, 'dua', -1] as $page) {
            $this->getJson(route('api.v1.search', ['q' => 'sapi', 'page' => $page]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['page' => 'Nomor halaman tidak valid.']);
        }
    }

    public function test_relaxation_shows_the_newest_stock_when_nothing_is_similar(): void
    {
        $this->cow(['name' => 'Bima']);

        $this->getJson(route('api.v1.search', ['q' => 'zebra belang tiga']))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Bima')
            ->assertJsonPath('relaxed', true);
    }

    public function test_empty_farm_returns_an_empty_list_without_relaxing_forever(): void
    {
        $this->getJson(route('api.v1.search', ['q' => 'sapi limousin']))
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0);
    }

    public function test_empty_query_lists_the_newest_stock(): void
    {
        $this->cow(['name' => 'Lama', 'arrived_at' => now()->subYear()->toDateString()]);
        $this->goat(['name' => 'Baru', 'arrived_at' => now()->toDateString()]);

        $this->getJson(route('api.v1.search'))
            ->assertOk()
            ->assertJsonPath('query', '')
            ->assertJsonPath('interpretation', [])
            ->assertJsonPath('relaxed', false)
            ->assertJsonPath('data.0.name', 'Baru')
            ->assertJsonPath('data.1.name', 'Lama');
    }

    public function test_results_are_paginated_twelve_per_page_with_a_next_link(): void
    {
        foreach (range(1, 13) as $number) {
            $this->cow(['name' => 'Sapi '.$number]);
        }

        $first = $this->getJson(route('api.v1.search', ['q' => 'sapi']))->assertOk()->assertJsonCount(12, 'data');
        $this->assertStringContainsString('page=2', (string) $first->json('links.next'));
        $this->assertStringContainsString('q=sapi', (string) $first->json('links.next'));

        $this->getJson(route('api.v1.search', ['q' => 'sapi', 'page' => 2]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('links.next', null);
    }

    public function test_facets_count_both_species_regardless_of_the_species_word(): void
    {
        $this->cow(['name' => 'Sapi Putih', 'coat_color' => 'Putih']);
        $this->goat(['name' => 'Kambing Putih', 'coat_color' => 'Putih']);
        $this->goat(['name' => 'Kambing Putih Dua', 'coat_color' => 'Putih']);

        $this->getJson(route('api.v1.search', ['q' => 'kambing putih']))
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('facets.0', ['value' => 'cow', 'label' => 'Sapi', 'count' => 1])
            ->assertJsonPath('facets.1', ['value' => 'goat', 'label' => 'Kambing', 'count' => 2]);
    }

    public function test_hostile_input_is_harmless(): void
    {
        $this->cow(['name' => 'Bima']);

        foreach (["' OR 1=1 --", '<script>alert(1)</script>', '%%%', str_repeat('a', 200), '🐄🐄🐄'] as $query) {
            $this->getJson(route('api.v1.search', ['q' => $query]))->assertOk();
        }
    }

    public function test_query_validation_messages_are_indonesian(): void
    {
        $this->getJson(route('api.v1.search', ['q' => str_repeat('a', 201)]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['q' => 'Kata pencarian terlalu panjang. Maksimal 200 huruf.']);

        $this->getJson(route('api.v1.search', ['q' => ['sapi']]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['q' => 'Kata pencarian harus berupa teks.']);

        $this->getJson(route('api.v1.search', ['q' => 'sapi', 'page' => 0]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['page' => 'Nomor halaman tidak valid.']);
    }

    public function test_search_is_public_and_rate_limited(): void
    {
        $this->getJson(route('api.v1.search', ['q' => 'sapi']))
            ->assertOk()
            ->assertHeader('X-RateLimit-Limit', 60);
    }

    public function test_vocabulary_cache_is_refreshed_when_an_animal_is_added(): void
    {
        $this->cow(['name' => 'Bima']);
        $this->getJson(route('api.v1.search', ['q' => 'bima']))->assertOk();

        $this->cow(['name' => 'Gembul']);

        $this->getJson(route('api.v1.search', ['q' => 'gembol']))
            ->assertOk()
            ->assertJsonPath('suggestion', ['query' => 'gembul', 'applied' => true])
            ->assertJsonPath('data.0.name', 'Gembul');
    }

    public function test_vocabulary_cache_is_refreshed_when_a_breed_is_added(): void
    {
        $this->getJson(route('api.v1.search', ['q' => 'kambing']))->assertOk();

        $saanen = Breed::factory()->goat()->create(['name' => 'Saanen', 'slug' => 'saanen', 'aliases' => ['sanen']]);
        $this->goat(['name' => 'Putih Susu', 'breed_id' => $saanen->id]);

        $this->getJson(route('api.v1.search', ['q' => 'saanen']))
            ->assertOk()
            ->assertJsonPath('interpretation.0.key', 'breed')
            ->assertJsonPath('data.0.name', 'Putih Susu');
    }
}
