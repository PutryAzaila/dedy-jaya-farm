<?php

namespace Tests\Feature\Public;

use App\Enums\HealthCategory;
use App\Models\Animal;
use App\Models\AnimalPhoto;
use App\Models\HealthRecord;
use App\Models\User;
use App\Models\WeightRecord;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicAnimalDetailApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_a_published_animal_with_details_photos_and_weight_summary(): void
    {
        $animal = Animal::factory()->cow()->create(['name' => 'Bima', 'description' => 'Sapi tenang dan lahap makan.']);
        WeightRecord::factory()->for($animal)->create(['weighed_at' => now()->subDays(30)->toDateString(), 'weight_kg' => 300]);
        WeightRecord::factory()->for($animal)->create(['weighed_at' => now()->toDateString(), 'weight_kg' => 330]);
        AnimalPhoto::factory()->for($animal)->create(['sort_order' => 1]);
        AnimalPhoto::factory()->cover()->for($animal)->create(['sort_order' => 2]);

        $this->getJson("/api/v1/public/animals/{$animal->slug}")
            ->assertOk()
            ->assertJsonPath('data.id', $animal->id)
            ->assertJsonPath('data.display_name', 'Bima')
            ->assertJsonPath('data.description', 'Sapi tenang dan lahap makan.')
            ->assertJsonCount(2, 'data.photos')
            ->assertJsonPath('data.weight_summary.latest_kg', 330)
            ->assertJsonPath('data.weight_summary.first_kg', 300)
            ->assertJsonPath('data.weight_summary.gain_kg', 30)
            ->assertJsonPath('data.weight_summary.days', 30)
            ->assertJsonPath('data.weight_summary.average_daily_gain_kg', 1)
            ->assertJsonPath('data.weight_summary.records_count', 2)
            ->assertJsonStructure(['data' => [
                'details', 'arrived_at', 'birth_date', 'coat_color', 'next_health_task', 'whatsapp_url', 'booking_request_allowed',
            ]]);
    }

    public function test_sold_animal_page_stays_reachable(): void
    {
        $animal = Animal::factory()->goat()->sold()->create();

        $this->getJson("/api/v1/public/animals/{$animal->slug}")
            ->assertOk()
            ->assertJsonPath('data.status.value', 'sold')
            ->assertJsonPath('data.booking_request_allowed', false);
    }

    public function test_hidden_animals_return_404(): void
    {
        $unpublished = Animal::factory()->cow()->unpublished()->create();
        $archived = Animal::factory()->cow()->archived()->create();
        $trashed = Animal::factory()->cow()->create();
        $trashed->delete();

        foreach ([$unpublished, $archived, $trashed] as $animal) {
            $this->getJson("/api/v1/public/animals/{$animal->slug}")->assertNotFound();
            $this->getJson("/api/v1/public/animals/{$animal->slug}/weights")->assertNotFound();
            $this->getJson("/api/v1/public/animals/{$animal->slug}/health")->assertNotFound();
        }

        $this->getJson('/api/v1/public/animals/tidak-ada')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_booking_request_allowed_only_when_enabled_and_available(): void
    {
        $available = Animal::factory()->cow()->create();
        $booked = Animal::factory()->cow()->booked()->create();

        $this->getJson("/api/v1/public/animals/{$available->slug}")->assertJsonPath('data.booking_request_allowed', false);

        app(SettingsService::class)->set(['booking_requests_enabled' => true]);

        $this->getJson("/api/v1/public/animals/{$available->slug}")->assertJsonPath('data.booking_request_allowed', true);
        $this->getJson("/api/v1/public/animals/{$booked->slug}")->assertJsonPath('data.booking_request_allowed', false);
    }

    public function test_whatsapp_link_mentions_the_animal_and_its_page(): void
    {
        app(SettingsService::class)->set(['whatsapp' => '081234567890']);
        $animal = Animal::factory()->cow()->create(['name' => 'Bima', 'tag_number' => 'DJF-7']);

        $url = $this->getJson("/api/v1/public/animals/{$animal->slug}")->json('data.whatsapp_url');

        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $url);
        $this->assertStringContainsString(rawurlencode('Bima'), $url);
        $this->assertStringContainsString(rawurlencode('DJF-7'), $url);
    }

    public function test_weights_are_listed_oldest_first_with_change_from_previous(): void
    {
        $animal = Animal::factory()->goat()->create();
        WeightRecord::factory()->for($animal)->create(['weighed_at' => '2026-10-01', 'weight_kg' => 30, 'note' => 'Timbang pertama']);
        WeightRecord::factory()->for($animal)->create(['weighed_at' => '2026-11-01', 'weight_kg' => 33.5]);

        $this->getJson("/api/v1/public/animals/{$animal->slug}/weights")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.weighed_at', '2026-10-01')
            ->assertJsonPath('data.0.weight_kg', 30)
            ->assertJsonPath('data.0.change_kg', null)
            ->assertJsonPath('data.0.note', 'Timbang pertama')
            ->assertJsonPath('data.1.change_kg', 3.5);
    }

    public function test_health_lists_public_records_only_and_never_the_cost(): void
    {
        $animal = Animal::factory()->cow()->create();
        $done = HealthRecord::factory()->for($animal)->create([
            'category' => HealthCategory::Vaccination, 'title' => 'Vaksin PMK', 'performed_at' => now()->subDays(10)->toDateString(), 'cost' => 150000,
        ]);
        $upcoming = HealthRecord::factory()->for($animal)->scheduled(now()->addDays(14)->toDateString())->create(['title' => 'Obat cacing']);
        HealthRecord::factory()->for($animal)->private()->create(['title' => 'Catatan rahasia']);
        HealthRecord::factory()->for($animal)->skipped()->create(['title' => 'Dilewati']);
        HealthRecord::factory()->for($animal)->overdue()->create(['title' => 'Terlambat dikerjakan']);

        $response = $this->getJson("/api/v1/public/animals/{$animal->slug}/health")->assertOk();

        $response->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $upcoming->id)
            ->assertJsonPath('data.0.is_upcoming', true)
            ->assertJsonPath('data.1.id', $done->id)
            ->assertJsonPath('data.1.category.label', 'Vaksinasi')
            ->assertJsonPath('data.1.is_upcoming', false);
        $this->assertStringNotContainsString('cost', $response->getContent());
        $this->assertStringNotContainsString('150000', $response->getContent());
        $this->assertStringNotContainsString('Catatan rahasia', $response->getContent());
        $this->assertStringNotContainsString('Terlambat dikerjakan', $response->getContent());
    }

    public function test_next_health_task_is_the_nearest_public_scheduled_task(): void
    {
        $animal = Animal::factory()->cow()->create();
        HealthRecord::factory()->for($animal)->scheduled(now()->addDays(30)->toDateString())->create(['title' => 'Nanti']);
        HealthRecord::factory()->for($animal)->scheduled(now()->addDays(5)->toDateString())->create(['title' => 'Vaksin SE']);
        HealthRecord::factory()->for($animal)->scheduled(now()->addDays(2)->toDateString())->private()->create(['title' => 'Rahasia']);

        $this->getJson("/api/v1/public/animals/{$animal->slug}")
            ->assertJsonPath('data.next_health_task.title', 'Vaksin SE');
    }

    public function test_signed_in_owner_still_gets_404_for_hidden_animals_on_the_public_api(): void
    {
        $owner = User::factory()->owner()->create();
        $unpublished = Animal::factory()->cow()->unpublished()->create();

        $this->actingAs($owner)->getJson("/api/v1/public/animals/{$unpublished->slug}")->assertNotFound();
        $this->actingAs($owner)->getJson("/api/v1/public/animals/{$unpublished->slug}/weights")->assertNotFound();
        $this->actingAs($owner)->getJson("/api/v1/public/animals/{$unpublished->slug}/health")->assertNotFound();
    }

    public function test_unprocessed_photos_are_left_out_of_the_gallery(): void
    {
        $animal = Animal::factory()->cow()->create();
        AnimalPhoto::factory()->cover()->for($animal)->create(['sort_order' => 1]);
        AnimalPhoto::factory()->unprocessed()->for($animal)->create(['sort_order' => 2, 'path' => 'animals/private-original.jpg']);

        $this->getJson("/api/v1/public/animals/{$animal->slug}")
            ->assertOk()
            ->assertJsonCount(1, 'data.photos')
            ->assertDontSee('private-original');
    }

    public function test_deleted_weight_and_health_records_are_not_public(): void
    {
        $animal = Animal::factory()->cow()->create();
        WeightRecord::factory()->for($animal)->create(['weighed_at' => now()->subDays(10)->toDateString(), 'weight_kg' => 300]);
        WeightRecord::factory()->for($animal)->create(['weighed_at' => now()->toDateString(), 'weight_kg' => 999])->delete();
        HealthRecord::factory()->done()->for($animal)->create(['title' => 'Catatan salah'])->delete();

        $this->getJson("/api/v1/public/animals/{$animal->slug}/weights")->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/public/animals/{$animal->slug}/health")->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/public/animals/{$animal->slug}")
            ->assertOk()
            ->assertJsonPath('data.current_weight_kg', 300)
            ->assertJsonPath('data.weight_summary.records_count', 1);
    }
}
