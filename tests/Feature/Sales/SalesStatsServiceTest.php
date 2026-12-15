<?php

namespace Tests\Feature\Sales;

use App\Models\Animal;
use App\Models\Booking;
use App\Models\BookingRequest;
use App\Models\Sale;
use App\Services\Sales\SalesStatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesStatsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_monthly_revenue_covers_the_last_months_with_indonesian_labels_and_zero_months(): void
    {
        $this->travelTo('2026-06-10 09:00:00');
        Sale::factory()->create(['sold_at' => '2026-06-01', 'sale_amount' => 5_000_000]);
        Sale::factory()->create(['sold_at' => '2026-06-09', 'sale_amount' => 2_000_000]);
        Sale::factory()->create(['sold_at' => '2026-03-15', 'sale_amount' => 9_000_000]);
        Sale::factory()->create(['sold_at' => '2025-12-31', 'sale_amount' => 1_000_000]);

        $months = app(SalesStatsService::class)->monthlyRevenue(6);

        $this->assertSame([
            ['month' => '2026-01', 'label' => 'Jan 2026', 'total' => 0, 'count' => 0],
            ['month' => '2026-02', 'label' => 'Feb 2026', 'total' => 0, 'count' => 0],
            ['month' => '2026-03', 'label' => 'Mar 2026', 'total' => 9_000_000, 'count' => 1],
            ['month' => '2026-04', 'label' => 'Apr 2026', 'total' => 0, 'count' => 0],
            ['month' => '2026-05', 'label' => 'Mei 2026', 'total' => 0, 'count' => 0],
            ['month' => '2026-06', 'label' => 'Jun 2026', 'total' => 7_000_000, 'count' => 2],
        ], $months);
    }

    public function test_active_down_payment_only_counts_active_bookings(): void
    {
        Booking::factory()->create(['down_payment' => 1_000_000]);
        Booking::factory()->create(['down_payment' => 500_000]);
        Booking::factory()->cancelled()->create(['down_payment' => 9_000_000]);
        Booking::factory()->converted()->create(['down_payment' => 9_000_000]);

        $this->assertSame(1_500_000, app(SalesStatsService::class)->activeDownPaymentTotal());
    }

    public function test_expiring_bookings_include_overdue_and_due_within_days(): void
    {
        $this->travelTo('2026-06-10 09:00:00');
        $overdue = Booking::factory()->create(['expires_at' => '2026-06-01']);
        $soon = Booking::factory()->create(['expires_at' => '2026-06-12']);
        Booking::factory()->create(['expires_at' => '2026-06-15']);
        Booking::factory()->create(['expires_at' => null]);
        Booking::factory()->cancelled()->create(['expires_at' => '2026-06-01']);

        $expiring = app(SalesStatsService::class)->expiringBookings(2);

        $this->assertSame([$overdue->id, $soon->id], $expiring->pluck('id')->all());
        $this->assertTrue($expiring->first()->relationLoaded('animal'));
        $this->assertSame(2, app(SalesStatsService::class)->expiringBookingsCount(2));
    }

    public function test_pending_request_count(): void
    {
        BookingRequest::factory()->count(2)->create();
        BookingRequest::factory()->rejected()->create();

        $this->assertSame(2, app(SalesStatsService::class)->pendingRequestsCount());
    }

    public function test_sales_count_and_revenue_between_dates(): void
    {
        Sale::factory()->for(Animal::factory())->create(['sold_at' => '2026-06-01 10:00', 'sale_amount' => 3_000_000]);
        Sale::factory()->create(['sold_at' => '2026-07-01 10:00', 'sale_amount' => 4_000_000]);

        $service = app(SalesStatsService::class);

        $this->assertSame(1, $service->salesCount(now()->setDate(2026, 6, 1)->startOfDay(), now()->setDate(2026, 6, 30)->endOfDay()));
        $this->assertSame(3_000_000, $service->revenue(now()->setDate(2026, 6, 1)->startOfDay(), now()->setDate(2026, 6, 30)->endOfDay()));
        $this->assertSame(7_000_000, $service->revenue());
    }
}
