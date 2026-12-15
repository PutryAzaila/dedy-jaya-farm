<?php

namespace Tests\Feature\Animals;

use App\Models\Animal;
use App\Models\Breed;
use App\Models\User;
use App\Models\WeightRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Sortable column headers of the dashboard animal table: `sort_by` + `sort_dir` (whitelisted).
 */
class AnimalIndexSortApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return list<int>
     */
    private function idsFor(string $query): array
    {
        $response = $this->actingAs(User::factory()->owner()->create())
            ->getJson("/api/v1/animals?{$query}")
            ->assertOk();

        return array_column($response->json('data'), 'id');
    }

    public function test_sorts_by_tag_number_in_both_directions(): void
    {
        $b = Animal::factory()->cow()->create(['tag_number' => 'DJF-2']);
        $a = Animal::factory()->cow()->create(['tag_number' => 'DJF-1']);
        $c = Animal::factory()->cow()->create(['tag_number' => 'DJF-3']);

        $this->assertSame([$a->id, $b->id, $c->id], $this->idsFor('sort_by=tag_number&sort_dir=asc'));
        $this->assertSame([$c->id, $b->id, $a->id], $this->idsFor('sort_by=tag_number&sort_dir=desc'));
    }

    public function test_sorts_by_name_and_breed(): void
    {
        $limousin = Breed::factory()->cow()->create(['name' => 'Limousin']);
        $angus = Breed::factory()->cow()->create(['name' => 'Angus']);
        $x = Animal::factory()->cow()->create(['name' => 'Zeus', 'breed_id' => $angus->id]);
        $y = Animal::factory()->cow()->create(['name' => 'Aris', 'breed_id' => $limousin->id]);

        $this->assertSame([$y->id, $x->id], $this->idsFor('sort_by=name&sort_dir=asc'));
        $this->assertSame([$x->id, $y->id], $this->idsFor('sort_by=breed&sort_dir=asc'));
        $this->assertSame([$y->id, $x->id], $this->idsFor('sort_by=breed&sort_dir=desc'));
    }

    public function test_sorts_by_latest_weight_with_unweighed_animals_last_either_way(): void
    {
        $light = Animal::factory()->cow()->create();
        $heavy = Animal::factory()->cow()->create();
        $never = Animal::factory()->cow()->create();
        WeightRecord::factory()->for($light)->create(['weighed_at' => now()->subDays(30), 'weight_kg' => 900]);
        WeightRecord::factory()->for($light)->create(['weighed_at' => now()->subDay(), 'weight_kg' => 200]);
        WeightRecord::factory()->for($heavy)->create(['weighed_at' => now()->subDay(), 'weight_kg' => 400]);

        $this->assertSame([$light->id, $heavy->id, $never->id], $this->idsFor('sort_by=weight&sort_dir=asc'));
        $this->assertSame([$heavy->id, $light->id, $never->id], $this->idsFor('sort_by=weight&sort_dir=desc'));
    }

    public function test_sorts_by_age_where_ascending_means_youngest_first(): void
    {
        $old = Animal::factory()->cow()->create(['birth_date' => now()->subYears(4)]);
        $young = Animal::factory()->cow()->create(['birth_date' => now()->subMonths(6)]);
        $unknown = Animal::factory()->cow()->create(['birth_date' => null]);

        $this->assertSame([$young->id, $old->id, $unknown->id], $this->idsFor('sort_by=age&sort_dir=asc'));
        $this->assertSame([$old->id, $young->id, $unknown->id], $this->idsFor('sort_by=age&sort_dir=desc'));
    }

    public function test_sorts_by_price_arrival_date_and_status(): void
    {
        $cheap = Animal::factory()->cow()->create(['price_min' => 10_000_000, 'price_max' => 12_000_000, 'arrived_at' => '2026-03-01']);
        $dear = Animal::factory()->cow()->create(['price_min' => 30_000_000, 'price_max' => 32_000_000, 'arrived_at' => '2026-01-01']);
        $none = Animal::factory()->cow()->create(['price_min' => null, 'price_max' => null, 'arrived_at' => '2026-02-01']);

        $this->assertSame([$cheap->id, $dear->id, $none->id], $this->idsFor('sort_by=price&sort_dir=asc'));
        $this->assertSame([$dear->id, $cheap->id, $none->id], $this->idsFor('sort_by=price&sort_dir=desc'));
        $this->assertSame([$dear->id, $none->id, $cheap->id], $this->idsFor('sort_by=arrived_at&sort_dir=asc'));
        $this->assertSame([$cheap->id, $none->id, $dear->id], $this->idsFor('sort_by=arrived_at&sort_dir=desc'));

        $booked = Animal::factory()->cow()->booked()->create();
        $ids = $this->idsFor('sort_by=status&sort_dir=desc');
        $this->assertSame($booked->id, $ids[0]);
    }

    public function test_direction_defaults_to_ascending(): void
    {
        $b = Animal::factory()->cow()->create(['tag_number' => 'DJF-2']);
        $a = Animal::factory()->cow()->create(['tag_number' => 'DJF-1']);

        $this->assertSame([$a->id, $b->id], $this->idsFor('sort_by=tag_number'));
    }

    public function test_column_sort_keeps_the_page_stable_and_paginates(): void
    {
        Animal::factory()->cow()->count(5)->sequence(fn ($s) => ['tag_number' => 'T-'.$s->index])->create();

        $first = $this->idsFor('sort_by=tag_number&sort_dir=desc&per_page=2&page=1');
        $second = $this->idsFor('sort_by=tag_number&sort_dir=desc&per_page=2&page=2');

        $this->assertCount(2, $first);
        $this->assertSame([], array_intersect($first, $second));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidSortParameters(): array
    {
        return [
            'unknown column' => ['sort_by=password&sort_dir=asc'],
            'raw sql' => ['sort_by=tag_number;drop table animals'],
            'bad direction' => ['sort_by=tag_number&sort_dir=sideways'],
            'array' => ['sort_by[]=tag_number'],
        ];
    }

    #[DataProvider('invalidSortParameters')]
    public function test_rejects_sort_parameters_outside_the_whitelist(string $query): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->getJson("/api/v1/animals?{$query}")
            ->assertUnprocessable();
    }
}
