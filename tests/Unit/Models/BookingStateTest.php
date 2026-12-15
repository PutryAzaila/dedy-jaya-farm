<?php

namespace Tests\Unit\Models;

use App\Models\Booking;
use App\Models\Sale;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BookingStateTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function booking(?string $expiresAt, ?string $cancelledAt = null, ?Sale $sale = null): Booking
    {
        return (new Booking)
            ->forceFill(['expires_at' => $expiresAt, 'cancelled_at' => $cancelledAt])
            ->setRelation('sale', $sale);
    }

    public function test_booking_without_a_deadline_never_expires(): void
    {
        $this->assertFalse($this->booking(null)->isExpired());
    }

    public function test_booking_stays_valid_through_the_whole_deadline_day(): void
    {
        Carbon::setTestNow('2026-06-17 23:30:00');

        $this->assertFalse($this->booking('2026-06-17')->isExpired());
    }

    public function test_booking_is_expired_from_the_day_after_the_deadline(): void
    {
        Carbon::setTestNow('2026-06-18 00:00:01');

        $this->assertTrue($this->booking('2026-06-17')->isExpired());
    }

    public function test_an_expired_booking_is_still_active(): void
    {
        Carbon::setTestNow('2026-07-01 09:00:00');
        $booking = $this->booking('2026-06-17');

        $this->assertTrue($booking->isExpired());
        $this->assertTrue($booking->isActive());
    }

    public function test_cancelled_booking_is_not_active(): void
    {
        $this->assertFalse($this->booking(null, '2026-06-10 10:00:00')->isActive());
    }

    public function test_converted_booking_is_not_active(): void
    {
        $this->assertFalse($this->booking(null, null, new Sale)->isActive());
    }
}
