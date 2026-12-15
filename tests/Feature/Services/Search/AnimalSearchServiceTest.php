<?php

namespace Tests\Feature\Services\Search;

use App\Data\Search\SearchFilters;
use App\Enums\Species;
use App\Models\Animal;
use App\Models\Breed;
use App\Services\Search\AnimalSearchService;
use App\Services\Search\SearchVocabulary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AnimalSearchServiceTest extends TestCase
{
    use RefreshDatabase;

    private Breed $limousin;

    private Breed $etawa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->limousin = Breed::factory()->cow()->create(['name' => 'Limousin', 'slug' => 'limousin', 'aliases' => ['limo']]);
        $this->etawa = Breed::factory()->goat()->create(['name' => 'Peranakan Etawa', 'slug' => 'peranakan-etawa', 'aliases' => ['pe', 'etawa']]);
    }

    private function service(): AnimalSearchService
    {
        return app(AnimalSearchService::class);
    }

    public function test_species_is_detected_from_species_words_and_single_species_breeds(): void
    {
        $this->assertSame(Species::Cow, $this->service()->detectSpecies('sapi jantan'));
        $this->assertSame(Species::Goat, $this->service()->detectSpecies('pe murah'));
        $this->assertSame(Species::Goat, $this->service()->detectSpecies('domba'));
        $this->assertNull($this->service()->detectSpecies('jantan 20 juta'));
    }

    public function test_species_counts_tell_where_an_ambiguous_query_matches(): void
    {
        Animal::factory()->cow()->count(2)->create(['gender' => 'jantan', 'is_published' => true]);
        Animal::factory()->goat()->create(['gender' => 'jantan', 'is_published' => true]);
        Animal::factory()->goat()->create(['gender' => 'betina', 'is_published' => true]);

        $this->assertSame(['cow' => 2, 'goat' => 1], $this->service()->speciesCounts('jantan'));
    }

    public function test_a_query_for_the_other_species_lists_nothing_and_points_there(): void
    {
        Animal::factory()->goat()->create(['breed_id' => $this->etawa->id, 'is_published' => true]);

        $result = $this->service()->search('kambing etawa', filters: new SearchFilters(species: Species::Cow));

        $this->assertSame(0, $result->animals->total());
        $this->assertSame(Species::Goat, $result->otherSpecies);
        $this->assertNull($result->suggestion);
    }

    public function test_a_typo_without_results_is_corrected_and_marked_applied(): void
    {
        Animal::factory()->cow()->create(['breed_id' => $this->limousin->id, 'is_published' => true]);

        $result = $this->service()->search('limousn');

        $this->assertSame(1, $result->animals->total());
        $this->assertSame(['query' => 'limousin', 'applied' => true], $result->suggestion);
        $this->assertFalse($result->relaxed);
    }

    public function test_impossible_criteria_are_relaxed_to_similar_animals(): void
    {
        Animal::factory()->cow()->create(['breed_id' => $this->limousin->id, 'gender' => 'jantan', 'is_published' => true, 'price_min' => 30_000_000, 'price_max' => 30_000_000]);

        $result = $this->service()->search('limo betina 5 juta');

        $this->assertTrue($result->relaxed);
        $this->assertSame(1, $result->animals->total());
    }

    public function test_results_are_paginated_by_twelve_and_keep_the_query_in_links(): void
    {
        Animal::factory()->cow()->count(13)->create(['breed_id' => $this->limousin->id, 'is_published' => true]);

        $result = $this->service()->search('limo');

        $this->assertSame(AnimalSearchService::PER_PAGE, $result->animals->perPage());
        $this->assertStringContainsString('q=limo', (string) $result->animals->nextPageUrl());
    }

    public function test_suggest_needs_at_least_two_characters(): void
    {
        $this->assertSame([], $this->service()->suggest('l')->completions);
        $this->assertNotSame([], $this->service()->suggest('lim')->completions);
    }

    public function test_vocabulary_cache_is_flushed_when_a_breed_changes(): void
    {
        app(SearchVocabulary::class)->dictionary();
        $this->assertTrue(Cache::has(SearchVocabulary::CACHE_KEY));

        $this->limousin->update(['aliases' => ['limo', 'limusin']]);

        $this->assertFalse(Cache::has(SearchVocabulary::CACHE_KEY));
        $this->assertSame(Species::Cow, $this->service()->detectSpecies('limusin'));
    }

    public function test_search_api_ignores_a_per_page_parameter_and_suggest_is_rate_limited(): void
    {
        Animal::factory()->cow()->count(13)->create(['breed_id' => $this->limousin->id, 'is_published' => true]);

        $this->getJson('/api/v1/search?q=limo&per_page=100')->assertOk()->assertJsonCount(AnimalSearchService::PER_PAGE, 'data');

        for ($request = 1; $request < 60; $request++) {
            $this->getJson('/api/v1/search/suggest?q=li')->assertOk();
        }

        $this->getJson('/api/v1/search/suggest?q=li')->assertTooManyRequests();
    }
}
