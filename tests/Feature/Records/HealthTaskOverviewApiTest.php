<?php

namespace Tests\Feature\Records;

use App\Enums\PermissionKey;
use App\Models\Animal;
use App\Models\HealthRecord;
use PHPUnit\Framework\Attributes\DataProvider;

class HealthTaskOverviewApiTest extends RecordsTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-14 09:00:00');
    }

    public function test_guests_and_staff_without_health_permission_are_refused(): void
    {
        $this->getJson('/api/v1/health-tasks')->assertUnauthorized();
        $this->getJson('/api/v1/health-tasks/summary')->assertUnauthorized();

        $viewer = $this->userWith(PermissionKey::HomeView, PermissionKey::AnimalsView);
        $this->actingAs($viewer)->getJson('/api/v1/health-tasks')->assertForbidden();
        $this->actingAs($viewer)->getJson('/api/v1/health-tasks/summary')->assertForbidden();
    }

    /**
     * @return array<string, Animal>
     */
    private function seedTasks(): array
    {
        $cow = Animal::factory()->cow()->create(['tag_number' => 'S-001', 'name' => 'Bima']);
        $goat = Animal::factory()->goat()->booked()->create(['tag_number' => 'K-001', 'name' => 'Kumbang']);
        $sold = Animal::factory()->cow()->sold()->create();
        $trashed = Animal::factory()->cow()->create();

        HealthRecord::factory()->for($cow)->scheduled('2026-12-01')->create(['title' => 'Terlambat lama']);
        HealthRecord::factory()->for($goat)->scheduled('2026-12-13')->create(['title' => 'Terlambat kemarin']);
        HealthRecord::factory()->for($cow)->scheduled('2026-12-14')->create(['title' => 'Hari ini']);
        HealthRecord::factory()->for($goat)->scheduled('2026-12-15')->create(['title' => 'Besok']);
        HealthRecord::factory()->for($cow)->scheduled('2026-12-21')->create(['title' => 'Minggu ini']);
        HealthRecord::factory()->for($cow)->scheduled('2026-12-22')->create(['title' => 'Mendatang']);
        HealthRecord::factory()->for($cow)->create(['scheduled_for' => null, 'performed_at' => '2026-12-10', 'title' => 'Selesai baru']);
        HealthRecord::factory()->for($goat)->create(['scheduled_for' => '2026-12-05', 'performed_at' => null, 'skipped_at' => '2026-12-06 10:00:00', 'title' => 'Dilewati']);
        HealthRecord::factory()->for($cow)->create(['scheduled_for' => null, 'performed_at' => '2026-10-01', 'title' => 'Selesai lama']);

        HealthRecord::factory()->for($sold)->scheduled('2026-12-01')->create();
        HealthRecord::factory()->for($trashed)->scheduled('2026-12-01')->create();
        HealthRecord::factory()->for($cow)->scheduled('2026-12-02')->create()->delete();
        $trashed->delete();

        return ['cow' => $cow, 'goat' => $goat];
    }

    public function test_summary_counts_tasks_per_period_for_active_animals(): void
    {
        $this->seedTasks();

        $this->actingAs($this->worker())
            ->getJson('/api/v1/health-tasks/summary')
            ->assertOk()
            ->assertExactJson(['data' => [
                'overdue' => 2,
                'today' => 1,
                'week' => 2,
                'upcoming' => 1,
                'done' => 2,
            ]]);
    }

    public function test_overdue_tasks_are_listed_oldest_first_with_the_animal(): void
    {
        $animals = $this->seedTasks();

        $this->actingAs($this->worker())
            ->getJson('/api/v1/health-tasks?group=overdue')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'Terlambat lama')
            ->assertJsonPath('data.0.days_until_due', -13)
            ->assertJsonPath('data.0.animal.id', $animals['cow']->id)
            ->assertJsonPath('data.0.animal.display_name', 'Bima')
            ->assertJsonPath('data.0.animal.tag_number', 'S-001')
            ->assertJsonPath('data.0.animal.species.value', 'cow')
            ->assertJsonPath('data.1.title', 'Terlambat kemarin')
            ->assertJsonPath('meta.total', 2);
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function taskGroups(): array
    {
        return [
            'today' => ['today', ['Hari ini']],
            'this week' => ['week', ['Besok', 'Minggu ini']],
            'upcoming' => ['upcoming', ['Mendatang']],
            'done in the last 30 days, newest first' => ['done', ['Selesai baru', 'Dilewati']],
        ];
    }

    /**
     * @param  list<string>  $titles
     */
    #[DataProvider('taskGroups')]
    public function test_each_group_lists_the_right_tasks(string $group, array $titles): void
    {
        $this->seedTasks();

        $response = $this->actingAs($this->worker())->getJson("/api/v1/health-tasks?group={$group}")->assertOk();

        $this->assertSame($titles, array_column($response->json('data'), 'title'));
    }

    public function test_default_group_is_overdue(): void
    {
        $this->seedTasks();

        $response = $this->actingAs($this->worker())->getJson('/api/v1/health-tasks')->assertOk();

        $this->assertSame(['Terlambat lama', 'Terlambat kemarin'], array_column($response->json('data'), 'title'));
    }

    public function test_filter_by_species_and_search(): void
    {
        $this->seedTasks();
        $worker = $this->worker();

        $bySpecies = $this->actingAs($worker)->getJson('/api/v1/health-tasks?group=week&species=goat')->assertOk();
        $this->assertSame(['Besok'], array_column($bySpecies->json('data'), 'title'));

        $bySearch = $this->actingAs($worker)->getJson('/api/v1/health-tasks?group=overdue&q=bima')->assertOk();
        $this->assertSame(['Terlambat lama'], array_column($bySearch->json('data'), 'title'));

        $byTag = $this->actingAs($worker)->getJson('/api/v1/health-tasks?group=overdue&q=K-001')->assertOk();
        $this->assertSame(['Terlambat kemarin'], array_column($byTag->json('data'), 'title'));

        $summary = $this->actingAs($worker)->getJson('/api/v1/health-tasks/summary?species=goat')->assertOk();
        $summary->assertJsonPath('data.overdue', 1)->assertJsonPath('data.week', 1)->assertJsonPath('data.today', 0);
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $worker = $this->worker();

        $this->actingAs($worker)->getJson('/api/v1/health-tasks?group=kemarin')
            ->assertUnprocessable()->assertJsonValidationErrors('group');
        $this->actingAs($worker)->getJson('/api/v1/health-tasks?species=domba')
            ->assertUnprocessable()->assertJsonValidationErrors('species');
    }

    public function test_results_are_paginated(): void
    {
        $cow = Animal::factory()->cow()->create();
        HealthRecord::factory()->for($cow)->count(25)->scheduled('2026-12-01')->create();

        $this->actingAs($this->worker())
            ->getJson('/api/v1/health-tasks?group=overdue')
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.total', 25)
            ->assertJsonPath('meta.last_page', 2);
    }
}
