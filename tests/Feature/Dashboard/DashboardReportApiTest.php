<?php

namespace Tests\Feature\Dashboard;

use App\Models\Animal;
use App\Models\HealthRecord;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardReportApiTest extends TestCase
{
    use RefreshDatabase;

    private const string URL = '/api/v1/dashboard/reports';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-14 08:00:00'));
    }

    public function test_guest_receives_401(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
    }

    public function test_worker_without_finance_permission_receives_403(): void
    {
        $this->actingAs(User::factory()->worker()->create())->getJson(self::URL)->assertForbidden();
    }

    public function test_sales_are_summarised_per_month_and_species_for_the_current_year_by_default(): void
    {
        Sale::factory()->for(Animal::factory()->cow()->state(['status' => 'sold']))->create(['sold_at' => '2026-03-05 10:00:00', 'sale_amount' => 30_000_000]);
        Sale::factory()->for(Animal::factory()->goat()->state(['status' => 'sold']))->create(['sold_at' => '2026-03-20 10:00:00', 'sale_amount' => 4_000_000]);
        Sale::factory()->for(Animal::factory()->goat()->state(['status' => 'sold']))->create(['sold_at' => '2026-11-01 10:00:00', 'sale_amount' => 2_000_000]);
        Sale::factory()->create(['sold_at' => '2025-12-31 10:00:00', 'sale_amount' => 50_000_000]);

        $response = $this->actingAs(User::factory()->owner()->create())->getJson(self::URL)->assertOk();

        $response->assertJsonPath('data.year', 2026)
            ->assertJsonCount(12, 'data.sales_by_month')
            ->assertJsonPath('data.sales_by_month.2.month', '2026-03')
            ->assertJsonPath('data.sales_by_month.2.label', 'Maret')
            ->assertJsonPath('data.sales_by_month.2.count', 2)
            ->assertJsonPath('data.sales_by_month.2.total', 34_000_000)
            ->assertJsonPath('data.sales_by_month.2.cow_total', 30_000_000)
            ->assertJsonPath('data.sales_by_month.2.goat_total', 4_000_000)
            ->assertJsonPath('data.sales_by_month.10.total', 2_000_000)
            ->assertJsonPath('data.sales_by_month.0.total', 0)
            ->assertJsonPath('data.totals.count', 3)
            ->assertJsonPath('data.totals.total', 36_000_000)
            ->assertJsonPath('data.totals.average', 12_000_000)
            ->assertJsonPath('data.available_years', [2026, 2025]);
    }

    public function test_a_past_year_can_be_requested(): void
    {
        Sale::factory()->create(['sold_at' => '2025-12-31 10:00:00', 'sale_amount' => 50_000_000]);

        $this->actingAs(User::factory()->owner()->create())->getJson(self::URL.'?year=2025')
            ->assertOk()
            ->assertJsonPath('data.year', 2025)
            ->assertJsonPath('data.sales_by_month.11.total', 50_000_000)
            ->assertJsonPath('data.totals.count', 1);
    }

    public function test_year_must_be_a_valid_past_or_current_year(): void
    {
        $owner = User::factory()->owner()->create();

        foreach (['2027', 'abc', '1999'] as $year) {
            $this->actingAs($owner)->getJson(self::URL.'?year='.$year)
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['year' => 'Tahun laporan tidak valid.']);
        }
    }

    public function test_health_compliance_counts_scheduled_tasks_of_the_year(): void
    {
        $animal = Animal::factory()->available()->create();
        HealthRecord::factory()->for($animal)->create(['scheduled_for' => '2026-05-01', 'performed_at' => '2026-05-01']);
        HealthRecord::factory()->for($animal)->create(['scheduled_for' => '2026-06-01', 'performed_at' => '2026-06-04']);
        HealthRecord::factory()->for($animal)->create(['scheduled_for' => '2026-07-01', 'performed_at' => null, 'skipped_at' => '2026-07-02 10:00:00', 'skip_reason' => 'Sakit']);
        HealthRecord::factory()->for($animal)->scheduled('2026-12-01')->create();
        HealthRecord::factory()->for($animal)->scheduled('2026-12-30')->create();
        HealthRecord::factory()->for($animal)->done()->create();

        $this->actingAs(User::factory()->owner()->create())->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.health.scheduled', 4)
            ->assertJsonPath('data.health.on_time', 1)
            ->assertJsonPath('data.health.late', 1)
            ->assertJsonPath('data.health.skipped', 1)
            ->assertJsonPath('data.health.overdue', 1)
            ->assertJsonPath('data.health.compliance_percent', 50);
    }

    public function test_health_compliance_is_null_when_nothing_was_scheduled(): void
    {
        $this->actingAs(User::factory()->owner()->create())->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.health.scheduled', 0)
            ->assertJsonPath('data.health.compliance_percent', null);
    }

    public function test_report_contains_the_current_stock(): void
    {
        Animal::factory()->cow()->available()->count(2)->create();

        $this->actingAs(User::factory()->owner()->create())->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.stock.total_active', 2);
    }
}
