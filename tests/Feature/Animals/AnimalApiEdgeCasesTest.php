<?php

namespace Tests\Feature\Animals;

use App\Models\Animal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnimalApiEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->owner()->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function updatePayload(Animal $animal, array $overrides = []): array
    {
        return array_merge([
            'tag_number' => $animal->tag_number,
            'breed_id' => $animal->breed_id,
            'gender' => $animal->gender->value,
            'arrived_at' => $animal->arrived_at->toDateString(),
        ], $overrides);
    }

    public function test_update_refuses_a_highest_price_below_the_lowest_price(): void
    {
        $animal = Animal::factory()->cow()->create(['price_min' => 10_000_000, 'price_max' => 12_000_000]);

        $this->actingAs($this->owner)
            ->putJson("/api/v1/animals/{$animal->id}", $this->updatePayload($animal, ['price_min' => 30_000_000, 'price_max' => 25_000_000]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['price_max' => 'Harga tertinggi tidak boleh lebih kecil dari harga terendah.']);

        $this->assertSame(10_000_000, $animal->fresh()->price_min);
    }

    public function test_update_saves_cow_specific_details(): void
    {
        $cow = Animal::factory()->cow()->create();

        $this->actingAs($this->owner)
            ->putJson("/api/v1/animals/{$cow->id}", $this->updatePayload($cow, ['details' => ['body_condition_score' => 5, 'is_nose_roped' => true]]))
            ->assertOk()
            ->assertJsonPath('data.details.body_condition_score', 5)
            ->assertJsonPath('data.details.is_nose_roped', true);

        $this->assertDatabaseHas('cows', ['animal_id' => $cow->id, 'body_condition_score' => 5, 'is_nose_roped' => true]);
    }

    public function test_update_saves_goat_specific_details(): void
    {
        $goat = Animal::factory()->goat()->create(['gender' => 'betina']);

        $this->actingAs($this->owner)
            ->putJson("/api/v1/animals/{$goat->id}", $this->updatePayload($goat, ['details' => ['is_lactating' => true]]))
            ->assertOk()
            ->assertJsonPath('data.details.is_lactating', true);

        $this->assertDatabaseHas('goats', ['animal_id' => $goat->id, 'is_lactating' => true]);
        $this->assertDatabaseMissing('cows', ['animal_id' => $goat->id]);
    }

    public function test_cow_details_out_of_range_are_rejected(): void
    {
        $cow = Animal::factory()->cow()->create();

        $this->actingAs($this->owner)
            ->putJson("/api/v1/animals/{$cow->id}", $this->updatePayload($cow, ['details' => ['body_condition_score' => 9]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['details.body_condition_score']);
    }

    public function test_goat_details_sent_for_a_cow_are_rejected(): void
    {
        $cow = Animal::factory()->cow()->create();

        $this->actingAs($this->owner)
            ->putJson("/api/v1/animals/{$cow->id}", $this->updatePayload($cow, ['details' => ['is_lactating' => true]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['details.is_lactating']);

        $this->assertDatabaseMissing('goats', ['animal_id' => $cow->id]);
    }

    public function test_worker_cannot_change_the_qurban_override(): void
    {
        $animal = Animal::factory()->goat()->create(['qurban_override' => null]);

        $this->actingAs(User::factory()->worker()->create())
            ->patchJson("/api/v1/animals/{$animal->id}/qurban", ['qurban_override' => true])
            ->assertForbidden();

        $this->assertNull($animal->fresh()->qurban_override);
    }

    public function test_restoring_an_unknown_or_not_trashed_animal_is_404(): void
    {
        $active = Animal::factory()->cow()->create();

        $this->actingAs($this->owner)->postJson('/api/v1/animals/99999/restore')->assertNotFound();
        $this->actingAs($this->owner)->postJson("/api/v1/animals/{$active->id}/restore")->assertNotFound();
    }

    public function test_per_page_is_capped_at_fifty(): void
    {
        $this->actingAs($this->owner)
            ->getJson('/api/v1/animals?per_page=51')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page' => 'Jumlah per halaman antara 1 sampai 50.']);

        Animal::factory()->cow()->count(3)->create();

        $this->actingAs($this->owner)
            ->getJson('/api/v1/animals?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 3);
    }

    public function test_trash_lists_newest_deleted_first(): void
    {
        $older = Animal::factory()->cow()->create();
        $newer = Animal::factory()->cow()->create();
        $this->travelTo(now()->subDay());
        $older->delete();
        $this->travelBack();
        $newer->delete();

        $this->actingAs($this->owner)
            ->getJson('/api/v1/animals/trash')
            ->assertOk()
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id);
    }
}
