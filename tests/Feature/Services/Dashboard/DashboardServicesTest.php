<?php

namespace Tests\Feature\Services\Dashboard;

use App\Enums\AnimalStatus;
use App\Enums\Species;
use App\Models\Animal;
use App\Models\HealthRecord;
use App\Models\Sale;
use App\Models\User;
use App\Services\Dashboard\ReportService;
use App\Services\Dashboard\StatsService;
use App\Services\Dashboard\TodayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardServicesTest extends TestCase
{
    use RefreshDatabase;

    private function sale(Species $species, string $soldAt, int $amount): Sale
    {
        $animal = $species === Species::Cow ? Animal::factory()->cow()->create(['status' => AnimalStatus::Sold]) : Animal::factory()->goat()->create(['status' => AnimalStatus::Sold]);

        return Sale::factory()->create(['animal_id' => $animal->id, 'sold_at' => $soldAt, 'sale_amount' => $amount]);
    }

    public function test_stock_counts_active_animals_per_species_and_every_status(): void
    {
        Animal::factory()->cow()->count(2)->create();
        Animal::factory()->cow()->booked()->create();
        Animal::factory()->goat()->create();
        Animal::factory()->goat()->sold()->create();
        Animal::factory()->goat()->archived()->create();
        Animal::factory()->cow()->create()->delete();

        $stock = app(StatsService::class)->stock();

        $this->assertSame(4, $stock['total_active']);
        $cow = collect($stock['by_species'])->firstWhere('species', Species::Cow);
        $this->assertSame(['available' => 2, 'booked' => 1, 'total' => 3], array_intersect_key($cow, array_flip(['available', 'booked', 'total'])));
        $statuses = collect($stock['by_status'])->mapWithKeys(fn (array $row): array => [$row['status']->value => $row['count']])->all();
        $this->assertSame(['available' => 3, 'booked' => 1, 'sold' => 1, 'archived' => 1], $statuses);
    }

    public function test_finance_is_only_included_for_users_with_the_finance_permission(): void
    {
        $this->assertNull(app(StatsService::class)->overview(User::factory()->worker()->create())['finance']);
        $this->assertIsArray(app(StatsService::class)->overview(User::factory()->owner()->create())['finance']);
    }

    public function test_six_month_revenue_crosses_the_year_boundary(): void
    {
        $this->travelTo('2027-02-15 10:00:00');
        $this->sale(Species::Cow, '2026-09-01', 10_000_000);
        $this->sale(Species::Cow, '2026-12-31', 20_000_000);
        $this->sale(Species::Goat, '2027-02-14', 3_000_000);
        $this->sale(Species::Goat, '2026-08-31', 99_000_000);

        $finance = app(StatsService::class)->overview(User::factory()->owner()->create())['finance'];

        $this->assertSame(['2026-09', '2026-10', '2026-11', '2026-12', '2027-01', '2027-02'], array_column($finance['revenue_by_month'], 'month'));
        $this->assertSame([10_000_000, 0, 0, 20_000_000, 0, 3_000_000], array_column($finance['revenue_by_month'], 'total'));
        $this->assertSame(33_000_000, $finance['revenue_total']);
        $this->assertSame(['total' => 3_000_000, 'count' => 1], $finance['this_month']);
    }

    public function test_report_of_a_leap_year_counts_february_29_and_december_31(): void
    {
        $this->travelTo('2029-01-05 10:00:00');
        $this->sale(Species::Cow, '2028-02-29', 15_000_000);
        $this->sale(Species::Goat, '2028-12-31', 4_000_000);
        $this->sale(Species::Goat, '2029-01-01', 7_000_000);
        $this->sale(Species::Cow, '2027-12-31', 1_000_000);

        $report = app(ReportService::class)->forYear(2028);

        $this->assertSame(15_000_000, $report['sales_by_month'][1]['total']);
        $this->assertSame(15_000_000, $report['sales_by_month'][1]['cow_total']);
        $this->assertSame(4_000_000, $report['sales_by_month'][11]['goat_total']);
        $this->assertSame(['count' => 2, 'total' => 19_000_000, 'average' => 9_500_000], $report['totals']);
        $this->assertSame([2029, 2028, 2027], $report['available_years']);
    }

    public function test_report_health_compliance_counts_on_time_late_skipped_and_overdue(): void
    {
        $this->travelTo('2026-06-10 10:00:00');
        $animal = Animal::factory()->cow()->create();
        HealthRecord::factory()->for($animal)->create(['scheduled_for' => '2026-03-01', 'performed_at' => '2026-03-01']);
        HealthRecord::factory()->for($animal)->create(['scheduled_for' => '2026-03-01', 'performed_at' => '2026-03-05']);
        HealthRecord::factory()->for($animal)->create(['scheduled_for' => '2026-04-01', 'performed_at' => null, 'skipped_at' => '2026-04-02']);
        HealthRecord::factory()->for($animal)->create(['scheduled_for' => '2026-05-01', 'performed_at' => null]);
        HealthRecord::factory()->for($animal)->create(['scheduled_for' => '2026-06-10', 'performed_at' => null]);

        $health = app(ReportService::class)->forYear(2026)['health'];

        $this->assertSame(['scheduled' => 4, 'on_time' => 1, 'late' => 1, 'skipped' => 1, 'overdue' => 1], array_intersect_key($health, array_flip(['scheduled', 'on_time', 'late', 'skipped', 'overdue'])));
        $this->assertSame(50, $health['compliance_percent']);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function greetings(): array
    {
        return [
            'early morning' => ['04:00', 'Selamat pagi'],
            'late morning' => ['10:59', 'Selamat pagi'],
            'noon' => ['11:00', 'Selamat siang'],
            'afternoon' => ['15:00', 'Selamat sore'],
            'evening' => ['18:00', 'Selamat malam'],
            'night' => ['03:59', 'Selamat malam'],
        ];
    }

    #[DataProvider('greetings')]
    public function test_greeting_follows_the_time_of_day(string $time, string $greeting): void
    {
        $this->assertSame($greeting, app(TodayService::class)->greeting(Carbon::parse("2026-06-10 {$time}")));
    }

    public function test_today_only_includes_sections_the_user_may_see(): void
    {
        $workerToday = app(TodayService::class)->overview(User::factory()->worker()->create());
        $ownerToday = app(TodayService::class)->overview(User::factory()->owner()->create());

        $this->assertNull($workerToday['expiring_bookings']);
        $this->assertNull($workerToday['booking_requests']);
        $this->assertNull($workerToday['onboarding']);
        $this->assertNotNull($workerToday['health_tasks']);
        $this->assertNotNull($workerToday['not_weighed']);
        $this->assertNotNull($ownerToday['expiring_bookings']);
        $this->assertNotNull($ownerToday['onboarding']);
    }
}
