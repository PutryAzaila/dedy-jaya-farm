<?php

namespace Tests\Feature\Models;

use App\Enums\HealthTaskStatus;
use App\Models\HealthRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HealthRecordTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_status_is_derived_from_dates_relative_to_today(): void
    {
        $this->travelTo('2026-06-10 09:00:00');

        $this->assertSame(HealthTaskStatus::Done, HealthRecord::factory()->done()->create()->task_status);
        $this->assertSame(HealthTaskStatus::Overdue, HealthRecord::factory()->overdue()->create()->task_status);
        $this->assertSame(HealthTaskStatus::Due, HealthRecord::factory()->scheduled('2026-06-12')->create()->task_status);
        $this->assertSame(HealthTaskStatus::Planned, HealthRecord::factory()->scheduled('2026-06-20')->create()->task_status);
        $this->assertSame(HealthTaskStatus::Skipped, HealthRecord::factory()->skipped()->create()->task_status);
    }

    public function test_open_tasks_scope_excludes_performed_skipped_and_unscheduled_records(): void
    {
        $this->travelTo('2026-06-10');

        $overdue = HealthRecord::factory()->overdue()->create();
        $planned = HealthRecord::factory()->scheduled('2026-07-01')->create();
        HealthRecord::factory()->done()->create();
        HealthRecord::factory()->skipped()->create();

        $this->assertEqualsCanonicalizing(
            [$overdue->id, $planned->id],
            HealthRecord::query()->openTasks()->pluck('id')->all(),
        );
    }

    public function test_due_by_scope_returns_open_tasks_scheduled_up_to_the_date(): void
    {
        $this->travelTo('2026-06-10');

        $overdue = HealthRecord::factory()->overdue()->create();
        $soon = HealthRecord::factory()->scheduled('2026-06-13')->create();
        HealthRecord::factory()->scheduled('2026-06-30')->create();

        $this->assertEqualsCanonicalizing(
            [$overdue->id, $soon->id],
            HealthRecord::query()->dueBy(now()->addDays(3))->pluck('id')->all(),
        );
    }

    public function test_public_scope_hides_private_records(): void
    {
        $public = HealthRecord::factory()->done()->create(['is_public' => true]);
        HealthRecord::factory()->done()->create(['is_public' => false]);

        $this->assertSame([$public->id], HealthRecord::query()->publiclyVisible()->pluck('id')->all());
    }

    public function test_cost_is_hidden_from_serialization(): void
    {
        $record = HealthRecord::factory()->done()->create(['cost' => 150_000]);

        $this->assertArrayNotHasKey('cost', $record->toArray());
        $this->assertSame(150_000, $record->cost);
    }
}
