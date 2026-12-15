<?php

namespace Tests\Feature\Sales;

use App\Models\Animal;
use App\Models\Booking;
use App\Models\Buyer;
use App\Models\Sale;
use App\Services\Sales\ReceiptBuilder;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptBuilderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(SettingsService::class)->set(['farm_name' => 'Dedy Jaya Farm']);
    }

    public function test_booking_receipt_summarises_animal_buyer_down_payment_and_deadline(): void
    {
        $animal = Animal::factory()->cow()->create(['name' => 'Jumbo', 'tag_number' => 'DJF-1001']);
        $buyer = Buyer::factory()->create(['name' => 'Pak Slamet', 'whatsapp' => '081234567890']);
        $booking = Booking::factory()->for($animal)->for($buyer)->create([
            'down_payment' => 2_500_000,
            'booked_at' => '2026-06-10 09:00:00',
            'expires_at' => '2026-06-17',
        ]);

        $receipt = app(ReceiptBuilder::class)->forBooking($booking);

        $this->assertStringContainsString('*Tanda Booking - Dedy Jaya Farm*', $receipt['text']);
        $this->assertStringContainsString('Ternak: Sapi Jumbo (DJF-1001)', $receipt['text']);
        $this->assertStringContainsString('Pembeli: Pak Slamet', $receipt['text']);
        $this->assertStringContainsString('DP: Rp 2.500.000', $receipt['text']);
        $this->assertStringContainsString('Tanggal booking: 10 Juni 2026', $receipt['text']);
        $this->assertStringContainsString('Berlaku sampai: 17 Juni 2026', $receipt['text']);
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $receipt['whatsapp_url']);
        $this->assertStringContainsString(rawurlencode('DP: Rp 2.500.000'), $receipt['whatsapp_url']);
    }

    public function test_booking_receipt_without_deadline_omits_the_line(): void
    {
        $booking = Booking::factory()->create(['expires_at' => null]);

        $this->assertStringNotContainsString('Berlaku sampai', app(ReceiptBuilder::class)->forBooking($booking)['text']);
    }

    public function test_sale_receipt_shows_price_paid_down_payment_and_remaining(): void
    {
        $animal = Animal::factory()->goat()->create(['name' => null, 'tag_number' => 'DJK-2001']);
        $booking = Booking::factory()->for($animal)->create(['down_payment' => 500_000]);
        $sale = Sale::factory()->for($animal)->create([
            'booking_id' => $booking->id,
            'buyer_id' => $booking->buyer_id,
            'sale_amount' => 3_000_000,
            'sold_at' => '2026-06-12 10:00:00',
        ]);

        $text = app(ReceiptBuilder::class)->forSale($sale)['text'];

        $this->assertStringContainsString('*Bukti Penjualan - Dedy Jaya Farm*', $text);
        $this->assertStringContainsString('Ternak: Kambing DJK-2001', $text);
        $this->assertStringContainsString('Harga jual: Rp 3.000.000', $text);
        $this->assertStringContainsString('DP sudah dibayar: Rp 500.000', $text);
        $this->assertStringContainsString('Sisa pembayaran: Rp 2.500.000', $text);
        $this->assertStringContainsString('Tanggal jual: 12 Juni 2026', $text);
    }

    public function test_direct_sale_receipt_has_no_down_payment_lines(): void
    {
        $sale = Sale::factory()->create(['sale_amount' => 1_000_000]);

        $text = app(ReceiptBuilder::class)->forSale($sale)['text'];

        $this->assertStringNotContainsString('DP sudah dibayar', $text);
        $this->assertStringNotContainsString('Sisa pembayaran', $text);
    }
}
