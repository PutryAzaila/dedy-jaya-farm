<?php

namespace Tests\Feature\Search;

use App\Enums\Gender;
use App\Models\Animal;
use App\Models\Breed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SearchSuggestApiTest extends TestCase
{
    use RefreshDatabase;

    private Breed $limousin;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->limousin = Breed::factory()->cow()->create(['name' => 'Limousin', 'slug' => 'limousin', 'aliases' => ['limo', 'limosin']]);
        Breed::factory()->goat()->create(['name' => 'Peranakan Etawa', 'slug' => 'peranakan-etawa', 'aliases' => ['pe', 'etawa']]);
    }

    private function cow(string $name): Animal
    {
        return Animal::factory()->cow()->create([
            'name' => $name,
            'breed_id' => $this->limousin->id,
            'gender' => Gender::Male,
            'description' => null,
        ]);
    }

    public function test_partial_word_suggests_breed_completions_and_matching_animals(): void
    {
        $bima = $this->cow('Bima');

        $this->getJson(route('api.v1.search.suggest', ['q' => 'sapi lim']))
            ->assertOk()
            ->assertJsonPath('data.query', 'sapi lim')
            ->assertJsonPath('data.completions.0', [
                'label' => 'Sapi Limousin',
                'query' => 'sapi limousin',
                'url' => route('search', ['q' => 'sapi limousin']),
            ])
            ->assertJsonPath('data.animals.0.id', $bima->id)
            ->assertJsonPath('data.animals.0.url', $bima->public_url)
            ->assertJsonStructure(['data' => ['query', 'completions', 'animals', 'interpretation', 'suggestion', 'search_url']]);
    }

    public function test_alias_prefix_completes_to_the_breed_name(): void
    {
        $this->getJson(route('api.v1.search.suggest', ['q' => 'etaw']))
            ->assertOk()
            ->assertJsonPath('data.completions.0.label', 'Kambing Peranakan Etawa')
            ->assertJsonPath('data.completions.0.query', 'kambing peranakan etawa');
    }

    public function test_at_most_five_animals_are_suggested(): void
    {
        foreach (range(1, 7) as $number) {
            $this->cow('Sapi '.$number);
        }

        $this->getJson(route('api.v1.search.suggest', ['q' => 'limousin']))
            ->assertOk()
            ->assertJsonCount(5, 'data.animals');
    }

    public function test_typo_suggestion_is_included(): void
    {
        $this->getJson(route('api.v1.search.suggest', ['q' => 'kambimg']))
            ->assertOk()
            ->assertJsonPath('data.suggestion', 'kambing');
    }

    public function test_empty_or_too_short_query_suggests_nothing(): void
    {
        $this->cow('Bima');

        foreach (['', ' ', 'a'] as $query) {
            $this->getJson(route('api.v1.search.suggest', ['q' => $query]))
                ->assertOk()
                ->assertJsonPath('data.completions', [])
                ->assertJsonPath('data.animals', []);
        }
    }

    public function test_suggestions_never_include_hidden_animals(): void
    {
        Animal::factory()->cow()->sold()->create(['name' => 'Bima Laku', 'breed_id' => $this->limousin->id]);
        Animal::factory()->cow()->unpublished()->create(['name' => 'Bima Draf', 'breed_id' => $this->limousin->id]);

        $this->getJson(route('api.v1.search.suggest', ['q' => 'bima']))
            ->assertOk()
            ->assertJsonPath('data.animals', []);
    }

    public function test_suggest_validates_the_query(): void
    {
        $this->getJson(route('api.v1.search.suggest', ['q' => str_repeat('x', 201)]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['q' => 'Kata pencarian terlalu panjang. Maksimal 200 huruf.']);
    }
}
