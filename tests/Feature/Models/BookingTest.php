<?php

namespace Tests\Feature\Models;

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_is_active_until_cancelled_or_converted(): void
    {
        $active = Booking::factory()->create();
        $cancelled = Booking::factory()->cancelled()->create();
        $converted = Booking::factory()->converted()->create();

        $this->assertTrue($active->isActive());
        $this->assertFalse($cancelled->isActive());
        $this->assertFalse($converted->isActive());
        $this->assertTrue($converted->isConverted());
        $this->assertSame([$active->id], Booking::query()->active()->pluck('id')->all());
        $this->assertSame([$converted->id], Booking::query()->converted()->pluck('id')->all());
    }

    public function test_correcting_the_sale_makes_the_booking_active_again(): void
    {
        $booking = Booking::factory()->converted()->create();

        $booking->sale->delete();

        $this->assertTrue($booking->fresh()->isActive());
        $this->assertTrue($booking->animal->activeBooking->is($booking));
    }

    public function test_booking_is_expired_after_its_expiry_date_but_stays_active(): void
    {
        $this->travelTo('2026-06-10 10:00:00');

        $expired = Booking::factory()->create(['expires_at' => '2026-06-09']);
        $endsToday = Booking::factory()->create(['expires_at' => '2026-06-10']);
        $open = Booking::factory()->create(['expires_at' => null]);

        $this->assertTrue($expired->isExpired());
        $this->assertTrue($expired->isActive());
        $this->assertFalse($endsToday->isExpired());
        $this->assertFalse($open->isExpired());
    }
}
