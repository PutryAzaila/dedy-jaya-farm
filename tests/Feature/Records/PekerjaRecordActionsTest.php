<?php

namespace Tests\Feature\Records;

use App\Models\Animal;
use App\Models\HealthRecord;
use App\Models\WeightRecord;

/**
 * The seeded Pekerja role against every record action: record and fix weights and health,
 * complete/skip/reopen tasks, but never delete or restore.
 */
class PekerjaRecordActionsTest extends RecordsTestCase
{
    public function test_pekerja_records_and_edits_weights_but_cannot_delete_or_restore(): void
    {
        $this->travelTo('2026-12-14 09:00:00');
        $worker = $this->worker();
        $animal = Animal::factory()->cow()->create();

        $this->actingAs($worker)->getJson("/api/v1/animals/{$animal->id}/weights")->assertOk();
        $id = $this->actingAs($worker)->postJson("/api/v1/animals/{$animal->id}/weights", ['weighed_at' => '2026-12-14', 'weight_kg' => 320])->assertCreated()->json('data.id');
        $this->actingAs($worker)->patchJson("/api/v1/weights/{$id}", ['weighed_at' => '2026-12-14', 'weight_kg' => 321])->assertOk();
        $this->actingAs($worker)->deleteJson("/api/v1/weights/{$id}")->assertForbidden();

        $this->assertEquals(321, WeightRecord::query()->findOrFail($id)->weight_kg);

        $trashed = WeightRecord::factory()->for($animal)->create(['weighed_at' => '2026-12-01']);
        $trashed->delete();
        $this->actingAs($worker)->postJson("/api/v1/weights/{$trashed->id}/restore")->assertForbidden();
        $this->assertSoftDeleted($trashed);
    }

    public function test_pekerja_records_completes_skips_and_reopens_health_tasks_but_cannot_delete(): void
    {
        $this->travelTo('2026-12-14 09:00:00');
        $worker = $this->worker();
        $animal = Animal::factory()->goat()->create();

        $this->actingAs($worker)->getJson("/api/v1/animals/{$animal->id}/health-records")->assertOk();
        $this->actingAs($worker)->postJson("/api/v1/animals/{$animal->id}/health-records", ['type' => 'done', 'category' => 'vitamin', 'title' => 'Vitamin B', 'performed_at' => '2026-12-14'])->assertCreated();

        $task = HealthRecord::factory()->for($animal)->scheduled('2026-12-14')->create();
        $this->actingAs($worker)->patchJson("/api/v1/health-records/{$task->id}", ['category' => 'care', 'title' => 'Potong kuku'])->assertOk();
        $this->actingAs($worker)->patchJson("/api/v1/health-records/{$task->id}/complete")->assertOk();
        $this->actingAs($worker)->patchJson("/api/v1/health-records/{$task->id}/reopen")->assertOk();
        $this->actingAs($worker)->patchJson("/api/v1/health-records/{$task->id}/skip", ['skip_reason' => 'Hujan'])->assertOk();
        $this->actingAs($worker)->deleteJson("/api/v1/health-records/{$task->id}")->assertForbidden();

        $this->assertSame('Potong kuku', $task->fresh()->title);
        $this->assertSame('Hujan', $task->fresh()->skip_reason);
        $this->assertNotSoftDeleted($task);
    }
}
