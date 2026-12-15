<?php

namespace Tests\Unit\Services\Sales;

use App\Enums\Species;
use App\Models\Animal;
use App\Models\Booking;
use App\Models\Buyer;
use App\Models\Sale;
use App\Services\Sales\ReceiptBuilder;
use App\Services\SettingsService;
use Mockery;
use Tests\TestCase;

class ReceiptBuilderTest extends TestCase
{
    private function builder(): ReceiptBuilder
    {
        $settings = Mockery::mock(SettingsService::class);
        $settings->shouldReceive('farmName')->andReturn('Dedy Jaya Farm');

        return new ReceiptBuilder($settings);
    }

    private function animal(?string $name): Animal
    {
        return (new Animal)->forceFill(['species' => Species::Goat, 'name' => $name, 'tag_number' => 'DJF-7']);
    }

    private function buyer(): Buyer
    {
        return (new Buyer)->forceFill(['name' => 'Bu Rina', 'whatsapp' => '6281234567890']);
    }

    private function booking(?string $expiresAt): Booking
    {
        $booking = (new Booking)->forceFill([
            'down_payment' => 1_250_000,
            'booked_at' => '2026-01-05 08:00:00',
            'expires_at' => $expiresAt,
        ]);

        return $booking->setRelation('animal', $this->animal(null))->setRelation('buyer', $this->buyer());
    }

    public function test_booking_receipt_uses_indonesian_dates_rupiah_format_and_plain_animal_label_without_a_name(): void
    {
        $receipt = $this->builder()->forBooking($this->booking('2026-12-31'));

        $this->assertStringContainsString('*Tanda Booking - Dedy Jaya Farm*', $receipt['text']);
        $this->assertStringContainsString('Ternak: Kambing DJF-7', $receipt['text']);
        $this->assertStringContainsString('DP: Rp 1.250.000', $receipt['text']);
        $this->assertStringContainsString('Tanggal booking: 5 Januari 2026', $receipt['text']);
        $this->assertStringContainsString('Berlaku sampai: 31 Desember 2026', $receipt['text']);
    }

    public function test_booking_receipt_omits_the_deadline_line_when_there_is_no_expiry(): void
    {
        $receipt = $this->builder()->forBooking($this->booking(null));

        $this->assertStringNotContainsString('Berlaku sampai', $receipt['text']);
    }

    public function test_whatsapp_url_targets_the_buyer_with_the_url_encoded_text(): void
    {
        $receipt = $this->builder()->forBooking($this->booking(null));

        $this->assertSame('https://wa.me/6281234567890?text='.rawurlencode($receipt['text']), $receipt['whatsapp_url']);
    }

    public function test_sale_receipt_shows_remaining_payment_after_the_booking_down_payment(): void
    {
        $sale = (new Sale)->forceFill(['sale_amount' => 5_000_000, 'sold_at' => '2026-03-09 10:00:00'])
            ->setRelation('animal', $this->animal('Kribo'))
            ->setRelation('buyer', $this->buyer())
            ->setRelation('booking', $this->booking(null));

        $text = $this->builder()->forSale($sale)['text'];

        $this->assertStringContainsString('Ternak: Kambing Kribo (DJF-7)', $text);
        $this->assertStringContainsString('Harga jual: Rp 5.000.000', $text);
        $this->assertStringContainsString('DP sudah dibayar: Rp 1.250.000', $text);
        $this->assertStringContainsString('Sisa pembayaran: Rp 3.750.000', $text);
        $this->assertStringContainsString('Tanggal jual: 9 Maret 2026', $text);
    }

    public function test_sale_receipt_never_shows_a_negative_remaining_payment(): void
    {
        $sale = (new Sale)->forceFill(['sale_amount' => 1_000_000, 'sold_at' => '2026-03-09 10:00:00'])
            ->setRelation('animal', $this->animal(null))
            ->setRelation('buyer', $this->buyer())
            ->setRelation('booking', $this->booking(null));

        $this->assertStringContainsString('Sisa pembayaran: Rp 0', $this->builder()->forSale($sale)['text']);
    }

    public function test_sale_receipt_without_booking_has_no_down_payment_lines(): void
    {
        $sale = (new Sale)->forceFill(['sale_amount' => 2_000_000, 'sold_at' => '2026-03-09 10:00:00'])
            ->setRelation('animal', $this->animal(null))
            ->setRelation('buyer', $this->buyer())
            ->setRelation('booking', null);

        $text = $this->builder()->forSale($sale)['text'];

        $this->assertStringNotContainsString('DP sudah dibayar', $text);
        $this->assertStringNotContainsString('Sisa pembayaran', $text);
    }
}
