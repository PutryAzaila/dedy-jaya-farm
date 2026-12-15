<?php

namespace Tests\Feature\Dashboard;

use App\Enums\AnimalStatus;
use App\Models\Animal;
use App\Models\Booking;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardStatsApiTest extends TestCase
{
    use RefreshDatabase;

    private const string URL = '/api/v1/dashboard/stats';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-14 08:00:00'));
    }

    public function test_guest_receives_401(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
    }

    public function test_user_without_dashboard_permission_receives_403(): void
    {
        $this->actingAs(User::factory()->create())->getJson(self::URL)->assertForbidden();
    }

    public function test_stock_is_counted_per_species_and_status(): void
    {
        Animal::factory()->cow()->available()->count(3)->create();
        Animal::factory()->cow()->booked()->create();
        Animal::factory()->goat()->available()->count(2)->create();
        Animal::factory()->goat()->sold()->create();
        Animal::factory()->cow()->archived()->create();
        Animal::factory()->cow()->available()->create()->delete();

        $response = $this->actingAs(User::factory()->worker()->create())->getJson(self::URL)->assertOk();

        $response->assertJsonPath('data.stock.total_active', 6)
            ->assertJsonPath('data.stock.by_species.0.species.value', 'cow')
            ->assertJsonPath('data.stock.by_species.0.available', 3)
            ->assertJsonPath('data.stock.by_species.0.booked', 1)
            ->assertJsonPath('data.stock.by_species.0.total', 4)
            ->assertJsonPath('data.stock.by_species.1.species.value', 'goat')
            ->assertJsonPath('data.stock.by_species.1.available', 2)
            ->assertJsonPath('data.stock.by_species.1.booked', 0)
            ->assertJsonPath('data.stock.by_status.*.status.value', ['available', 'booked', 'sold', 'archived'])
            ->assertJsonPath('data.stock.by_status.*.count', [5, 1, 1, 1])
            ->assertJsonPath('data.stock.by_status.0.status.label', AnimalStatus::Available->label());
    }

    public function test_worker_never_receives_finance_figures(): void
    {
        Sale::factory()->create(['sold_at' => '2026-12-01', 'sale_amount' => 25_000_000]);

        $response = $this->actingAs(User::factory()->worker()->create())->getJson(self::URL)->assertOk();

        $response->assertJsonPath('data.finance', null);
        $this->assertStringNotContainsString('25000000', $response->getContent());
    }

    public function test_owner_receives_six_month_revenue_with_indonesian_labels(): void
    {
        Sale::factory()->create(['sold_at' => '2026-12-02 10:00:00', 'sale_amount' => 25_000_000]);
        Sale::factory()->create(['sold_at' => '2026-12-10 10:00:00', 'sale_amount' => 5_000_000]);
        Sale::factory()->create(['sold_at' => '2026-07-01 09:00:00', 'sale_amount' => 3_000_000]);
        Sale::factory()->create(['sold_at' => '2026-06-30 09:00:00', 'sale_amount' => 99_000_000]);

        $response = $this->actingAs(User::factory()->owner()->create())->getJson(self::URL)->assertOk();

        $response->assertJsonCount(6, 'data.finance.revenue_by_month')
            ->assertJsonPath('data.finance.revenue_by_month.*.month', ['2026-07', '2026-08', '2026-09', '2026-10', '2026-11', '2026-12'])
            ->assertJsonPath('data.finance.revenue_by_month.*.label', ['Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'])
            ->assertJsonPath('data.finance.revenue_by_month.*.total', [3_000_000, 0, 0, 0, 0, 30_000_000])
            ->assertJsonPath('data.finance.revenue_by_month.5.count', 2)
            ->assertJsonPath('data.finance.revenue_total', 33_000_000)
            ->assertJsonPath('data.finance.sales_count', 3)
            ->assertJsonPath('data.finance.this_month.total', 30_000_000)
            ->assertJsonPath('data.finance.this_month.count', 2);
    }

    public function test_active_down_payment_only_counts_open_bookings(): void
    {
        Booking::factory()->for(Animal::factory()->state(['status' => AnimalStatus::Booked]))->create(['down_payment' => 1_500_000]);
        Booking::factory()->for(Animal::factory()->state(['status' => AnimalStatus::Booked]))->expired()->create(['down_payment' => 500_000]);
        Booking::factory()->cancelled()->create(['down_payment' => 9_000_000]);
        Booking::factory()->converted()->create(['down_payment' => 7_000_000]);

        $this->actingAs(User::factory()->owner()->create())->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.finance.active_down_payment_total', 2_000_000)
            ->assertJsonPath('data.finance.active_bookings_count', 2);
    }

    public function test_activity_counts_records_of_this_month(): void
    {
        $animal = Animal::factory()->available()->create();
        $animal->weightRecords()->create(['weighed_at' => '2026-12-03', 'weight_kg' => 300]);
        $animal->weightRecords()->create(['weighed_at' => '2026-11-03', 'weight_kg' => 290]);

        $this->actingAs(User::factory()->worker()->create())->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.activity.weights_this_month', 1);
    }
}
