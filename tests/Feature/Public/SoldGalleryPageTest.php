<?php

namespace Tests\Feature\Public;

use App\Models\Animal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SoldGalleryPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_sold_gallery_lists_published_sold_animals_only(): void
    {
        Animal::factory()->cow()->sold()->create(['name' => 'Laku']);
        Animal::factory()->cow()->create(['name' => 'MasihTersedia']);
        Animal::factory()->cow()->sold()->unpublished()->create(['name' => 'TidakTerbit']);

        $this->get('/terjual')
            ->assertOk()
            ->assertViewIs('pages.public.sold')
            ->assertSee('Laku')
            ->assertSee('Sudah terjual')
            ->assertDontSee('MasihTersedia')
            ->assertDontSee('TidakTerbit')
            ->assertSee('data-page="public/sold"', false)
            ->assertSee('"@type":"CollectionPage"', false);
    }

    public function test_sold_gallery_orders_by_sale_date_not_last_update(): void
    {
        $olderSale = Animal::factory()->cow()->sold()->create(['name' => 'JualLama']);
        $newerSale = Animal::factory()->cow()->sold()->create(['name' => 'JualBaru']);

        $olderSale->sale()->update(['sold_at' => now()->subMonths(3)->toDateString()]);
        $newerSale->sale()->update(['sold_at' => now()->subWeek()->toDateString()]);
        $olderSale->touch();

        $this->get('/terjual')->assertOk()->assertSeeInOrder(['JualBaru', 'JualLama']);
    }

    public function test_empty_sold_gallery_has_friendly_message(): void
    {
        $this->get('/terjual')->assertOk()->assertSee('Belum ada ternak yang terjual');
    }
}
