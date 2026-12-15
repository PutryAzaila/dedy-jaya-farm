<?php

namespace Tests\Feature\Search;

use App\Enums\Gender;
use App\Models\Animal;
use App\Models\Breed;
use App\Models\WeightRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * GET /api/v1/search with a species scope and explicit filters (the /sapi and /kambing toolbar).
 */
class ScopedSearchApiTest extends TestCase
{
    use RefreshDatabase;

    private Breed $limousin;

    private Breed $simental;

    private Breed $etawa;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->limousin = Breed::factory()->cow()->create(['name' => 'Limousin', 'slug' => 'limousin', 'aliases' => ['limo', 'limosin']]);
        $this->simental = Breed::factory()->cow()->create(['name' => 'Simental', 'slug' => 'simental', 'aliases' => ['simmental']]);
        $this->etawa = Breed::factory()->goat()->create(['name' => 'Peranakan Etawa', 'slug' => 'peranakan-etawa', 'aliases' => ['pe', 'etawa']]);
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
            'price_min' => 25_000_000,
            'price_max' => 27_000_000,
            'birth_date' => now()->subYears(3)->toDateString(),
            'arrived_at' => now()->subMonth()->toDateString(),
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function goat(string $name, array $attributes = []): Animal
    {
        return Animal::factory()->goat()->create(array_merge([
            'name' => $name,
            'breed_id' => $this->etawa->id,
            'gender' => Gender::Male,
            'description' => null,
            'price_min' => 3_000_000,
            'price_max' => 3_500_000,
            'birth_date' => now()->subMonths(18)->toDateString(),
            'arrived_at' => now()->subMonth()->toDateString(),
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $params
     * @return list<string>
     */
    private function names(array $params): array
    {
        return array_column($this->getJson(route('api.v1.search', $params))->assertOk()->json('data'), 'name');
    }

    public function test_species_scope_keeps_results_to_that_species_even_without_words(): void
    {
        $this->cow('Bima');
        $this->goat('Etty');

        $this->assertSame(['Bima'], $this->names(['species' => 'cow']));
        $this->assertSame(['Etty'], $this->names(['species' => 'kambing']));
    }

    public function test_smart_words_still_work_inside_the_species_scope(): void
    {
        $this->cow('Bima', ['breed_id' => $this->limousin->id]);
        $this->cow('Sena', ['breed_id' => $this->simental->id]);
        $this->goat('Etty');

        $response = $this->getJson(route('api.v1.search', ['species' => 'cow', 'q' => 'limosin jantan']))->assertOk();

        $this->assertSame(['Bima'], array_column($response->json('data'), 'name'));
        $this->assertContains('Limousin', array_column($response->json('interpretation'), 'label'));
    }

    public function test_relaxation_never_leaves_the_species_scope(): void
    {
        $this->cow('Bima', ['price_min' => 25_000_000, 'price_max' => 25_000_000]);
        $this->goat('Etty', ['price_min' => 2_000_000, 'price_max' => 2_000_000]);

        $response = $this->getJson(route('api.v1.search', ['species' => 'cow', 'q' => 'di bawah 2jt']))->assertOk();

        $this->assertTrue($response->json('relaxed'));
        $this->assertSame(['Bima'], array_column($response->json('data'), 'name'));
    }

    public function test_species_chip_is_hidden_when_the_page_is_already_that_species(): void
    {
        $this->cow('Bima');

        $chips = $this->getJson(route('api.v1.search', ['species' => 'cow', 'q' => 'sapi limosin']))->json('interpretation');

        $this->assertNotContains('species', array_column($chips, 'key'));
        $this->assertContains('breed', array_column($chips, 'key'));
    }

    public function test_words_for_the_other_species_point_to_that_page(): void
    {
        $this->cow('Bima');
        $this->goat('Etty');

        $response = $this->getJson(route('api.v1.search', ['species' => 'cow', 'q' => 'kambing pe']))->assertOk();

        $response->assertJsonPath('other_species.value', 'goat')
            ->assertJsonPath('other_species.label', 'Kambing')
            ->assertJsonPath('other_species.count', 1)
            ->assertJsonPath('other_species.url', url('/kambing').'?q=kambing%20pe');
        $this->assertSame([], $response->json('data'));
    }

    public function test_naming_only_the_other_species_lists_nothing_here(): void
    {
        $this->cow('Bima');

        $response = $this->getJson(route('api.v1.search', ['species' => 'cow', 'q' => 'kambing']))->assertOk();

        $this->assertSame([], $response->json('data'));
        $response->assertJsonPath('other_species.value', 'goat')->assertJsonPath('relaxed', false);
    }

    public function test_other_species_is_null_without_a_mismatch(): void
    {
        $this->cow('Bima');

        $this->getJson(route('api.v1.search', ['species' => 'cow', 'q' => 'limosin']))
            ->assertOk()
            ->assertJsonPath('other_species', null);
    }

    public function test_explicit_breed_gender_and_status_filters(): void
    {
        $this->cow('Bima', ['breed_id' => $this->limousin->id, 'gender' => Gender::Male]);
        $this->cow('Bunga', ['breed_id' => $this->limousin->id, 'gender' => Gender::Female]);
        $this->cow('Sena', ['breed_id' => $this->simental->id, 'gender' => Gender::Female]);
        Animal::factory()->cow()->booked()->create(['name' => 'Dipesan', 'breed_id' => $this->limousin->id, 'gender' => Gender::Female]);

        $this->assertEqualsCanonicalizing(['Bunga', 'Dipesan'], $this->names(['species' => 'cow', 'breed' => 'limousin', 'gender' => 'betina']));
        $this->assertSame(['Dipesan'], $this->names(['species' => 'cow', 'status' => 'booked']));
        $this->assertEqualsCanonicalizing(['Bima', 'Bunga', 'Sena'], $this->names(['species' => 'cow', 'status' => 'available']));
    }

    public function test_explicit_filters_override_the_same_meaning_in_the_words(): void
    {
        $this->cow('Bima', ['gender' => Gender::Male]);
        $this->cow('Bunga', ['gender' => Gender::Female]);

        $response = $this->getJson(route('api.v1.search', ['species' => 'cow', 'q' => 'jantan', 'gender' => 'betina']))->assertOk();

        $this->assertSame(['Bunga'], array_column($response->json('data'), 'name'));
        $this->assertNotContains('gender', array_column($response->json('interpretation'), 'key'));
        $this->assertFalse($response->json('relaxed'));
    }

    public function test_explicit_filters_are_never_relaxed(): void
    {
        $this->cow('Bima', ['gender' => Gender::Male]);

        $response = $this->getJson(route('api.v1.search', ['species' => 'cow', 'q' => 'limosin', 'gender' => 'betina']))->assertOk();

        $this->assertSame([], $response->json('data'));
    }

    public function test_price_weight_and_age_ranges(): void
    {
        $cheap = $this->cow('Murah', ['price_min' => 15_000_000, 'price_max' => 16_000_000, 'birth_date' => now()->subMonths(20)->toDateString()]);
        $pricey = $this->cow('Mahal', ['price_min' => 40_000_000, 'price_max' => 45_000_000, 'birth_date' => now()->subMonths(40)->toDateString()]);
        WeightRecord::factory()->for($cheap)->create(['weighed_at' => now()->toDateString(), 'weight_kg' => 250]);
        WeightRecord::factory()->for($pricey)->create(['weighed_at' => now()->toDateString(), 'weight_kg' => 520]);

        $this->assertSame(['Murah'], $this->names(['species' => 'cow', 'price_max' => 20_000_000]));
        $this->assertSame(['Mahal'], $this->names(['species' => 'cow', 'price_min' => 30_000_000]));
        $this->assertSame(['Mahal'], $this->names(['species' => 'cow', 'weight_min' => 400]));
        $this->assertSame(['Murah'], $this->names(['species' => 'cow', 'weight_max' => 300]));
        $this->assertSame(['Murah'], $this->names(['species' => 'cow', 'age_max' => 23]));
        $this->assertSame(['Mahal'], $this->names(['species' => 'cow', 'age_min' => 36]));
    }

    public function test_qurban_filter(): void
    {
        $this->cow('Cukup Umur', ['birth_date' => now()->subYears(3)->toDateString()]);
        $this->cow('Muda', ['birth_date' => now()->subYear()->toDateString()]);

        $this->assertSame(['Cukup Umur'], $this->names(['species' => 'cow', 'qurban' => 1]));
    }

    public function test_sort_option_orders_results(): void
    {
        $this->cow('Sedang', ['price_min' => 20_000_000, 'price_max' => 20_000_000]);
        $this->cow('Mahal', ['price_min' => 40_000_000, 'price_max' => 40_000_000]);
        $this->cow('Murah', ['price_min' => 10_000_000, 'price_max' => 10_000_000]);

        $this->assertSame(['Murah', 'Sedang', 'Mahal'], $this->names(['species' => 'cow', 'sort' => 'harga_terendah']));
        $this->assertSame(['Mahal', 'Sedang', 'Murah'], $this->names(['species' => 'cow', 'sort' => 'harga_tertinggi']));
    }

    public function test_next_page_link_keeps_the_filters(): void
    {
        foreach (range(1, 13) as $index) {
            $this->cow('Sapi '.$index, ['gender' => Gender::Female]);
        }

        $next = $this->getJson(route('api.v1.search', ['species' => 'cow', 'gender' => 'betina']))->assertOk()->json('links.next');

        $this->assertStringContainsString('gender=betina', (string) $next);
        $this->assertStringContainsString('species=cow', (string) $next);
        $this->assertStringContainsString('page=2', (string) $next);
    }

    public function test_invalid_filters_are_rejected_with_indonesian_messages(): void
    {
        $this->getJson(route('api.v1.search', ['species' => 'domba', 'gender' => 'x', 'status' => 'sold', 'sort' => 'acak', 'price_min' => -1, 'age_min' => 'tua']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'species' => 'Jenis ternak tidak dikenal.',
                'gender' => 'Jenis kelamin harus jantan atau betina.',
                'status' => 'Status hanya boleh tersedia atau sudah dipesan.',
                'sort' => 'Urutan tidak dikenal.',
                'price_min' => 'Harga minimal tidak boleh kurang dari 0.',
                'age_min' => 'Umur minimal harus berupa angka bulan.',
            ]);
    }

    public function test_reversed_ranges_are_rejected(): void
    {
        $this->getJson(route('api.v1.search', ['price_min' => 30_000_000, 'price_max' => 10_000_000, 'age_min' => 24, 'age_max' => 12]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['price_max', 'age_max']);
    }
}
