<?php

namespace Tests\Feature\Public;

use App\Models\Animal;
use App\Models\Breed;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicBreedsAndSettingsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_breeds_are_listed_per_species_with_catalog_counts(): void
    {
        $boer = Breed::factory()->goat()->create(['name' => 'Boer Uji', 'slug' => 'boer-uji']);
        $bali = Breed::factory()->cow()->create(['name' => 'Bali Uji', 'slug' => 'bali-uji']);
        Animal::factory()->goat()->count(2)->create(['breed_id' => $boer->id]);
        Animal::factory()->goat()->sold()->create(['breed_id' => $boer->id]);
        Animal::factory()->cow()->create(['breed_id' => $bali->id]);

        $response = $this->getJson('/api/v1/public/breeds?species=goat')->assertOk();

        $this->assertSame(['goat'], collect($response->json('data'))->pluck('species.value')->unique()->values()->all());
        $boerRow = collect($response->json('data'))->firstWhere('slug', 'boer-uji');
        $this->assertSame(2, $boerRow['available_count']);
        $this->assertSame(['id', 'species', 'name', 'slug', 'available_count'], array_keys($boerRow));
    }

    public function test_breeds_rejects_unknown_species(): void
    {
        $this->getJson('/api/v1/public/breeds?species=ayam')->assertUnprocessable()->assertJsonValidationErrors(['species']);
    }

    public function test_settings_expose_only_public_contact_fields(): void
    {
        app(SettingsService::class)->set([
            'farm_name' => 'Peternakan Uji',
            'whatsapp' => '081234567890',
            'booking_requests_enabled' => true,
            'home_featured_animal_ids' => [1, 2],
        ]);

        $response = $this->getJson('/api/v1/public/settings')->assertOk()
            ->assertJsonPath('data.farm_name', 'Peternakan Uji')
            ->assertJsonPath('data.whatsapp', '6281234567890')
            ->assertJsonPath('data.booking_requests_enabled', true);

        $this->assertStringStartsWith('https://wa.me/6281234567890', $response->json('data.whatsapp_url'));
        $this->assertArrayNotHasKey('setup_completed_at', $response->json('data'));
        $this->assertArrayNotHasKey('home_featured_animal_ids', $response->json('data'));
    }
}
