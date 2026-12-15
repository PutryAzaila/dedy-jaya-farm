<?php

namespace Tests\Feature\Sales;

use App\Models\Animal;
use App\Models\Buyer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesLookupApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_lookup_finds_earlier_buyers_by_name_or_whatsapp(): void
    {
        Buyer::factory()->create(['name' => 'Pak Slamet', 'whatsapp' => '081234567890']);
        Buyer::factory()->create(['name' => 'Bu Rina', 'whatsapp' => '081999888777']);

        $this->actingAs(User::factory()->owner()->create());

        $this->getJson('/api/v1/sales/buyers?q=slam')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Pak Slamet')
            ->assertJsonPath('data.0.whatsapp_display', '0812-3456-7890')
            ->assertJsonStructure(['data' => [['id', 'name', 'whatsapp', 'whatsapp_display', 'address']]]);

        $this->getJson('/api/v1/sales/buyers?q=0819')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Bu Rina');
    }

    public function test_buyer_lookup_without_query_returns_latest_buyers(): void
    {
        Buyer::factory()->count(3)->create();
        $this->actingAs(User::factory()->owner()->create());

        $this->getJson('/api/v1/sales/buyers')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_buyer_lookup_needs_sales_access(): void
    {
        $this->getJson('/api/v1/sales/buyers')->assertUnauthorized();

        $this->actingAs(User::factory()->worker()->create());
        $this->getJson('/api/v1/sales/buyers')->assertForbidden();
    }

    public function test_sellable_animal_lookup_lists_available_and_booked_only(): void
    {
        Animal::factory()->cow()->available()->create(['name' => 'Jumbo', 'tag_number' => 'DJF-5001']);
        Animal::factory()->cow()->booked()->create(['name' => 'Bimo', 'tag_number' => 'DJF-5002']);
        Animal::factory()->cow()->sold()->create(['name' => 'Laku', 'tag_number' => 'DJF-5003']);

        $this->actingAs(User::factory()->owner()->create());

        $this->getJson('/api/v1/sales/animal-options')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonMissing(['name' => 'Laku']);

        $this->getJson('/api/v1/sales/animal-options?q=5002')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Bimo')
            ->assertJsonPath('data.0.status.value', 'booked');
    }

    public function test_sellable_animal_lookup_needs_sales_access(): void
    {
        $this->actingAs(User::factory()->worker()->create());

        $this->getJson('/api/v1/sales/animal-options')->assertForbidden();
    }
}
