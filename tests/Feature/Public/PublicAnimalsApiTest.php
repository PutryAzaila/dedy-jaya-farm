<?php

namespace Tests\Feature\Public;

use App\Enums\Gender;
use App\Enums\Species;
use App\Models\Animal;
use App\Models\AnimalPhoto;
use App\Models\Breed;
use App\Models\WeightRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicAnimalsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_lists_published_available_and_booked_animals_with_available_first(): void
    {
        $booked = Animal::factory()->cow()->booked()->create(['arrived_at' => now()->subDay()]);
        $available = Animal::factory()->goat()->available()->create(['arrived_at' => now()->subMonth()]);
        Animal::factory()->cow()->sold()->create();
        Animal::factory()->cow()->archived()->create();
        Animal::factory()->cow()->unpublished()->create();
        Animal::factory()->cow()->create()->delete();

        $response = $this->getJson('/api/v1/public/animals');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $available->id)
            ->assertJsonPath('data.1.id', $booked->id)
            ->assertJsonPath('data.1.status.value', 'booked')
            ->assertJsonPath('data.1.status.label', 'Sudah dipesan')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonStructure(['data', 'links' => ['next'], 'meta' => ['current_page', 'per_page', 'total']]);
    }

    public function test_card_has_the_public_card_shape_and_never_exposes_private_data(): void
    {
        $animal = Animal::factory()->cow()->booked()->withWeights(2)->create([
            'name' => 'Bima',
            'tag_number' => 'DJF-1001',
            'gender' => Gender::Male,
            'price_min' => 25_000_000,
            'price_max' => 30_000_000,
        ]);
        AnimalPhoto::factory()->cover()->for($animal)->create();

        $card = $this->getJson('/api/v1/public/animals')->assertOk()->json('data.0');

        $this->assertSame([
            'id', 'species', 'species_label', 'slug', 'url', 'display_name', 'name', 'tag_number', 'breed',
            'gender', 'gender_label', 'age_label', 'current_weight_kg', 'weight_kg', 'price_range_label',
            'price_label', 'price_min', 'price_max', 'status', 'is_qurban_eligible', 'photo',
        ], array_keys($card));
        $this->assertSame(['value' => 'cow', 'label' => 'Sapi'], $card['species']);
        $this->assertSame(['value' => 'jantan', 'label' => 'Jantan'], $card['gender']);
        $this->assertSame('Rp 25.000.000 – 30.000.000', $card['price_range_label']);
        $this->assertSame($animal->public_url, $card['url']);
        $this->assertStringContainsString('/sapi/', $card['url']);
        $this->assertSame(['value' => 'booked', 'label' => 'Sudah dipesan', 'tone' => 'warning'], $card['status']);
        $this->assertSame(['url', 'src', 'srcset', 'alt', 'width', 'height'], array_keys($card['photo']));
        $this->assertStringContainsString('800w', $card['photo']['srcset']);

        $json = $this->getJson('/api/v1/public/animals')->getContent();
        $this->assertStringNotContainsString('buyer', $json);
        $this->assertStringNotContainsString('down_payment', $json);
    }

    public function test_animal_without_photo_or_weight_has_null_photo_and_weight(): void
    {
        Animal::factory()->goat()->create();

        $this->getJson('/api/v1/public/animals')
            ->assertOk()
            ->assertJsonPath('data.0.photo', null)
            ->assertJsonPath('data.0.current_weight_kg', null);
    }

    public function test_filters_by_species_breed_and_gender(): void
    {
        $etawa = Breed::factory()->goat()->create(['name' => 'Etawa Uji', 'slug' => 'etawa-uji']);
        $boer = Breed::factory()->goat()->create(['name' => 'Boer Uji', 'slug' => 'boer-uji']);
        $match = Animal::factory()->goat()->create(['breed_id' => $etawa->id, 'gender' => Gender::Female]);
        Animal::factory()->goat()->create(['breed_id' => $etawa->id, 'gender' => Gender::Male]);
        Animal::factory()->goat()->create(['breed_id' => $boer->id, 'gender' => Gender::Female]);
        Animal::factory()->cow()->create(['gender' => Gender::Female]);

        $this->getJson('/api/v1/public/animals?species=goat&breed=etawa-uji&gender=betina')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_filters_by_price_range_overlap(): void
    {
        $inside = Animal::factory()->cow()->create(['price_min' => 20_000_000, 'price_max' => 24_000_000]);
        $overlapping = Animal::factory()->cow()->create(['price_min' => 29_000_000, 'price_max' => 33_000_000]);
        Animal::factory()->cow()->create(['price_min' => 40_000_000, 'price_max' => 45_000_000]);
        Animal::factory()->cow()->create(['price_min' => 5_000_000, 'price_max' => 9_000_000]);

        $ids = collect($this->getJson('/api/v1/public/animals?price_min=19000000&price_max=30000000')->assertOk()->json('data'))->pluck('id');

        $this->assertEqualsCanonicalizing([$inside->id, $overlapping->id], $ids->all());
    }

    public function test_filters_by_latest_weight(): void
    {
        $heavy = Animal::factory()->cow()->create();
        WeightRecord::factory()->for($heavy)->create(['weighed_at' => now()->subMonth()->toDateString(), 'weight_kg' => 250]);
        WeightRecord::factory()->for($heavy)->create(['weighed_at' => now()->toDateString(), 'weight_kg' => 410]);
        $light = Animal::factory()->cow()->create();
        WeightRecord::factory()->for($light)->create(['weighed_at' => now()->toDateString(), 'weight_kg' => 300]);
        Animal::factory()->cow()->create();

        $this->getJson('/api/v1/public/animals?weight_min=400')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $heavy->id)
            ->assertJsonPath('data.0.current_weight_kg', 410);

        $this->getJson('/api/v1/public/animals?weight_max=350')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $light->id);
    }

    public function test_qurban_filter_uses_age_per_species_and_manual_override(): void
    {
        $oldCow = Animal::factory()->cow()->create(['birth_date' => now()->subMonths(30)->toDateString(), 'qurban_override' => null]);
        Animal::factory()->cow()->create(['birth_date' => now()->subMonths(18)->toDateString(), 'qurban_override' => null]);
        $youngGoat = Animal::factory()->goat()->create(['birth_date' => now()->subMonths(13)->toDateString(), 'qurban_override' => null]);
        $forced = Animal::factory()->goat()->create(['birth_date' => now()->subMonths(6)->toDateString(), 'qurban_override' => true]);
        Animal::factory()->cow()->create(['birth_date' => now()->subMonths(40)->toDateString(), 'qurban_override' => false]);
        Animal::factory()->cow()->create(['birth_date' => null, 'qurban_override' => null]);

        $ids = collect($this->getJson('/api/v1/public/animals?qurban=1')->assertOk()->json('data'))->pluck('id');

        $this->assertEqualsCanonicalizing([$oldCow->id, $youngGoat->id, $forced->id], $ids->all());
    }

    public function test_sorts_by_price_with_unpriced_animals_last(): void
    {
        $cheap = Animal::factory()->goat()->create(['price_min' => 2_000_000, 'price_max' => 2_500_000]);
        $expensive = Animal::factory()->cow()->create(['price_min' => 30_000_000, 'price_max' => 31_000_000]);
        $unpriced = Animal::factory()->cow()->create(['price_min' => null, 'price_max' => null]);

        $this->assertSame(
            [$cheap->id, $expensive->id, $unpriced->id],
            collect($this->getJson('/api/v1/public/animals?sort=harga_terendah')->json('data'))->pluck('id')->all(),
        );
        $this->assertSame(
            [$expensive->id, $cheap->id, $unpriced->id],
            collect($this->getJson('/api/v1/public/animals?sort=harga_tertinggi')->json('data'))->pluck('id')->all(),
        );
    }

    public function test_sorts_by_heaviest_weight(): void
    {
        $light = Animal::factory()->cow()->create();
        WeightRecord::factory()->for($light)->create(['weight_kg' => 280]);
        $heavy = Animal::factory()->cow()->create();
        WeightRecord::factory()->for($heavy)->create(['weight_kg' => 520]);

        $this->assertSame(
            [$heavy->id, $light->id],
            collect($this->getJson('/api/v1/public/animals?sort=bobot_terberat')->json('data'))->pluck('id')->all(),
        );
    }

    public function test_sold_status_lists_only_sold_animals_for_the_gallery(): void
    {
        $sold = Animal::factory()->cow()->sold()->create();
        Animal::factory()->cow()->create();
        Animal::factory()->cow()->sold()->unpublished()->create();

        $this->getJson('/api/v1/public/animals?status=sold')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $sold->id)
            ->assertJsonPath('data.0.status.label', 'Sudah terjual');
    }

    public function test_archived_status_cannot_be_requested(): void
    {
        $this->getJson('/api/v1/public/animals?status=archived')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_paginates_and_keeps_filters_in_the_next_link(): void
    {
        Animal::factory()->goat()->count(3)->create();

        $response = $this->getJson('/api/v1/public/animals?species=goat&per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3);

        $this->assertStringContainsString('species=goat', $response->json('links.next'));
        $this->assertStringContainsString('page=2', $response->json('links.next'));
    }

    public function test_rejects_invalid_filters_with_indonesian_messages(): void
    {
        $response = $this->getJson('/api/v1/public/animals?species=domba&gender=x&sort=acak&per_page=500&price_min=-5&weight_min=abc');

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['species', 'gender', 'sort', 'per_page', 'price_min', 'weight_min']);
        $this->assertSame('Jenis ternak tidak dikenal.', $response->json('errors.species.0'));
        $this->assertSame('Urutan tidak dikenal.', $response->json('errors.sort.0'));
    }

    public function test_rejects_price_max_below_price_min(): void
    {
        $this->getJson('/api/v1/public/animals?price_min=10000000&price_max=5000000')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['price_max']);
    }

    public function test_species_filter_also_accepts_indonesian_url_prefix(): void
    {
        Animal::factory()->cow()->create();
        $goat = Animal::factory()->goat()->create();

        $this->getJson('/api/v1/public/animals?species=kambing')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $goat->id)
            ->assertJsonPath('data.0.species.value', Species::Goat->value);
    }

    public function test_public_api_is_rate_limited(): void
    {
        $this->getJson('/api/v1/public/animals')->assertOk()->assertHeader('X-RateLimit-Limit', 120);
    }

    public function test_card_photo_is_null_while_the_cover_is_still_being_processed(): void
    {
        $animal = Animal::factory()->cow()->create();
        AnimalPhoto::factory()->cover()->unprocessed()->for($animal)->create(['path' => 'animals/private-original.jpg']);

        $this->getJson('/api/v1/public/animals')
            ->assertOk()
            ->assertJsonPath('data.0.id', $animal->id)
            ->assertJsonPath('data.0.photo', null)
            ->assertDontSee('private-original');
    }

    public function test_qurban_filter_accepts_true_and_false_words(): void
    {
        Animal::factory()->cow()->create(['birth_date' => now()->subYears(3)->toDateString(), 'qurban_override' => null]);
        Animal::factory()->cow()->create(['birth_date' => now()->subMonths(6)->toDateString(), 'qurban_override' => null]);

        $this->getJson('/api/v1/public/animals?qurban=true')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/public/animals?qurban=false')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/public/animals?qurban=mungkin')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['qurban' => 'Pilihan qurban tidak valid.']);
    }

    public function test_weight_boundaries_are_inclusive(): void
    {
        $exact = Animal::factory()->cow()->create();
        WeightRecord::factory()->for($exact)->create(['weighed_at' => now()->toDateString(), 'weight_kg' => 300]);
        $heavier = Animal::factory()->cow()->create();
        WeightRecord::factory()->for($heavier)->create(['weighed_at' => now()->toDateString(), 'weight_kg' => 300.5]);

        $this->getJson('/api/v1/public/animals?weight_min=300&weight_max=300')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $exact->id);
    }

    public function test_rejects_out_of_range_numbers_with_indonesian_messages(): void
    {
        $this->getJson('/api/v1/public/animals?price_max=-1&weight_max=-5&per_page=49&page=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'price_max' => 'Harga maksimal tidak boleh kurang dari 0.',
                'weight_max' => 'Berat maksimal tidak boleh kurang dari 0.',
                'per_page' => 'Paling banyak 48 ternak per halaman.',
                'page' => 'Nomor halaman tidak valid.',
            ]);
    }
}
