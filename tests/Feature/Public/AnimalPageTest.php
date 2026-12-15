<?php

namespace Tests\Feature\Public;

use App\Models\Animal;
use App\Models\AnimalPhoto;
use App\Models\Breed;
use App\Models\HealthRecord;
use App\Models\WeightRecord;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnimalPageTest extends TestCase
{
    use RefreshDatabase;

    private function availableCow(array $attributes = []): Animal
    {
        $breed = Breed::factory()->cow()->create(['name' => 'Limousin Uji', 'slug' => 'limousin-uji']);

        return Animal::factory()->cow()->create(array_merge([
            'name' => 'Bima',
            'tag_number' => 'DJF-1001',
            'breed_id' => $breed->id,
            'price_min' => 25_000_000,
            'price_max' => 30_000_000,
        ], $attributes));
    }

    public function test_animal_page_renders_core_content_and_product_json_ld(): void
    {
        app(SettingsService::class)->set(['whatsapp' => '081234567890']);
        $animal = $this->availableCow();
        WeightRecord::factory()->for($animal)->create(['weighed_at' => now()->toDateString(), 'weight_kg' => 350]);
        AnimalPhoto::factory()->cover()->for($animal)->create();

        $response = $this->get("/sapi/{$animal->slug}");

        $response->assertOk()
            ->assertViewIs('pages.public.animal')
            ->assertSee('<h1', false)
            ->assertSee('Bima')
            ->assertSee('DJF-1001')
            ->assertSee('Limousin Uji')
            ->assertSee('Rp 25.000.000 – 30.000.000')
            ->assertSee('350')
            ->assertSee('https://wa.me/6281234567890', false)
            ->assertSee('<link rel="canonical" href="'.$animal->public_url.'">', false)
            ->assertSee('<meta property="og:type" content="product">', false)
            ->assertSee('<meta property="product:price:amount" content="25000000">', false)
            ->assertSee('<meta property="product:price:currency" content="IDR">', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('"sku":"DJF-1001"', false)
            ->assertSee('"availability":"https://schema.org/InStock"', false)
            ->assertSee('"priceCurrency":"IDR"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('data-page="public/animal"', false);
    }

    public function test_booked_animal_has_limited_availability(): void
    {
        $animal = Animal::factory()->cow()->booked()->create(['price_min' => 20_000_000, 'price_max' => 20_000_000]);

        $this->get("/sapi/{$animal->slug}")
            ->assertOk()
            ->assertSee('Sudah dipesan')
            ->assertSee('"availability":"https://schema.org/LimitedAvailability"', false);
    }

    public function test_sold_animal_stays_indexed_with_sold_out(): void
    {
        $animal = Animal::factory()->goat()->sold()->create();

        $this->get("/kambing/{$animal->slug}")
            ->assertOk()
            ->assertSee('Sudah terjual')
            ->assertSee('"availability":"https://schema.org/SoldOut"', false)
            ->assertDontSee('noindex', false);
    }

    public function test_hidden_animals_are_404(): void
    {
        $unpublished = Animal::factory()->cow()->unpublished()->create();
        $archived = Animal::factory()->cow()->archived()->create();
        $trashed = Animal::factory()->cow()->create();
        $trashed->delete();

        $this->get("/sapi/{$unpublished->slug}")->assertNotFound();
        $this->get("/sapi/{$archived->slug}")->assertNotFound();
        $this->get("/sapi/{$trashed->slug}")->assertNotFound();
        $this->get('/sapi/tidak-ada')->assertNotFound();
    }

    public function test_wrong_species_prefix_redirects_permanently_to_canonical_url(): void
    {
        $goat = Animal::factory()->goat()->create();

        $this->get("/sapi/{$goat->slug}")->assertRedirect($goat->public_url)->assertStatus(301);
    }

    public function test_qr_visit_shows_banner_and_canonical_strips_query(): void
    {
        $animal = $this->availableCow();

        $this->get("/sapi/{$animal->slug}?via=qr")
            ->assertOk()
            ->assertSee('Dipindai dari QR')
            ->assertSee('<link rel="canonical" href="'.$animal->public_url.'">', false);

        $this->get("/sapi/{$animal->slug}")->assertOk()->assertDontSee('Dipindai dari QR');
    }

    public function test_public_health_history_and_upcoming_schedule_without_cost(): void
    {
        $animal = $this->availableCow();
        HealthRecord::factory()->for($animal)->create(['title' => 'Vaksin PMK', 'performed_at' => now()->subWeek()->toDateString(), 'cost' => 987654]);
        HealthRecord::factory()->for($animal)->scheduled(now()->addDays(10)->toDateString())->create(['title' => 'Obat cacing berikutnya']);
        HealthRecord::factory()->for($animal)->private()->create(['title' => 'Catatan rahasia']);

        $this->get("/sapi/{$animal->slug}")
            ->assertOk()
            ->assertSee('Vaksin PMK')
            ->assertSee('Obat cacing berikutnya')
            ->assertDontSee('Catatan rahasia')
            ->assertDontSee('987654')
            ->assertDontSee('987.654');
    }

    public function test_booking_form_only_when_enabled_and_available(): void
    {
        $animal = $this->availableCow();

        $this->get("/sapi/{$animal->slug}")->assertOk()->assertDontSee('Ajukan booking');

        app(SettingsService::class)->set(['booking_requests_enabled' => true]);

        $this->get("/sapi/{$animal->slug}")->assertOk()->assertSee('Ajukan booking');

        $booked = Animal::factory()->cow()->booked()->create();
        $this->get("/sapi/{$booked->slug}")->assertOk()->assertDontSee('Ajukan booking');
    }

    public function test_similar_animals_are_same_species_and_exclude_current(): void
    {
        $animal = $this->availableCow();
        Animal::factory()->cow()->create(['name' => 'Saudara']);
        Animal::factory()->goat()->create(['name' => 'BedaJenis']);

        $this->get("/sapi/{$animal->slug}")
            ->assertOk()
            ->assertSee('Ternak serupa')
            ->assertSee('Saudara')
            ->assertDontSee('BedaJenis');
    }

    public function test_buyer_data_is_never_shown(): void
    {
        $animal = Animal::factory()->cow()->booked()->create();
        $buyer = $animal->activeBooking()->with('buyer')->first()->buyer;

        $this->get("/sapi/{$animal->slug}")
            ->assertOk()
            ->assertDontSee($buyer->name)
            ->assertDontSee($buyer->whatsapp);
    }

    public function test_unprocessed_cover_photo_is_not_used_for_the_page_or_social_preview(): void
    {
        $animal = $this->availableCow();
        AnimalPhoto::factory()->cover()->unprocessed()->for($animal)->create(['path' => 'animals/private-original.jpg']);

        $this->get("/sapi/{$animal->slug}")
            ->assertOk()
            ->assertSee('Foto segera menyusul')
            ->assertDontSee('private-original');
    }

    public function test_booking_form_asks_for_the_address_the_booking_endpoint_requires(): void
    {
        app(SettingsService::class)->set(['booking_requests_enabled' => true]);
        $animal = $this->availableCow();

        $this->get("/sapi/{$animal->slug}")
            ->assertOk()
            ->assertSee('Kota / kabupaten')
            ->assertSee('name="address"', false)
            ->assertSee('Kirim permintaan booking');
    }

    public function test_key_facts_trust_signals_and_plain_labels_are_shown_and_header_whatsapp_is_hidden(): void
    {
        app(SettingsService::class)->set(['whatsapp' => '081234567890', 'address' => 'Jl. Kandang 1, Malang']);
        $animal = $this->availableCow();
        WeightRecord::factory()->for($animal)->create(['weighed_at' => now()->subDays(3)->toDateString(), 'weight_kg' => 350]);

        $this->get("/sapi/{$animal->slug}")
            ->assertOk()
            ->assertSee('Ringkasan ternak')
            ->assertSee('ditimbang 3 hari yang lalu')
            ->assertSee('Vaksin terakhir')
            ->assertSee('Siap qurban')
            ->assertSee('Nomor anting:')
            ->assertSee('Data diperbarui')
            ->assertSee('Jl. Kandang 1, Malang')
            ->assertDontSee('label="WhatsApp"', false);
    }

    public function test_body_condition_is_described_in_plain_words(): void
    {
        $animal = $this->availableCow();
        $animal->cow()->update(['body_condition_score' => 4, 'is_nose_roped' => true]);

        $this->get("/sapi/{$animal->slug}")
            ->assertOk()
            ->assertSee('Kondisi badan')
            ->assertSee('Gemuk (4/5)')
            ->assertSee('Sudah pakai tali hidung')
            ->assertDontSee('Skor kondisi tubuh');
    }
}
