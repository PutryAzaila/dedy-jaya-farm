<?php

namespace Tests\Feature\Models;

use App\Models\Buyer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuyerTest extends TestCase
{
    use RefreshDatabase;

    public function test_whatsapp_is_stored_in_normalized_international_form(): void
    {
        $buyer = Buyer::factory()->create(['whatsapp' => '0812-3456-7890']);

        $this->assertSame('6281234567890', $buyer->fresh()->whatsapp);
    }

    public function test_find_by_whatsapp_matches_any_written_format(): void
    {
        $buyer = Buyer::factory()->create(['whatsapp' => '+62 812 3456 7890']);

        $this->assertTrue($buyer->is(Buyer::query()->whereWhatsapp('0812 3456 7890')->first()));
        $this->assertNull(Buyer::query()->whereWhatsapp('0899 0000 0000')->first());
    }

    public function test_whatsapp_display_uses_local_format(): void
    {
        $buyer = Buyer::factory()->make(['whatsapp' => '6281234567890']);

        $this->assertSame('0812-3456-7890', $buyer->whatsapp_display);
    }
}
