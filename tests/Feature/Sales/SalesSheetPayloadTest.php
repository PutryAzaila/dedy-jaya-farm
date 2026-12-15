<?php

namespace Tests\Feature\Sales;

use App\Enums\AnimalStatus;
use App\Models\Animal;
use App\Models\Booking;
use App\Models\BookingRequest;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Posts the exact bodies built by salesActions.requestBody() in resources/js/pages/dashboard/sales/actions.js
 * (nulls for empty fields, WhatsApp with spaces, numbers, ISO dates) so the sheets and the API never drift apart.
 */
class SalesSheetPayloadTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-10 09:00:00');
        $this->owner = User::factory()->owner()->create();
    }

    public function test_book_sheet_body_with_empty_optional_fields_books_the_animal(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs($this->owner)
            ->postJson("/api/v1/animals/{$animal->id}/bookings", [
                'buyer_name' => 'Pak Darto',
                'buyer_whatsapp' => '0812 3456 7890',
                'buyer_address' => null,
                'down_payment' => 2000000,
                'expires_at' => '2026-06-17',
                'note' => null,
            ])
            ->assertCreated()
            ->assertJsonStructure(['message', 'data' => ['receipt' => ['text', 'whatsapp_url']]]);

        $this->assertSame(AnimalStatus::Booked, $animal->fresh()->status);
        $booking = Booking::query()->sole();
        $this->assertSame(2_000_000, $booking->down_payment);
        $this->assertSame('2026-06-17', $booking->expires_at->toDateString());
        $this->assertNull($booking->note);
        $this->assertSame('Pak Darto', $booking->buyer->name);
    }

    public function test_book_sheet_body_without_deadline_saves_an_open_booking(): void
    {
        $animal = Animal::factory()->goat()->create();

        $this->actingAs($this->owner)
            ->postJson("/api/v1/animals/{$animal->id}/bookings", [
                'buyer_name' => 'Bu Ani',
                'buyer_whatsapp' => '+62 812-3456-7890',
                'buyer_address' => 'Desa Mekar',
                'down_payment' => 500000,
                'expires_at' => null,
                'note' => 'DP transfer',
            ])
            ->assertCreated();

        $this->assertNull(Booking::query()->sole()->expires_at);
    }

    public function test_sell_sheet_body_for_the_booker_converts_the_booking(): void
    {
        $animal = Animal::factory()->cow()->booked()->create();
        $booking = $animal->activeBooking;

        $this->actingAs($this->owner)
            ->postJson("/api/v1/animals/{$animal->id}/sale", [
                'sale_amount' => 30000000,
                'sold_at' => '2026-06-10',
                'note' => null,
            ])
            ->assertCreated()
            ->assertJsonPath('data.booking_id', $booking->id);

        $this->assertSame(AnimalStatus::Sold, $animal->fresh()->status);
        $this->assertTrue($booking->fresh()->isConverted());
        $this->assertSame($booking->buyer_id, Sale::query()->sole()->buyer_id);
    }

    public function test_sell_sheet_body_for_another_buyer_cancels_the_booking(): void
    {
        $animal = Animal::factory()->cow()->booked()->create();
        $booking = $animal->activeBooking;

        $this->actingAs($this->owner)
            ->postJson("/api/v1/animals/{$animal->id}/sale", [
                'sale_amount' => 31000000,
                'sold_at' => '2026-06-09',
                'note' => null,
                'buyer_name' => 'Pak Bowo',
                'buyer_whatsapp' => '0813 1111 2222',
                'buyer_address' => null,
            ])
            ->assertCreated();

        $sale = Sale::query()->sole();
        $this->assertNull($sale->booking_id);
        $this->assertSame('Pak Bowo', $sale->buyer->name);
        $this->assertSame('2026-06-09', $sale->sold_at->toDateString());
        $this->assertFalse($booking->fresh()->isConverted());
        $this->assertNotNull($booking->fresh()->cancelled_at);
    }

    public function test_walk_in_sale_body_sells_an_available_animal(): void
    {
        $animal = Animal::factory()->goat()->create();

        $this->actingAs($this->owner)
            ->postJson("/api/v1/animals/{$animal->id}/sale", [
                'sale_amount' => 4500000,
                'sold_at' => '2026-06-10',
                'note' => null,
                'buyer_name' => 'Pak Bowo',
                'buyer_whatsapp' => '0813 1111 2222',
                'buyer_address' => null,
            ])
            ->assertCreated();

        $this->assertSame(AnimalStatus::Sold, $animal->fresh()->status);
    }

    public function test_edit_booking_sheet_body_updates_the_booking(): void
    {
        $animal = Animal::factory()->cow()->booked()->create();
        $booking = $animal->activeBooking;

        $this->actingAs($this->owner)
            ->patchJson("/api/v1/bookings/{$booking->id}", [
                'down_payment' => 3000000,
                'expires_at' => null,
                'note' => null,
            ])
            ->assertOk();

        $booking->refresh();
        $this->assertSame(3_000_000, $booking->down_payment);
        $this->assertNull($booking->expires_at);
    }

    public function test_confirm_request_sheet_body_books_the_animal(): void
    {
        $request = BookingRequest::factory()->create();

        $this->actingAs($this->owner)
            ->postJson("/api/v1/booking-requests/{$request->id}/confirm", [
                'down_payment' => 1500000,
                'expires_at' => '2026-06-17',
                'note' => null,
            ])
            ->assertCreated();

        $this->assertSame(AnimalStatus::Booked, $request->animal->fresh()->status);
        $this->assertSame(1_500_000, Booking::query()->sole()->down_payment);
    }

    public function test_reason_dialog_bodies_cancel_reject_and_correct(): void
    {
        $booked = Animal::factory()->cow()->booked()->create();
        $request = BookingRequest::factory()->create();
        $soldAnimal = Animal::factory()->goat()->create();

        $this->actingAs($this->owner)
            ->postJson("/api/v1/bookings/{$booked->activeBooking->id}/cancel", ['reason' => 'Pembeli tidak jadi membeli'])
            ->assertOk();
        $this->assertSame(AnimalStatus::Available, $booked->fresh()->status);

        $this->actingAs($this->owner)
            ->postJson("/api/v1/booking-requests/{$request->id}/reject", ['reason' => 'Harga belum cocok'])
            ->assertOk();
        $this->assertSame('rejected', $request->fresh()->status->value);

        $saleId = $this->actingAs($this->owner)
            ->postJson("/api/v1/animals/{$soldAnimal->id}/sale", [
                'sale_amount' => 4000000, 'sold_at' => '2026-06-10', 'note' => null,
                'buyer_name' => 'Pak Bowo', 'buyer_whatsapp' => '0813 1111 2222', 'buyer_address' => null,
            ])
            ->json('data.id');

        $this->actingAs($this->owner)
            ->postJson("/api/v1/sales/{$saleId}/correction", ['reason' => 'salah pilih ternak'])
            ->assertOk();
        $this->assertSame(AnimalStatus::Available, $soldAnimal->fresh()->status);
        $this->assertDatabaseCount('sale_corrections', 1);
    }
}
