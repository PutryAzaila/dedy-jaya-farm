<?php

namespace Tests\Feature\Dashboard;

use App\Enums\AnimalStatus;
use App\Models\Animal;
use App\Models\Booking;
use App\Models\BookingRequest;
use App\Models\Buyer;
use App\Models\HealthRecord;
use App\Models\QrTag;
use App\Models\User;
use App\Models\WeightRecord;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardTodayApiTest extends TestCase
{
    use RefreshDatabase;

    private const string URL = '/api/v1/dashboard/today';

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
        $this->actingAs(User::factory()->create())
            ->getJson(self::URL)
            ->assertForbidden();
    }

    public function test_greeting_and_date_follow_the_time_of_day(): void
    {
        $owner = User::factory()->owner()->create(['name' => 'Pak Dedy']);

        $this->actingAs($owner)->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.greeting', 'Selamat pagi')
            ->assertJsonPath('data.today', '2026-12-14')
            ->assertJsonPath('data.date_label', 'Senin, 14 Desember 2026');

        foreach (['11:30' => 'Selamat siang', '16:00' => 'Selamat sore', '19:30' => 'Selamat malam', '02:00' => 'Selamat malam'] as $time => $greeting) {
            $this->travelTo(Carbon::parse("2026-12-14 {$time}:00"));

            $this->actingAs($owner)->getJson(self::URL)->assertJsonPath('data.greeting', $greeting);
        }
    }

    public function test_health_tasks_are_grouped_into_overdue_today_and_this_week(): void
    {
        $animal = Animal::factory()->cow()->available()->create(['name' => 'Bima']);

        $overdue = HealthRecord::factory()->for($animal)->vaccination()->scheduled('2026-12-10')->create();
        $today = HealthRecord::factory()->for($animal)->scheduled('2026-12-14')->create(['title' => 'Obat cacing']);
        $thisWeek = HealthRecord::factory()->for($animal)->scheduled('2026-12-21')->create();
        HealthRecord::factory()->for($animal)->scheduled('2026-12-22')->create();
        HealthRecord::factory()->for($animal)->done()->create();
        HealthRecord::factory()->for($animal)->skipped()->create();

        $response = $this->actingAs(User::factory()->worker()->create())->getJson(self::URL)->assertOk();

        $response->assertJsonPath('data.health_tasks.counts', ['overdue' => 1, 'today' => 1, 'this_week' => 1])
            ->assertJsonPath('data.health_tasks.overdue.0.id', $overdue->id)
            ->assertJsonPath('data.health_tasks.overdue.0.days_late', 4)
            ->assertJsonPath('data.health_tasks.overdue.0.title', 'Vaksin PMK')
            ->assertJsonPath('data.health_tasks.overdue.0.animal.display_name', 'Bima')
            ->assertJsonPath('data.health_tasks.overdue.0.animal.admin_url', url("/dashboard/ternak/{$animal->id}"))
            ->assertJsonPath('data.health_tasks.today.0.id', $today->id)
            ->assertJsonPath('data.health_tasks.today.0.title', 'Obat cacing')
            ->assertJsonPath('data.health_tasks.this_week.0.id', $thisWeek->id)
            ->assertJsonPath('data.health_tasks.this_week.0.scheduled_for', '2026-12-21');
    }

    public function test_health_tasks_of_sold_archived_or_deleted_animals_are_ignored(): void
    {
        foreach ([Animal::factory()->sold()->create(), Animal::factory()->archived()->create()] as $animal) {
            HealthRecord::factory()->for($animal)->scheduled('2026-12-12')->create();
        }

        $deleted = Animal::factory()->create();
        HealthRecord::factory()->for($deleted)->scheduled('2026-12-12')->create();
        $deleted->delete();

        $this->actingAs(User::factory()->worker()->create())->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.health_tasks.counts', ['overdue' => 0, 'today' => 0, 'this_week' => 0])
            ->assertJsonCount(0, 'data.health_tasks.overdue');
    }

    public function test_booked_animals_still_get_health_tasks(): void
    {
        HealthRecord::factory()->for(Animal::factory()->booked()->create())->scheduled('2026-12-14')->create();

        $this->actingAs(User::factory()->worker()->create())->getJson(self::URL)
            ->assertJsonPath('data.health_tasks.counts.today', 1);
    }

    public function test_animals_not_weighed_for_more_than_thirty_days_are_listed_oldest_first(): void
    {
        $stale = Animal::factory()->available()->create(['name' => 'Lama']);
        WeightRecord::factory()->for($stale)->create(['weighed_at' => '2026-11-13']);
        WeightRecord::factory()->for($stale)->create(['weighed_at' => '2026-10-01']);

        $fresh = Animal::factory()->available()->create();
        WeightRecord::factory()->for($fresh)->create(['weighed_at' => '2026-11-14']);

        $never = Animal::factory()->booked()->create(['name' => 'Baru', 'arrived_at' => '2026-12-01']);

        $sold = Animal::factory()->sold()->create();
        WeightRecord::factory()->for($sold)->create(['weighed_at' => '2026-01-01']);

        $response = $this->actingAs(User::factory()->worker()->create())->getJson(self::URL)->assertOk();

        $response->assertJsonPath('data.not_weighed.count', 2)
            ->assertJsonPath('data.not_weighed.threshold_days', 30)
            ->assertJsonPath('data.not_weighed.items.0.animal.id', $never->id)
            ->assertJsonPath('data.not_weighed.items.0.last_weighed_at', null)
            ->assertJsonPath('data.not_weighed.items.0.days_since', null)
            ->assertJsonPath('data.not_weighed.items.1.animal.id', $stale->id)
            ->assertJsonPath('data.not_weighed.items.1.last_weighed_at', '2026-11-13')
            ->assertJsonPath('data.not_weighed.items.1.days_since', 31);
    }

    public function test_worker_does_not_receive_booking_or_onboarding_sections(): void
    {
        BookingRequest::factory()->create();

        $this->actingAs(User::factory()->worker()->create())->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.expiring_bookings', null)
            ->assertJsonPath('data.booking_requests', null)
            ->assertJsonPath('data.onboarding', null);
    }

    public function test_bookings_expiring_within_two_days_or_already_expired_are_listed(): void
    {
        $expired = Booking::factory()->for(Animal::factory()->state(['status' => AnimalStatus::Booked]))
            ->for(Buyer::factory()->state(['name' => 'Pak Harun']))
            ->create(['expires_at' => '2026-12-12', 'down_payment' => 2_000_000]);
        $soon = Booking::factory()->for(Animal::factory()->state(['status' => AnimalStatus::Booked]))->create(['expires_at' => '2026-12-16']);
        Booking::factory()->for(Animal::factory()->state(['status' => AnimalStatus::Booked]))->create(['expires_at' => '2026-12-17']);
        Booking::factory()->create(['expires_at' => null]);
        Booking::factory()->cancelled()->create(['expires_at' => '2026-12-13']);
        Booking::factory()->converted()->create(['expires_at' => '2026-12-13']);

        $this->actingAs(User::factory()->owner()->create())->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.expiring_bookings.count', 2)
            ->assertJsonPath('data.expiring_bookings.items.0.id', $expired->id)
            ->assertJsonPath('data.expiring_bookings.items.0.is_expired', true)
            ->assertJsonPath('data.expiring_bookings.items.0.days_left', -2)
            ->assertJsonPath('data.expiring_bookings.items.0.buyer_name', 'Pak Harun')
            ->assertJsonPath('data.expiring_bookings.items.0.down_payment', 2_000_000)
            ->assertJsonPath('data.expiring_bookings.items.1.id', $soon->id)
            ->assertJsonPath('data.expiring_bookings.items.1.is_expired', false)
            ->assertJsonPath('data.expiring_bookings.items.1.days_left', 2);
    }

    public function test_pending_booking_requests_are_counted_and_listed_without_whatsapp_number(): void
    {
        $pending = BookingRequest::factory()
            ->for(Buyer::factory()->state(['name' => 'Bu Sri', 'whatsapp' => '6281200001111']))
            ->create(['message' => 'Untuk qurban']);
        BookingRequest::factory()->rejected()->create();

        $response = $this->actingAs(User::factory()->owner()->create())->getJson(self::URL)->assertOk();

        $response->assertJsonPath('data.booking_requests.pending_count', 1)
            ->assertJsonPath('data.booking_requests.items.0.id', $pending->id)
            ->assertJsonPath('data.booking_requests.items.0.buyer_name', 'Bu Sri')
            ->assertJsonPath('data.booking_requests.items.0.message', 'Untuk qurban');

        $this->assertStringNotContainsString('6281200001111', $response->getContent());
        $this->assertStringNotContainsString('081200001111', $response->getContent());
    }

    public function test_pending_requests_of_deleted_animals_are_left_out(): void
    {
        $deleted = Animal::factory()->available()->create();
        BookingRequest::factory()->for($deleted)->create();
        $deleted->delete();
        $kept = BookingRequest::factory()->create();

        $this->actingAs(User::factory()->owner()->create())->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.booking_requests.pending_count', 1)
            ->assertJsonCount(1, 'data.booking_requests.items')
            ->assertJsonPath('data.booking_requests.items.0.id', $kept->id);
    }

    public function test_health_tasks_never_include_the_private_cost(): void
    {
        HealthRecord::factory()->for(Animal::factory()->available()->create())
            ->scheduled('2026-12-14')
            ->create(['cost' => 987_654, 'vet_name' => 'drh. Rahasia']);

        $response = $this->actingAs(User::factory()->worker()->create())->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.health_tasks.counts.today', 1)
            ->assertJsonMissingPath('data.health_tasks.today.0.cost');

        $this->assertStringNotContainsString('987654', $response->getContent());
    }

    public function test_task_count_sums_every_visible_section_except_upcoming_tasks(): void
    {
        HealthRecord::factory()->for(Animal::factory()->available()->create())->scheduled('2026-12-11')->create();
        HealthRecord::factory()->for(Animal::factory()->available()->create())->scheduled('2026-12-18')->create();
        BookingRequest::factory()->create();

        $response = $this->actingAs(User::factory()->owner()->create())->getJson(self::URL)->assertOk();

        $this->assertSame(1, $response->json('data.health_tasks.counts.this_week'));

        $expected = $response->json('data.health_tasks.counts.overdue')
            + $response->json('data.health_tasks.counts.today')
            + $response->json('data.not_weighed.count')
            + $response->json('data.expiring_bookings.count')
            + $response->json('data.booking_requests.pending_count');

        $this->assertSame($expected, $response->json('data.task_count'));
        $this->assertGreaterThanOrEqual(2, $expected);
    }

    public function test_onboarding_checklist_starts_empty_for_a_new_farm(): void
    {
        $this->actingAs(User::factory()->owner()->create())->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.onboarding.completed', false)
            ->assertJsonPath('data.onboarding.done_count', 0)
            ->assertJsonPath('data.onboarding.total', 4)
            ->assertJsonPath('data.onboarding.steps.*.key', ['whatsapp', 'address', 'first_animal', 'first_qr'])
            ->assertJsonPath('data.onboarding.steps.*.done', [false, false, false, false]);
    }

    public function test_onboarding_checklist_is_completed_when_every_step_is_done(): void
    {
        app(SettingsService::class)->set(['whatsapp' => '081234567890', 'address' => 'Desa Sukamaju, Bogor']);
        QrTag::factory()->assigned(Animal::factory()->create())->create();

        $this->actingAs(User::factory()->owner()->create())->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('data.onboarding.completed', true)
            ->assertJsonPath('data.onboarding.done_count', 4)
            ->assertJsonPath('data.onboarding.steps.*.done', [true, true, true, true]);
    }
}
