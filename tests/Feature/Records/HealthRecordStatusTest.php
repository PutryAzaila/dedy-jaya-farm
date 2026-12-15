<?php

namespace Tests\Feature\Records;

use App\Enums\HealthTaskStatus;
use App\Models\HealthRecord;

class HealthRecordStatusTest extends RecordsTestCase
{
    public function test_task_status_follows_changes_on_the_same_instance(): void
    {
        $this->travelTo('2026-12-14 09:00:00');
        $task = HealthRecord::factory()->scheduled('2026-12-10')->create();

        $this->assertSame(HealthTaskStatus::Overdue, $task->task_status);

        $task->update(['performed_at' => '2026-12-14']);

        $this->assertSame(HealthTaskStatus::Done, $task->task_status);
    }
}
