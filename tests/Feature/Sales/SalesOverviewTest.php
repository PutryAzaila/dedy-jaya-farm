<?php

namespace Tests\Feature\Sales;

use App\Enums\AnimalStatus;
use App\Models\Animal;
use App\Models\Booking;
use App\Models\BookingRequest;
use App\Models\Sale;
use App\Models\SaleCorrection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesOverviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-10 09:00:00');
    }

    public function test_overview_counts_every_tab(): void
    {
        $owner = User::factory()->owner()->create();
        BookingRequest::factory()->count(2)->create();
        BookingRequest::factory()->rejected()->create();
        Booking::factory()->create(['expires_at' => '2026-06-11', 'down_payment' => 1_000_000]);
        Booking::factory()->create(['expires_at' => '2026-06-30', 'down_payment' => 2_000_000]);
        Booking::factory()->cancelled()->create();
        Sale::factory()->create(['sold_at' => '2026-06-02', 'sale_amount' => 10_000_000]);
        Sale::factory()->create(['sold_at' => '2026-05-20', 'sale_amount' => 7_000_000]);
        SaleCorrection::factory()->create();

        $this->actingAs($owner)->getJson('/api/v1/sales-overview')
            ->assertOk()
            ->assertExactJson(['data' => [
                'pending_requests' => 2,
                'active_bookings' => 2,
                'expiring_bookings' => 1,
                'active_down_payment' => 3_000_000,
                'sales_this_month' => 1,
                'revenue_this_month' => 10_000_000,
                'sales_total' => 2,
                'corrections' => 1,
                'booking_requests_enabled' => false,
                'can' => ['requests' => true, 'bookings' => true, 'sales' => true, 'correct' => true],
            ]]);
    }

    public function test_worker_cannot_open_overview(): void
    {
        $this->actingAs(User::factory()->worker()->create())->getJson('/api/v1/sales-overview')->assertForbidden();
    }

    public function test_animal_commerce_summary_for_a_booked_animal(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->booked()->create();
        Booking::factory()->cancelled()->for($animal)->create(['booked_at' => '2026-05-01']);
        BookingRequest::factory()->for($animal)->create();

        $this->actingAs($owner)->getJson("/api/v1/animals/{$animal->id}/commerce")
            ->assertOk()
            ->assertJsonPath('data.animal.status.value', 'booked')
            ->assertJsonPath('data.active_booking.id', $animal->activeBooking->id)
            ->assertJsonPath('data.sale', null)
            ->assertJsonCount(2, 'data.bookings')
            ->assertJsonCount(1, 'data.pending_requests')
            ->assertJsonPath('data.can_book', false)
            ->assertJsonPath('data.can_sell', true)
            ->assertJsonPath('data.default_expires_at', '2026-06-17');
    }

    public function test_animal_commerce_summary_for_a_sold_animal_includes_sale_and_corrections(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->sold()->create();
        SaleCorrection::factory()->for($animal)->create();

        $this->actingAs($owner)->getJson("/api/v1/animals/{$animal->id}/commerce")
            ->assertOk()
            ->assertJsonPath('data.sale.id', $animal->sale->id)
            ->assertJsonPath('data.active_booking', null)
            ->assertJsonCount(1, 'data.corrections')
            ->assertJsonPath('data.can_book', false)
            ->assertJsonPath('data.can_sell', false);
    }

    public function test_animal_commerce_summary_requires_booking_or_sales_permission(): void
    {
        $animal = Animal::factory()->create();

        $this->getJson("/api/v1/animals/{$animal->id}/commerce")->assertUnauthorized();
        $this->actingAs(User::factory()->worker()->create())->getJson("/api/v1/animals/{$animal->id}/commerce")->assertForbidden();
    }

    public function test_animal_commerce_summary_for_available_animal(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->create(['status' => AnimalStatus::Available]);

        $this->actingAs($owner)->getJson("/api/v1/animals/{$animal->id}/commerce")
            ->assertOk()
            ->assertJsonPath('data.can_book', true)
            ->assertJsonPath('data.can_sell', true)
            ->assertJsonPath('data.bookings', []);
    }
}
