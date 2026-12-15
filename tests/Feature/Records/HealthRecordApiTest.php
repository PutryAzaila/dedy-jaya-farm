<?php

namespace Tests\Feature\Records;

use App\Enums\HealthCategory;
use App\Models\Animal;
use App\Models\HealthRecord;
use PHPUnit\Framework\Attributes\DataProvider;

class HealthRecordApiTest extends RecordsTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-14 09:00:00');
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function donePayload(array $override = []): array
    {
        return array_merge([
            'type' => 'done',
            'category' => 'vaccination',
            'title' => 'Vaksin PMK',
            'performed_at' => '2026-12-14',
        ], $override);
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function schedulePayload(array $override = []): array
    {
        return array_merge([
            'type' => 'scheduled',
            'category' => 'deworming',
            'title' => 'Obat cacing',
            'scheduled_for' => '2026-12-20',
        ], $override);
    }

    public function test_guests_cannot_access_health_records(): void
    {
        $animal = Animal::factory()->cow()->create();
        $record = HealthRecord::factory()->for($animal)->scheduled()->create();

        $this->getJson("/api/v1/animals/{$animal->id}/health-records")->assertUnauthorized();
        $this->postJson("/api/v1/animals/{$animal->id}/health-records", $this->donePayload())->assertUnauthorized();
        $this->patchJson("/api/v1/health-records/{$record->id}/complete")->assertUnauthorized();
        $this->patchJson("/api/v1/health-records/{$record->id}/skip", ['skip_reason' => 'x'])->assertUnauthorized();
        $this->deleteJson("/api/v1/health-records/{$record->id}")->assertUnauthorized();
    }

    public function test_list_puts_open_tasks_first_then_history_newest_first(): void
    {
        $animal = Animal::factory()->cow()->create();
        $later = HealthRecord::factory()->for($animal)->scheduled('2026-12-30')->create();
        $overdue = HealthRecord::factory()->for($animal)->scheduled('2026-12-10')->create();
        $old = HealthRecord::factory()->for($animal)->create(['performed_at' => '2026-10-01', 'scheduled_for' => null]);
        $recent = HealthRecord::factory()->for($animal)->create(['performed_at' => '2026-12-01', 'scheduled_for' => null, 'cost' => 75000]);
        $skipped = HealthRecord::factory()->for($animal)->create([
            'scheduled_for' => '2026-11-20', 'performed_at' => null, 'skipped_at' => '2026-11-21 08:00:00', 'skip_reason' => 'Sakit',
        ]);
        HealthRecord::factory()->for($animal)->create()->delete();
        HealthRecord::factory()->create();

        $this->actingAs($this->viewer())
            ->getJson("/api/v1/animals/{$animal->id}/health-records")
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0.id', $overdue->id)
            ->assertJsonPath('data.0.status.value', 'overdue')
            ->assertJsonPath('data.0.status.label', 'Terlambat')
            ->assertJsonPath('data.0.is_task', true)
            ->assertJsonPath('data.0.days_until_due', -4)
            ->assertJsonPath('data.1.id', $later->id)
            ->assertJsonPath('data.1.status.value', 'planned')
            ->assertJsonPath('data.2.id', $recent->id)
            ->assertJsonPath('data.2.status.value', 'done')
            ->assertJsonPath('data.2.date', '2026-12-01')
            ->assertJsonMissingPath('data.2.cost')
            ->assertJsonPath('data.3.id', $skipped->id)
            ->assertJsonPath('data.3.skip_reason', 'Sakit')
            ->assertJsonPath('data.4.id', $old->id)
            ->assertJsonPath('counts.open', 2)
            ->assertJsonPath('counts.overdue', 1)
            ->assertJsonPath('counts.history', 3)
            ->assertJsonPath('can', ['create' => false, 'update' => false, 'delete' => false, 'complete' => false]);
    }

    public function test_health_staff_see_the_private_cost(): void
    {
        $animal = Animal::factory()->cow()->create();
        HealthRecord::factory()->for($animal)->create(['cost' => 75000]);

        $this->actingAs($this->worker())
            ->getJson("/api/v1/animals/{$animal->id}/health-records")
            ->assertOk()
            ->assertJsonPath('data.0.cost', 75000)
            ->assertJsonPath('can', ['create' => true, 'update' => true, 'delete' => false, 'complete' => true]);
    }

    public function test_staff_without_animal_access_cannot_list(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs($this->userWith())->getJson("/api/v1/animals/{$animal->id}/health-records")->assertForbidden();
    }

    public function test_worker_records_a_treatment_that_was_done(): void
    {
        $worker = $this->worker();
        $animal = Animal::factory()->cow()->create(['name' => 'Bima']);

        $this->actingAs($worker)->postJson("/api/v1/animals/{$animal->id}/health-records", $this->donePayload([
            'description' => 'Suntik di leher',
            'product_or_dose' => '2 ml',
            'vet_name' => 'drh. Sari',
            'cost' => 50000,
            'is_public' => false,
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]))
            ->assertCreated()
            ->assertJsonPath('message', 'Vaksinasi "Vaksin PMK" untuk Bima tercatat.')
            ->assertJsonPath('data.category.value', 'vaccination')
            ->assertJsonPath('data.category.label', 'Vaksinasi')
            ->assertJsonPath('data.status.value', 'done')
            ->assertJsonPath('data.performed_at', '2026-12-14')
            ->assertJsonPath('data.scheduled_for', null)
            ->assertJsonPath('data.cost', 50000)
            ->assertJsonPath('data.is_public', false)
            ->assertJsonPath('data.youtube_embed_url', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
            ->assertJsonPath('data.created_by.name', $worker->name)
            ->assertJsonPath('next', null);

        $saved = $animal->healthRecords()->sole();
        $this->assertSame('Vaksin PMK', $saved->title);
        $this->assertSame('2026-12-14', $saved->performed_at->toDateString());
        $this->assertNull($saved->scheduled_for);
        $this->assertSame(50000, $saved->cost);
        $this->assertFalse($saved->is_public);
        $this->assertSame($worker->id, $saved->created_by);
    }

    public function test_records_are_public_by_default(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs($this->worker())
            ->postJson("/api/v1/animals/{$animal->id}/health-records", $this->donePayload())
            ->assertCreated()
            ->assertJsonPath('data.is_public', true);
    }

    public function test_recording_can_schedule_the_next_dose(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs($this->worker())
            ->postJson("/api/v1/animals/{$animal->id}/health-records", $this->donePayload([
                'is_public' => false,
                'next_scheduled_for' => '2027-06-14',
            ]))
            ->assertCreated()
            ->assertJsonPath('next.scheduled_for', '2027-06-14')
            ->assertJsonPath('next.title', 'Vaksin PMK')
            ->assertJsonPath('next.status.value', 'planned')
            ->assertJsonPath('next.is_public', false)
            ->assertJsonPath('message', 'Vaksinasi "Vaksin PMK" untuk '.$animal->display_name.' tercatat. Jadwal berikutnya: 14 Juni 2027.');

        $this->assertSame(2, $animal->healthRecords()->count());
    }

    public function test_worker_schedules_a_future_task(): void
    {
        $animal = Animal::factory()->goat()->create(['name' => 'Kumbang']);

        $this->actingAs($this->worker())
            ->postJson("/api/v1/animals/{$animal->id}/health-records", $this->schedulePayload())
            ->assertCreated()
            ->assertJsonPath('message', 'Jadwal "Obat cacing" untuk Kumbang pada 20 Desember 2026 dibuat.')
            ->assertJsonPath('data.status.value', 'planned')
            ->assertJsonPath('data.scheduled_for', '2026-12-20')
            ->assertJsonPath('data.performed_at', null)
            ->assertJsonPath('data.days_until_due', 6);
    }

    public function test_a_task_scheduled_for_today_is_due(): void
    {
        $animal = Animal::factory()->goat()->create();

        $this->actingAs($this->worker())
            ->postJson("/api/v1/animals/{$animal->id}/health-records", $this->schedulePayload(['scheduled_for' => '2026-12-14']))
            ->assertCreated()
            ->assertJsonPath('data.status.value', 'due');
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidRecords(): array
    {
        return [
            'missing type' => [['type' => null], 'type', 'Pilih: sudah dilakukan atau dijadwalkan.'],
            'unknown type' => [['type' => 'nanti'], 'type', 'Pilih: sudah dilakukan atau dijadwalkan.'],
            'missing category' => [['category' => null], 'category', 'Pilih jenis catatan kesehatan.'],
            'unknown category' => [['category' => 'pijat'], 'category', 'Pilih jenis catatan kesehatan.'],
            'missing title' => [['title' => ''], 'title', 'Isi nama kegiatan, contoh: Vaksin PMK.'],
            'title too long' => [['title' => str_repeat('a', 151)], 'title', 'Nama kegiatan paling banyak 150 huruf.'],
            'description too long' => [['description' => str_repeat('a', 3001)], 'description', 'Keterangan paling banyak 3000 huruf.'],
            'missing performed date' => [['performed_at' => null], 'performed_at', 'Isi tanggal kegiatan dilakukan.'],
            'future performed date' => [['performed_at' => '2026-12-15'], 'performed_at', 'Tanggal dilakukan tidak boleh setelah hari ini. Untuk rencana, pilih "Jadwalkan".'],
            'schedule date on a done record' => [['scheduled_for' => '2026-12-20'], 'scheduled_for', 'Tanggal jadwal hanya diisi untuk kegiatan yang dijadwalkan.'],
            'negative cost' => [['cost' => -1], 'cost', 'Biaya tidak boleh kurang dari 0.'],
            'cost not a number' => [['cost' => 'gratis'], 'cost', 'Biaya harus berupa angka rupiah.'],
            'next dose in the past' => [['next_scheduled_for' => '2026-12-13'], 'next_scheduled_for', 'Jadwal berikutnya harus setelah hari ini.'],
            'bad youtube' => [['youtube_url' => 'https://example.com/v'], 'youtube_url', 'Masukkan tautan video YouTube yang valid.'],
            'product too long' => [['product_or_dose' => str_repeat('a', 151)], 'product_or_dose', 'Obat / dosis paling banyak 150 huruf.'],
            'vet too long' => [['vet_name' => str_repeat('a', 101)], 'vet_name', 'Nama petugas paling banyak 100 huruf.'],
        ];
    }

    /**
     * @param  array<string, mixed>  $override
     */
    #[DataProvider('invalidRecords')]
    public function test_invalid_done_records_are_rejected(array $override, string $field, string $message): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs($this->worker())
            ->postJson("/api/v1/animals/{$animal->id}/health-records", $this->donePayload($override))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field => $message]);
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidSchedules(): array
    {
        return [
            'missing schedule date' => [['scheduled_for' => null], 'scheduled_for', 'Isi tanggal jadwal.'],
            'schedule date in the past' => [['scheduled_for' => '2026-12-13'], 'scheduled_for', 'Tanggal jadwal tidak boleh sebelum hari ini.'],
            'performed date on a schedule' => [['performed_at' => '2026-12-14'], 'performed_at', 'Tanggal dilakukan hanya diisi untuk kegiatan yang sudah dilakukan.'],
            'next dose on a schedule' => [['next_scheduled_for' => '2027-01-01'], 'next_scheduled_for', 'Jadwal berikutnya hanya bisa diisi saat mencatat kegiatan yang sudah dilakukan.'],
        ];
    }

    /**
     * @param  array<string, mixed>  $override
     */
    #[DataProvider('invalidSchedules')]
    public function test_invalid_schedules_are_rejected(array $override, string $field, string $message): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->actingAs($this->worker())
            ->postJson("/api/v1/animals/{$animal->id}/health-records", $this->schedulePayload($override))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field => $message]);
    }

    public function test_staff_without_health_permission_cannot_write(): void
    {
        $animal = Animal::factory()->cow()->create();
        $task = HealthRecord::factory()->for($animal)->scheduled()->create();
        $viewer = $this->viewer();

        $this->actingAs($viewer)->postJson("/api/v1/animals/{$animal->id}/health-records", $this->donePayload())->assertForbidden();
        $this->actingAs($viewer)->patchJson("/api/v1/health-records/{$task->id}", ['category' => 'care', 'title' => 'x'])->assertForbidden();
        $this->actingAs($viewer)->patchJson("/api/v1/health-records/{$task->id}/complete")->assertForbidden();
        $this->actingAs($viewer)->patchJson("/api/v1/health-records/{$task->id}/skip", ['skip_reason' => 'x'])->assertForbidden();
        $this->actingAs($viewer)->patchJson("/api/v1/health-records/{$task->id}/reopen")->assertForbidden();
        $this->actingAs($viewer)->deleteJson("/api/v1/health-records/{$task->id}")->assertForbidden();
        $trashed = HealthRecord::factory()->for($animal)->create();
        $trashed->delete();
        $this->actingAs($viewer)->postJson("/api/v1/health-records/{$trashed->id}/restore")->assertForbidden();

        $this->assertSame(2, HealthRecord::withTrashed()->count());
        $this->assertSoftDeleted($trashed);
        $fresh = $task->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame($task->title, $fresh->title);
        $this->assertNull($fresh->performed_at);
        $this->assertNull($fresh->skipped_at);
    }

    public function test_sold_or_archived_animals_cannot_get_new_records(): void
    {
        $worker = $this->worker();

        foreach ([Animal::factory()->cow()->sold()->create(), Animal::factory()->goat()->archived()->create()] as $animal) {
            $this->actingAs($worker)
                ->postJson("/api/v1/animals/{$animal->id}/health-records", $this->donePayload())
                ->assertUnprocessable()
                ->assertJsonValidationErrors('animal');
        }
    }

    public function test_completing_a_task_records_when_it_was_done(): void
    {
        $task = HealthRecord::factory()->for(Animal::factory()->cow()->state(['name' => 'Bima']))
            ->scheduled('2026-12-12')->vaccination()->create();

        $this->actingAs($this->worker())
            ->patchJson("/api/v1/health-records/{$task->id}/complete", [
                'product_or_dose' => '2 ml',
                'vet_name' => 'drh. Budi',
                'cost' => 40000,
            ])
            ->assertOk()
            ->assertJsonPath('message', '"Vaksin PMK" untuk Bima ditandai selesai.')
            ->assertJsonPath('data.status.value', 'done')
            ->assertJsonPath('data.performed_at', '2026-12-14')
            ->assertJsonPath('data.scheduled_for', '2026-12-12')
            ->assertJsonPath('data.product_or_dose', '2 ml')
            ->assertJsonPath('data.cost', 40000);
    }

    public function test_completing_a_task_with_a_date_and_a_next_schedule(): void
    {
        $task = HealthRecord::factory()->scheduled('2026-12-12')->create(['title' => 'Obat cacing', 'category' => HealthCategory::Deworming]);

        $this->actingAs($this->worker())
            ->patchJson("/api/v1/health-records/{$task->id}/complete", [
                'performed_at' => '2026-12-13',
                'next_scheduled_for' => '2027-03-13',
            ])
            ->assertOk()
            ->assertJsonPath('data.performed_at', '2026-12-13')
            ->assertJsonPath('next.scheduled_for', '2027-03-13')
            ->assertJsonPath('next.category.value', 'deworming');
    }

    public function test_completion_date_cannot_be_in_the_future(): void
    {
        $task = HealthRecord::factory()->scheduled('2026-12-12')->create();

        $this->actingAs($this->worker())
            ->patchJson("/api/v1/health-records/{$task->id}/complete", ['performed_at' => '2026-12-20'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('performed_at');
    }

    public function test_only_open_tasks_can_be_completed_or_skipped(): void
    {
        $done = HealthRecord::factory()->create();
        $skipped = HealthRecord::factory()->skipped()->create();
        $worker = $this->worker();

        foreach ([$done, $skipped] as $record) {
            $this->actingAs($worker)->patchJson("/api/v1/health-records/{$record->id}/complete")
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['task' => 'Jadwal ini sudah tidak menunggu lagi (sudah selesai atau dilewati).']);
            $this->actingAs($worker)->patchJson("/api/v1/health-records/{$record->id}/skip", ['skip_reason' => 'Lupa'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('task');
        }
    }

    public function test_skipping_a_task_needs_a_reason(): void
    {
        $task = HealthRecord::factory()->scheduled('2026-12-12')->create(['title' => 'Potong kuku']);
        $worker = $this->worker();

        $this->actingAs($worker)->patchJson("/api/v1/health-records/{$task->id}/skip", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['skip_reason' => 'Tulis alasan singkat kenapa jadwal ini dilewati.']);

        $this->actingAs($worker)->patchJson("/api/v1/health-records/{$task->id}/skip", ['skip_reason' => 'Ternak sedang sakit'])
            ->assertOk()
            ->assertJsonPath('message', 'Jadwal "Potong kuku" dilewati.')
            ->assertJsonPath('data.status.value', 'skipped')
            ->assertJsonPath('data.skip_reason', 'Ternak sedang sakit');

        $this->assertNotNull($task->fresh()->skipped_at);
    }

    public function test_reopen_undoes_completion_or_skip(): void
    {
        $skipped = HealthRecord::factory()->skipped()->create();
        $completed = HealthRecord::factory()->create(['scheduled_for' => '2026-12-12', 'performed_at' => '2026-12-14']);
        $worker = $this->worker();

        $this->actingAs($worker)->patchJson("/api/v1/health-records/{$skipped->id}/reopen")
            ->assertOk()
            ->assertJsonPath('data.status.value', 'overdue')
            ->assertJsonPath('data.skip_reason', null);

        $this->actingAs($worker)->patchJson("/api/v1/health-records/{$completed->id}/reopen")
            ->assertOk()
            ->assertJsonPath('message', 'Jadwal dibuka lagi.')
            ->assertJsonPath('data.performed_at', null)
            ->assertJsonPath('data.status.value', 'overdue');
    }

    public function test_reopen_refuses_history_entries_and_open_tasks(): void
    {
        $history = HealthRecord::factory()->create(['scheduled_for' => null]);
        $open = HealthRecord::factory()->scheduled()->create();
        $worker = $this->worker();

        $this->actingAs($worker)->patchJson("/api/v1/health-records/{$history->id}/reopen")
            ->assertUnprocessable()->assertJsonValidationErrors('task');
        $this->actingAs($worker)->patchJson("/api/v1/health-records/{$open->id}/reopen")
            ->assertUnprocessable()->assertJsonValidationErrors('task');
    }

    public function test_editing_a_done_record(): void
    {
        $record = HealthRecord::factory()->create(['scheduled_for' => null, 'performed_at' => '2026-12-01', 'title' => 'Vaksin']);

        $this->actingAs($this->worker())
            ->patchJson("/api/v1/health-records/{$record->id}", [
                'category' => 'medication',
                'title' => 'Obat luka',
                'performed_at' => '2026-12-02',
                'cost' => null,
                'is_public' => false,
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Catatan kesehatan diperbarui.')
            ->assertJsonPath('data.title', 'Obat luka')
            ->assertJsonPath('data.category.value', 'medication')
            ->assertJsonPath('data.performed_at', '2026-12-02')
            ->assertJsonPath('data.is_public', false);
    }

    public function test_editing_rejects_dates_that_do_not_fit_the_record(): void
    {
        $done = HealthRecord::factory()->create(['scheduled_for' => null]);
        $open = HealthRecord::factory()->scheduled('2026-12-20')->create();
        $worker = $this->worker();

        $this->actingAs($worker)->patchJson("/api/v1/health-records/{$done->id}", ['category' => 'care', 'title' => 'x', 'scheduled_for' => '2026-12-30'])
            ->assertUnprocessable()->assertJsonValidationErrors('scheduled_for');
        $this->actingAs($worker)->patchJson("/api/v1/health-records/{$open->id}", ['category' => 'care', 'title' => 'x', 'performed_at' => '2026-12-14'])
            ->assertUnprocessable()->assertJsonValidationErrors('performed_at');
        $this->actingAs($worker)->patchJson("/api/v1/health-records/{$open->id}", ['category' => 'care', 'title' => 'x', 'scheduled_for' => '2026-12-01'])
            ->assertUnprocessable()->assertJsonValidationErrors('scheduled_for');
    }

    public function test_rescheduling_an_open_task(): void
    {
        $open = HealthRecord::factory()->scheduled('2026-12-10')->create();

        $this->actingAs($this->worker())
            ->patchJson("/api/v1/health-records/{$open->id}", ['category' => 'care', 'title' => 'Mandi', 'scheduled_for' => '2026-12-21'])
            ->assertOk()
            ->assertJsonPath('data.scheduled_for', '2026-12-21')
            ->assertJsonPath('data.status.value', 'planned');
    }

    public function test_delete_can_be_undone(): void
    {
        $record = HealthRecord::factory()->create(['title' => 'Vitamin B']);
        $worker = $this->recordKeeper();

        $this->actingAs($worker)->deleteJson("/api/v1/health-records/{$record->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Catatan "Vitamin B" dihapus.');
        $this->assertSoftDeleted($record);

        $this->actingAs($worker)->patchJson("/api/v1/health-records/{$record->id}/complete")->assertNotFound();

        $this->actingAs($worker)->postJson("/api/v1/health-records/{$record->id}/restore")
            ->assertOk()
            ->assertJsonPath('message', 'Catatan "Vitamin B" dikembalikan.');
        $this->assertNotSoftDeleted($record);
    }

    public function test_records_of_animals_in_the_trash_are_not_found(): void
    {
        $animal = Animal::factory()->cow()->create();
        $task = HealthRecord::factory()->for($animal)->scheduled()->create();
        $animal->delete();
        $worker = $this->worker();

        $this->actingAs($worker)->getJson("/api/v1/animals/{$animal->id}/health-records")->assertNotFound();
        $this->actingAs($worker)->patchJson("/api/v1/health-records/{$task->id}/complete")->assertNotFound();
        $this->actingAs($worker)->deleteJson("/api/v1/health-records/{$task->id}")->assertNotFound();
    }

    public function test_completing_a_task_of_a_sold_animal_cannot_schedule_a_follow_up(): void
    {
        $animal = Animal::factory()->cow()->sold()->create();
        $task = HealthRecord::factory()->for($animal)->scheduled('2026-12-12')->create();
        $worker = $this->worker();

        $this->actingAs($worker)
            ->patchJson("/api/v1/health-records/{$task->id}/complete", ['next_scheduled_for' => '2027-03-13'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['next_scheduled_for' => 'Ternak ini sudah terjual, jadi tidak bisa dicatat lagi. Kosongkan jadwal berikutnya.']);

        $this->assertNull($task->fresh()->performed_at);
        $this->assertSame(1, HealthRecord::query()->count());

        $this->actingAs($worker)
            ->patchJson("/api/v1/health-records/{$task->id}/complete")
            ->assertOk()
            ->assertJsonPath('data.status.value', 'done')
            ->assertJsonPath('next', null);
    }

    public function test_owner_can_record_and_complete_health_tasks(): void
    {
        $animal = Animal::factory()->goat()->create();
        $owner = $this->owner();

        $id = $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/health-records", $this->schedulePayload())
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($owner)->patchJson("/api/v1/health-records/{$id}/complete", ['cost' => 25000])
            ->assertOk()
            ->assertJsonPath('data.cost', 25000);
    }

    public function test_restoring_a_record_that_was_not_deleted_is_not_found(): void
    {
        $record = HealthRecord::factory()->create();

        $this->actingAs($this->worker())->postJson("/api/v1/health-records/{$record->id}/restore")->assertNotFound();
    }

    public function test_skip_reason_has_a_maximum_length(): void
    {
        $task = HealthRecord::factory()->scheduled('2026-12-12')->create();

        $this->actingAs($this->worker())
            ->patchJson("/api/v1/health-records/{$task->id}/skip", ['skip_reason' => str_repeat('a', 256)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['skip_reason' => 'Alasan paling banyak 255 huruf.']);
    }

    public function test_an_overdue_task_can_be_renamed_without_moving_its_date(): void
    {
        $overdue = HealthRecord::factory()->scheduled('2026-12-10')->create(['title' => 'Vaksin']);

        $this->actingAs($this->worker())
            ->patchJson("/api/v1/health-records/{$overdue->id}", ['category' => 'vaccination', 'title' => 'Vaksin PMK', 'scheduled_for' => '2026-12-10'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Vaksin PMK')
            ->assertJsonPath('data.scheduled_for', '2026-12-10')
            ->assertJsonPath('data.status.value', 'overdue');

        $this->actingAs($this->worker())
            ->patchJson("/api/v1/health-records/{$overdue->id}", ['category' => 'vaccination', 'title' => 'Vaksin PMK', 'scheduled_for' => '2026-12-11'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['scheduled_for' => 'Tanggal jadwal tidak boleh sebelum hari ini.']);
    }
}
