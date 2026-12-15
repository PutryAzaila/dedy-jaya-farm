<?php

namespace Tests\Feature\Records;

use App\Models\Animal;
use App\Models\QrTag;
use App\Models\WeightRecord;

class RecordAnimalPickerApiTest extends RecordsTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-14 09:00:00');
    }

    public function test_guests_and_staff_without_animal_access_are_refused(): void
    {
        $this->getJson('/api/v1/records/animals')->assertUnauthorized();

        $this->actingAs($this->userWith())->getJson('/api/v1/records/animals')->assertForbidden();
    }

    public function test_lists_active_animals_never_or_longest_unweighed_first(): void
    {
        $recent = Animal::factory()->cow()->create(['tag_number' => 'S-003']);
        WeightRecord::factory()->for($recent)->create(['weighed_at' => '2026-12-12', 'weight_kg' => 320]);
        $old = Animal::factory()->cow()->create(['tag_number' => 'S-002']);
        WeightRecord::factory()->for($old)->create(['weighed_at' => '2026-10-01', 'weight_kg' => 300]);
        $never = Animal::factory()->goat()->booked()->create(['tag_number' => 'K-001']);
        Animal::factory()->cow()->sold()->create();
        Animal::factory()->cow()->archived()->create();
        Animal::factory()->cow()->create()->delete();

        $response = $this->actingAs($this->worker())->getJson('/api/v1/records/animals')->assertOk();

        $this->assertSame([$never->id, $old->id, $recent->id], array_column($response->json('data'), 'id'));
        $response->assertJsonPath('data.0.last_weighed_at', null)
            ->assertJsonPath('data.0.status.value', 'booked')
            ->assertJsonPath('data.0.species.label', 'Kambing')
            ->assertJsonPath('data.0.max_weight_kg', 500)
            ->assertJsonPath('data.1.current_weight_kg', 300)
            ->assertJsonPath('data.1.last_weighed_at', '2026-10-01')
            ->assertJsonPath('data.1.days_since_weighed', 74)
            ->assertJsonPath('data.1.can_record', true);
    }

    public function test_search_by_tag_name_or_qr_code(): void
    {
        $bima = Animal::factory()->cow()->create(['tag_number' => 'S-101', 'name' => 'Bima Sakti']);
        $kumbang = Animal::factory()->goat()->create(['tag_number' => 'K-207', 'name' => 'Kumbang']);
        QrTag::factory()->assigned($kumbang)->create(['code' => 'Q042']);
        $worker = $this->worker();

        $this->assertSame([$bima->id], array_column($this->actingAs($worker)->getJson('/api/v1/records/animals?q=sakti')->json('data'), 'id'));
        $this->assertSame([$kumbang->id], array_column($this->actingAs($worker)->getJson('/api/v1/records/animals?q=k-207')->json('data'), 'id'));
        $this->assertSame([$kumbang->id], array_column($this->actingAs($worker)->getJson('/api/v1/records/animals?q=q042')->json('data'), 'id'));
        $this->actingAs($worker)->getJson('/api/v1/records/animals?q=q042')->assertJsonPath('data.0.qr_code', 'Q042');
        $this->assertSame([], $this->actingAs($worker)->getJson('/api/v1/records/animals?q=tidak-ada')->json('data'));
    }

    public function test_filter_by_species(): void
    {
        Animal::factory()->cow()->create();
        $goat = Animal::factory()->goat()->create();

        $response = $this->actingAs($this->worker())->getJson('/api/v1/records/animals?species=goat')->assertOk();

        $this->assertSame([$goat->id], array_column($response->json('data'), 'id'));
    }

    public function test_show_returns_one_animal_including_inactive_ones(): void
    {
        $sold = Animal::factory()->cow()->sold()->create(['name' => 'Laku']);
        $worker = $this->worker();

        $this->actingAs($worker)->getJson("/api/v1/records/animals/{$sold->id}")
            ->assertOk()
            ->assertJsonPath('data.display_name', 'Laku')
            ->assertJsonPath('data.can_record', false)
            ->assertJsonPath('data.cannot_record_reason', 'Ternak ini sudah terjual, jadi tidak bisa dicatat lagi.');

        $this->actingAs($worker)->getJson('/api/v1/records/animals/999')->assertNotFound();
    }
}
