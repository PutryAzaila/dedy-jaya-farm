<?php

namespace Tests\Feature\Services\Records;

use App\Enums\HealthTaskGroup;
use App\Enums\Species;
use App\Exceptions\BusinessRuleException;
use App\Models\Animal;
use App\Models\HealthRecord;
use App\Models\User;
use App\Models\WeightRecord;
use App\Services\Records\HealthRecordService;
use App\Services\Records\HealthTaskService;
use App\Services\Records\WeightPhotoStorage;
use App\Services\Records\WeightRecordService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * WeightRecordService, HealthRecordService, HealthTaskService and WeightPhotoStorage against the database.
 */
class RecordsServicesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        $this->travelTo('2026-06-10 09:00:00');
        $this->user = User::factory()->owner()->create();
    }

    private function messageOf(callable $callback): string
    {
        try {
            $callback();
        } catch (BusinessRuleException $exception) {
            return collect($exception->errors())->flatten()->implode(' ');
        }

        $this->fail('Expected a BusinessRuleException.');
    }

    public function test_one_weighing_per_day_and_never_before_birth(): void
    {
        $animal = Animal::factory()->cow()->create(['birth_date' => '2025-01-01']);
        $service = app(WeightRecordService::class);

        $service->record($animal, ['weighed_at' => '2026-06-10', 'weight_kg' => 300], null, $this->user);

        $this->assertStringContainsString('sudah ditimbang pada 10 Juni 2026', $this->messageOf(fn () => $service->record($animal, ['weighed_at' => '2026-06-10', 'weight_kg' => 301], null, $this->user)));
        $this->assertStringContainsString('sebelum tanggal lahir ternak (1 Januari 2025)', $this->messageOf(fn () => $service->record($animal, ['weighed_at' => '2024-12-31', 'weight_kg' => 100], null, $this->user)));
        $this->assertSame(1, WeightRecord::query()->count());
    }

    public function test_sold_and_archived_animals_cannot_get_new_weighings(): void
    {
        $service = app(WeightRecordService::class);

        $this->assertSame('Ternak ini sudah terjual, jadi tidak bisa dicatat lagi.', $this->messageOf(fn () => $service->record(Animal::factory()->cow()->sold()->create(), ['weighed_at' => '2026-06-10', 'weight_kg' => 1], null, $this->user)));
        $this->assertSame('Ternak ini sudah diarsipkan, jadi tidak bisa dicatat lagi.', $this->messageOf(fn () => $service->record(Animal::factory()->cow()->archived()->create(), ['weighed_at' => '2026-06-10', 'weight_kg' => 1], null, $this->user)));
        $this->assertDatabaseCount('weight_records', 0);
    }

    public function test_replacing_and_removing_the_photo_deletes_the_old_file(): void
    {
        $animal = Animal::factory()->cow()->create();
        $service = app(WeightRecordService::class);

        $record = $service->record($animal, ['weighed_at' => '2026-06-09', 'weight_kg' => 300], UploadedFile::fake()->image('a.jpg', 800, 600), $this->user);
        $first = $record->photo_path;
        Storage::disk('public')->assertExists($first);

        $record = $service->update($record, ['weighed_at' => '2026-06-09', 'weight_kg' => 305], UploadedFile::fake()->image('b.jpg', 800, 600));
        $second = $record->photo_path;
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        $record = $service->update($record, ['weighed_at' => '2026-06-09', 'weight_kg' => 305, 'remove_photo' => true], null);
        $this->assertNull($record->photo_path);
        Storage::disk('public')->assertMissing($second);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_failed_update_keeps_the_old_photo_and_removes_the_new_upload(): void
    {
        $animal = Animal::factory()->cow()->create();
        $service = app(WeightRecordService::class);
        $service->record($animal, ['weighed_at' => '2026-06-08', 'weight_kg' => 290], null, $this->user);
        $record = $service->record($animal, ['weighed_at' => '2026-06-09', 'weight_kg' => 300], UploadedFile::fake()->image('a.jpg', 800, 600), $this->user);
        $original = $record->photo_path;

        $this->messageOf(fn () => $service->update($record, ['weighed_at' => '2026-06-08', 'weight_kg' => 300], UploadedFile::fake()->image('b.jpg', 800, 600)));

        $this->assertSame([$original], Storage::disk('public')->allFiles());
        $this->assertSame($original, $record->fresh()->photo_path);
    }

    public function test_soft_delete_keeps_the_photo_and_restore_refuses_a_taken_day(): void
    {
        $animal = Animal::factory()->cow()->create();
        $service = app(WeightRecordService::class);
        $record = $service->record($animal, ['weighed_at' => '2026-06-09', 'weight_kg' => 300], UploadedFile::fake()->image('a.jpg', 800, 600), $this->user);

        $service->delete($record);
        Storage::disk('public')->assertExists($record->photo_path);

        $service->record($animal, ['weighed_at' => '2026-06-09', 'weight_kg' => 310], null, $this->user);

        $this->assertStringContainsString('sudah ditimbang', $this->messageOf(fn () => $service->restore(WeightRecord::withTrashed()->findOrFail($record->id))));
        $this->assertSoftDeleted($record);
    }

    public function test_weight_photo_storage_rejects_unreadable_files(): void
    {
        $this->assertSame(
            'Foto tidak bisa dibaca. Coba ambil ulang atau pilih foto JPG/PNG.',
            $this->messageOf(fn () => app(WeightPhotoStorage::class)->store(UploadedFile::fake()->createWithContent('a.jpg', 'bukan foto'), 1)),
        );
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertNull(app(WeightPhotoStorage::class)->url(null));
    }

    public function test_done_record_with_next_date_schedules_a_follow_up(): void
    {
        $animal = Animal::factory()->goat()->create();

        $result = app(HealthRecordService::class)->record($animal, [
            'type' => 'done', 'category' => 'vaccination', 'title' => 'Vaksin PMK', 'performed_at' => '2026-06-10',
            'product_or_dose' => '2 ml', 'cost' => 50_000, 'next_scheduled_for' => '2026-12-10',
        ], $this->user);

        $this->assertSame('2026-06-10', $result['record']->performed_at->toDateString());
        $this->assertNotNull($result['next']);
        $this->assertSame('2026-12-10', $result['next']->scheduled_for->toDateString());
        $this->assertSame('Vaksin PMK', $result['next']->title);
        $this->assertNull($result['next']->cost);
    }

    public function test_scheduled_record_never_stores_a_cost(): void
    {
        $result = app(HealthRecordService::class)->record(Animal::factory()->cow()->create(), [
            'type' => 'scheduled', 'category' => 'deworming', 'title' => 'Obat cacing', 'scheduled_for' => '2026-06-20', 'cost' => 99,
        ], $this->user);

        $this->assertNull($result['record']->cost);
        $this->assertNull($result['next']);
    }

    public function test_complete_skip_and_reopen_a_task(): void
    {
        $service = app(HealthRecordService::class);
        $task = HealthRecord::factory()->for(Animal::factory()->cow()->create())->scheduled('2026-06-12')->create();

        $service->complete($task, ['vet_name' => 'drh. Ani'], $this->user);
        $this->assertSame('2026-06-10', $task->fresh()->performed_at->toDateString());
        $this->assertStringContainsString('sudah tidak menunggu lagi', $this->messageOf(fn () => $service->skip($task->fresh(), 'x')));

        $service->reopen($task->fresh());
        $this->assertNull($task->fresh()->performed_at);
        $this->assertSame('Jadwal ini masih menunggu dikerjakan.', $this->messageOf(fn () => $service->reopen($task->fresh())));

        $service->skip($task->fresh(), 'Ternak sakit');
        $this->assertSame('Ternak sakit', $task->fresh()->skip_reason);
    }

    public function test_reopening_a_plain_record_is_refused(): void
    {
        $done = HealthRecord::factory()->for(Animal::factory()->cow()->create())->done()->create();

        $this->assertSame('Catatan ini bukan jadwal, jadi tidak bisa dibuka lagi.', $this->messageOf(fn () => app(HealthRecordService::class)->reopen($done)));
    }

    public function test_completing_a_task_of_a_sold_animal_refuses_only_the_follow_up(): void
    {
        $service = app(HealthRecordService::class);
        $task = HealthRecord::factory()->for(Animal::factory()->cow()->sold()->create())->scheduled('2026-06-01')->create();

        $this->assertStringContainsString('Kosongkan jadwal berikutnya', $this->messageOf(fn () => $service->complete($task, ['next_scheduled_for' => '2026-07-01'], $this->user)));
        $this->assertNull($task->fresh()->performed_at);

        $service->complete($task, [], $this->user);
        $this->assertNotNull($task->fresh()->performed_at);
    }

    public function test_health_tasks_are_grouped_sorted_by_date_and_filtered_by_species(): void
    {
        $cow = Animal::factory()->cow()->create();
        $goat = Animal::factory()->goat()->create();
        HealthRecord::factory()->for($cow)->scheduled('2026-06-05')->create(['title' => 'Lama']);
        HealthRecord::factory()->for($cow)->scheduled('2026-06-01')->create(['title' => 'Paling lama']);
        HealthRecord::factory()->for($goat)->scheduled('2026-06-08')->create(['title' => 'Kambing']);
        HealthRecord::factory()->for($cow)->scheduled('2026-06-10')->create(['title' => 'Hari ini']);
        HealthRecord::factory()->for($cow)->scheduled('2026-07-30')->create(['title' => 'Nanti']);

        $service = app(HealthTaskService::class);

        $this->assertSame(['Paling lama', 'Lama', 'Kambing'], $service->list(HealthTaskGroup::Overdue)->getCollection()->pluck('title')->all());
        $this->assertSame(['Paling lama', 'Lama'], $service->list(HealthTaskGroup::Overdue, Species::Cow)->getCollection()->pluck('title')->all());
        $this->assertSame(['Hari ini'], $service->list(HealthTaskGroup::Today)->getCollection()->pluck('title')->all());
        $this->assertSame(['Kambing'], $service->list(HealthTaskGroup::Overdue, null, $goat->tag_number)->getCollection()->pluck('title')->all());

        $summary = $service->summary();
        $this->assertSame(3, $summary['overdue']);
        $this->assertSame(1, $summary['today']);
        $this->assertSame(1, $service->summary(Species::Goat)['overdue']);
    }
}
