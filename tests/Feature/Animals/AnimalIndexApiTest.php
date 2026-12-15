<?php

namespace Tests\Feature\Animals;

use App\Enums\ArchiveReason;
use App\Models\Animal;
use App\Models\AnimalPhoto;
use App\Models\Breed;
use App\Models\User;
use App\Models\WeightRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AnimalIndexApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_401(): void
    {
        $this->getJson('/api/v1/animals')->assertUnauthorized()->assertExactJson(['message' => 'Silakan masuk terlebih dahulu.']);
    }

    public function test_user_without_animals_view_permission_gets_403(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson('/api/v1/animals')
            ->assertForbidden();
    }

    public function test_worker_can_list_animals(): void
    {
        Animal::factory()->cow()->create();

        $this->actingAs(User::factory()->worker()->create())
            ->getJson('/api/v1/animals')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_default_list_shows_only_active_animals_available_before_booked(): void
    {
        $available = Animal::factory()->cow()->create(['arrived_at' => now()->subDays(10)]);
        $booked = Animal::factory()->cow()->booked()->create(['arrived_at' => now()->subDay()]);
        Animal::factory()->cow()->sold()->create();
        Animal::factory()->cow()->archived()->create();
        Animal::factory()->cow()->create()->delete();

        $response = $this->actingAs(User::factory()->owner()->create())
            ->getJson('/api/v1/animals')
            ->assertOk();

        $this->assertSame([$available->id, $booked->id], array_column($response->json('data'), 'id'));
    }

    public function test_status_counts_are_returned_for_the_chips(): void
    {
        Animal::factory()->cow()->count(2)->create();
        Animal::factory()->goat()->booked()->create();
        Animal::factory()->cow()->sold()->create();
        Animal::factory()->cow()->archived()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->getJson('/api/v1/animals')
            ->assertOk()
            ->assertJsonPath('meta.status_counts', [
                'active' => 3,
                'available' => 2,
                'booked' => 1,
                'sold' => 1,
                'archived' => 1,
                'all' => 5,
            ])
            ->assertJsonPath('meta.total', 3);
    }

    public function test_status_counts_follow_the_species_filter(): void
    {
        Animal::factory()->cow()->count(2)->create();
        Animal::factory()->goat()->create();

        $this->actingAs(User::factory()->owner()->create())
            ->getJson('/api/v1/animals?species=goat')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.status_counts.available', 1);
    }

    public function test_list_can_be_sorted_by_longest_not_weighed(): void
    {
        $recent = Animal::factory()->cow()->create();
        $never = Animal::factory()->cow()->create();
        $old = Animal::factory()->cow()->create();
        WeightRecord::factory()->for($recent)->create(['weighed_at' => now()->subDays(2)]);
        WeightRecord::factory()->for($old)->create(['weighed_at' => now()->subDays(60)]);

        $response = $this->actingAs(User::factory()->owner()->create())
            ->getJson('/api/v1/animals?sort=lama_belum_ditimbang')
            ->assertOk();

        $this->assertSame([$never->id, $old->id, $recent->id], array_column($response->json('data'), 'id'));
    }

    public function test_list_can_be_sorted_by_tag_number_and_rejects_unknown_sort(): void
    {
        $b = Animal::factory()->cow()->create(['tag_number' => 'DJF-2']);
        $a = Animal::factory()->cow()->create(['tag_number' => 'DJF-1']);
        $owner = User::factory()->owner()->create();

        $response = $this->actingAs($owner)->getJson('/api/v1/animals?sort=nomor')->assertOk();
        $this->assertSame([$a->id, $b->id], array_column($response->json('data'), 'id'));

        $this->actingAs($owner)->getJson('/api/v1/animals?sort=acak')->assertUnprocessable();
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function statusFilterProvider(): array
    {
        return [
            'available' => ['available', 1],
            'booked' => ['booked', 1],
            'sold' => ['sold', 1],
            'archived' => ['archived', 1],
            'all' => ['all', 4],
            'active' => ['active', 2],
        ];
    }

    #[DataProvider('statusFilterProvider')]
    public function test_status_filter(string $status, int $expected): void
    {
        Animal::factory()->cow()->create();
        Animal::factory()->cow()->booked()->create();
        Animal::factory()->cow()->sold()->create();
        Animal::factory()->cow()->archived(ArchiveReason::Slaughtered)->create();

        $this->actingAs(User::factory()->owner()->create())
            ->getJson('/api/v1/animals?status='.$status)
            ->assertOk()
            ->assertJsonCount($expected, 'data');
    }

    public function test_search_matches_tag_name_and_breed(): void
    {
        $breed = Breed::factory()->cow()->create(['name' => 'Limousin']);
        Animal::factory()->cow()->create(['tag_number' => 'DJF-1001', 'name' => 'Bima', 'breed_id' => $breed->id]);
        Animal::factory()->cow()->create(['tag_number' => 'DJF-2002', 'name' => 'Jumbo', 'breed_id' => Breed::factory()->cow()->create(['name' => 'Bali'])->id]);
        $user = User::factory()->owner()->create();

        $this->actingAs($user)->getJson('/api/v1/animals?q=1001')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Bima');
        $this->actingAs($user)->getJson('/api/v1/animals?q=jumbo')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Jumbo');
        $this->actingAs($user)->getJson('/api/v1/animals?q=limou')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Bima');
        $this->actingAs($user)->getJson('/api/v1/animals?q=tidakada')->assertJsonCount(0, 'data');
    }

    public function test_search_does_not_leak_other_statuses_through_or_precedence(): void
    {
        Animal::factory()->cow()->sold()->create(['name' => 'Bima']);
        Animal::factory()->cow()->create(['name' => 'Bima Kecil']);

        $this->actingAs(User::factory()->owner()->create())
            ->getJson('/api/v1/animals?q=bima')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Bima Kecil');
    }

    public function test_invalid_filters_return_422(): void
    {
        $user = User::factory()->owner()->create();

        $this->actingAs($user)->getJson('/api/v1/animals?status=hilang')->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->actingAs($user)->getJson('/api/v1/animals?species=domba')->assertUnprocessable()->assertJsonValidationErrors('species');
        $this->actingAs($user)->getJson('/api/v1/animals?per_page=500')->assertUnprocessable()->assertJsonValidationErrors('per_page');
        $this->actingAs($user)->getJson('/api/v1/animals?q='.str_repeat('a', 101))->assertUnprocessable()->assertJsonValidationErrors('q');
    }

    public function test_list_is_paginated_with_next_link(): void
    {
        Animal::factory()->cow()->count(3)->create();

        $this->actingAs(User::factory()->owner()->create())
            ->getJson('/api/v1/animals?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonStructure(['links' => ['next']]);
    }

    public function test_list_item_shape(): void
    {
        $animal = Animal::factory()->cow()->withWeights(2)->withTag('Q007')->create(['name' => 'Bima', 'price_min' => 20_000_000, 'price_max' => 25_000_000]);
        AnimalPhoto::factory()->cover()->create(['animal_id' => $animal->id]);

        $this->actingAs(User::factory()->owner()->create())
            ->getJson('/api/v1/animals')
            ->assertOk()
            ->assertJsonStructure(['data' => [[
                'id', 'species' => ['value', 'label'], 'tag_number', 'slug', 'name', 'display_name',
                'breed' => ['id', 'name'], 'gender' => ['value', 'label'], 'birth_date', 'age_label', 'arrived_at',
                'price_min', 'price_max', 'price_range_label', 'status' => ['value', 'label', 'tone'],
                'is_published', 'is_qurban_eligible', 'qurban_override', 'current_weight_kg',
                'cover_photo' => ['url', 'srcset', 'thumb_url'], 'details', 'qr_tag' => ['code'], 'public_url', 'deleted_at',
            ]]])
            ->assertJsonPath('data.0.qr_tag.code', 'Q007')
            ->assertJsonPath('data.0.price_range_label', 'Rp 20.000.000 – 25.000.000')
            ->assertJsonPath('data.0.status.value', 'available');
    }

    public function test_list_does_not_run_a_query_per_animal(): void
    {
        Animal::factory()->cow()->withWeights(2)->withTag()->count(3)->create();
        Animal::factory()->goat()->withWeights(2)->count(3)->create();
        $user = User::factory()->owner()->create();

        $this->actingAs($user)->getJson('/api/v1/animals')->assertOk();

        DB::enableQueryLog();
        $this->actingAs($user)->getJson('/api/v1/animals')->assertOk();
        $queries = count(DB::getQueryLog());

        Animal::factory()->cow()->withWeights(2)->withTag()->count(4)->create();
        DB::flushQueryLog();
        $this->actingAs($user)->getJson('/api/v1/animals')->assertOk();

        $this->assertSame($queries, count(DB::getQueryLog()));
    }
}
