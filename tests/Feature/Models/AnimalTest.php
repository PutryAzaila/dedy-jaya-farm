<?php

namespace Tests\Feature\Models;

use App\Enums\AnimalStatus;
use App\Enums\Species;
use App\Models\Animal;
use App\Models\Cow;
use App\Models\Goat;
use App\Models\WeightRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnimalTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_weight_comes_from_the_most_recent_weighing_date(): void
    {
        $animal = Animal::factory()->cow()->create();
        WeightRecord::factory()->for($animal)->create(['weighed_at' => '2026-03-01', 'weight_kg' => 410]);
        WeightRecord::factory()->for($animal)->create(['weighed_at' => '2026-05-01', 'weight_kg' => 455.5]);
        WeightRecord::factory()->for($animal)->create(['weighed_at' => '2026-04-01', 'weight_kg' => 430]);

        $this->assertSame(455.5, $animal->fresh()->current_weight_kg);
    }

    public function test_current_weight_is_null_without_weighing_records(): void
    {
        $animal = Animal::factory()->goat()->create();

        $this->assertNull($animal->current_weight_kg);
    }

    public function test_current_weight_uses_eager_loaded_latest_record(): void
    {
        Animal::factory()->goat()->withWeights(3)->create();

        $animal = Animal::query()->with('latestWeightRecord')->sole();

        $this->assertSame((float) $animal->latestWeightRecord->weight_kg, $animal->current_weight_kg);
    }

    public function test_age_is_counted_in_whole_months_and_labelled_in_years_and_months(): void
    {
        $this->travelTo('2026-06-15');

        $animal = Animal::factory()->make(['birth_date' => '2024-03-10']);
        $this->assertSame(27, $animal->age_in_months);
        $this->assertSame('2 tahun 3 bulan', $animal->age_label);

        $animal = Animal::factory()->make(['birth_date' => '2025-06-15']);
        $this->assertSame('1 tahun', $animal->age_label);

        $animal = Animal::factory()->make(['birth_date' => '2026-01-20']);
        $this->assertSame('4 bulan', $animal->age_label);

        $animal = Animal::factory()->make(['birth_date' => '2026-06-01']);
        $this->assertSame(0, $animal->age_in_months);
        $this->assertSame('Kurang dari 1 bulan', $animal->age_label);
    }

    public function test_age_is_unknown_without_birth_date(): void
    {
        $animal = Animal::factory()->make(['birth_date' => null]);

        $this->assertNull($animal->age_in_months);
        $this->assertNull($animal->age_label);
    }

    public function test_goat_is_qurban_eligible_from_one_year_old(): void
    {
        $this->travelTo('2026-06-15');

        $this->assertTrue(Animal::factory()->goat()->make(['birth_date' => '2025-06-15'])->is_qurban_eligible);
        $this->assertFalse(Animal::factory()->goat()->make(['birth_date' => '2025-06-16'])->is_qurban_eligible);
    }

    public function test_cow_is_qurban_eligible_from_two_years_old(): void
    {
        $this->travelTo('2026-06-15');

        $this->assertTrue(Animal::factory()->cow()->make(['birth_date' => '2024-06-15'])->is_qurban_eligible);
        $this->assertFalse(Animal::factory()->cow()->make(['birth_date' => '2025-01-01'])->is_qurban_eligible);
    }

    public function test_qurban_override_wins_over_the_age_rule(): void
    {
        $this->travelTo('2026-06-15');

        $young = Animal::factory()->cow()->make(['birth_date' => '2026-01-01', 'qurban_override' => true]);
        $old = Animal::factory()->cow()->make(['birth_date' => '2020-01-01', 'qurban_override' => false]);
        $unknownAge = Animal::factory()->goat()->make(['birth_date' => null, 'qurban_override' => null]);

        $this->assertTrue($young->is_qurban_eligible);
        $this->assertFalse($old->is_qurban_eligible);
        $this->assertFalse($unknownAge->is_qurban_eligible);
    }

    public function test_price_label_shows_range_single_price_or_contact_prompt(): void
    {
        $this->assertSame('Rp 25.000.000 – 30.000.000', Animal::factory()->make(['price_min' => 25_000_000, 'price_max' => 30_000_000])->price_range_label);
        $this->assertSame('Rp 4.500.000', Animal::factory()->make(['price_min' => 4_500_000, 'price_max' => 4_500_000])->price_range_label);
        $this->assertSame('Rp 4.500.000', Animal::factory()->make(['price_min' => 4_500_000, 'price_max' => null])->price_range_label);
        $this->assertSame('Hubungi kami', Animal::factory()->make(['price_min' => null, 'price_max' => null])->price_range_label);
    }

    public function test_public_url_uses_the_species_prefix_and_slug(): void
    {
        $cow = Animal::factory()->cow()->create(['name' => 'Jumbo', 'tag_number' => 'DJF-1001']);
        $goat = Animal::factory()->goat()->create(['name' => null, 'tag_number' => 'DJK-2001']);

        $this->assertSame(url('/sapi/jumbo-djf-1001'), $cow->public_url);
        $this->assertSame(url('/kambing/kambing-djk-2001'), $goat->public_url);
    }

    public function test_display_name_falls_back_to_species_and_tag(): void
    {
        $this->assertSame('Jumbo', Animal::factory()->cow()->make(['name' => 'Jumbo'])->display_name);
        $this->assertSame('Kambing DJK-7', Animal::factory()->goat()->make(['name' => null, 'tag_number' => 'DJK-7'])->display_name);
    }

    public function test_slug_gets_a_numeric_suffix_when_taken_even_by_a_trashed_animal(): void
    {
        $first = Animal::factory()->cow()->create(['name' => 'Jumbo', 'tag_number' => 'A-1']);
        $first->delete();

        $third = Animal::factory()->cow()->create(['name' => 'Jumbo A', 'tag_number' => '1']);

        $this->assertSame('jumbo-a-1', $first->slug);
        $this->assertSame('jumbo-a-1-2', $third->slug);
    }

    public function test_slug_never_changes_after_creation(): void
    {
        $animal = Animal::factory()->cow()->create(['name' => 'Jumbo', 'tag_number' => 'DJF-1']);

        $animal->name = 'Raja';
        $animal->slug = 'raja-baru';
        $animal->save();

        $this->assertSame('jumbo-djf-1', $animal->fresh()->slug);
        $this->assertSame('Raja', $animal->fresh()->name);
    }

    public function test_species_factory_states_create_the_matching_subtype_row(): void
    {
        $cow = Animal::factory()->cow()->create();
        $goat = Animal::factory()->goat()->create();

        $this->assertSame(Species::Cow, $cow->species);
        $this->assertInstanceOf(Cow::class, $cow->details());
        $this->assertSame(Species::Goat, $goat->species);
        $this->assertInstanceOf(Goat::class, $goat->details());
        $this->assertSame($goat->breed->species, Species::Goat);
    }

    public function test_publicly_visible_scope_hides_archived_unpublished_and_trashed_animals(): void
    {
        $available = Animal::factory()->available()->create();
        $booked = Animal::factory()->booked()->create();
        $sold = Animal::factory()->sold()->create();
        Animal::factory()->archived()->create();
        Animal::factory()->available()->create(['is_published' => false]);
        Animal::factory()->available()->create()->delete();

        $this->assertEqualsCanonicalizing(
            [$available->id, $booked->id, $sold->id],
            Animal::query()->publiclyVisible()->pluck('id')->all(),
        );
    }

    public function test_listed_in_catalog_scope_keeps_only_available_and_booked(): void
    {
        $available = Animal::factory()->available()->create();
        $booked = Animal::factory()->booked()->create();
        Animal::factory()->sold()->create();
        Animal::factory()->archived()->create();

        $this->assertEqualsCanonicalizing(
            [$available->id, $booked->id],
            Animal::query()->listedInCatalog()->pluck('id')->all(),
        );
    }

    public function test_species_and_status_scopes_filter(): void
    {
        $cow = Animal::factory()->cow()->available()->create();
        $goat = Animal::factory()->goat()->booked()->create();

        $this->assertSame([$cow->id], Animal::query()->ofSpecies(Species::Cow)->pluck('id')->all());
        $this->assertSame([$goat->id], Animal::query()->withStatus(AnimalStatus::Booked)->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$cow->id, $goat->id], Animal::query()->withStatus(AnimalStatus::Available, AnimalStatus::Booked)->pluck('id')->all());
    }

    public function test_catalog_order_puts_available_first_then_newest_arrival(): void
    {
        $bookedNew = Animal::factory()->booked()->create(['arrived_at' => '2026-05-01']);
        $availableOld = Animal::factory()->available()->create(['arrived_at' => '2026-01-01']);
        $availableNew = Animal::factory()->available()->create(['arrived_at' => '2026-04-01']);

        $this->assertSame(
            [$availableNew->id, $availableOld->id, $bookedNew->id],
            Animal::query()->catalogOrder()->pluck('id')->all(),
        );
    }

    public function test_tag_and_active_booking_relations_resolve(): void
    {
        $animal = Animal::factory()->booked()->withTag()->create();

        $this->assertNotNull($animal->qrTag);
        $this->assertTrue($animal->activeBooking->isActive());
        $this->assertSame(1, $animal->qrTagAssignments()->whereNull('released_at')->count());
    }

    public function test_sold_state_creates_sale_and_archived_state_creates_archive_entry(): void
    {
        $sold = Animal::factory()->sold()->create();
        $archived = Animal::factory()->archived()->create();

        $this->assertNotNull($sold->sale);
        $this->assertNotNull($archived->currentArchive);
        $this->assertNull($archived->currentArchive->restored_at);
    }
}
