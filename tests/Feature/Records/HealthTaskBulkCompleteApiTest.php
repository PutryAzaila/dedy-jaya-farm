<?php

namespace Tests\Feature\Records;

use App\Enums\PermissionKey;
use App\Models\Animal;
use App\Models\HealthRecord;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * "Tandai selesai terpilih" on /dashboard/kesehatan: completes several open tasks at once with
 * one performed date (default today). Tasks that are no longer open are reported as skipped.
 */
class HealthTaskBulkCompleteApiTest extends RecordsTestCase
{
    private const string URL = '/api/v1/health-records/bulk-complete';

    public function test_completes_open_tasks_with_today_as_default_date(): void
    {
        $animal = Animal::factory()->cow()->available()->create();
        $tasks = HealthRecord::factory()->for($animal)->overdue()->count(3)->create();

        $this->actingAs($this->worker())
            ->postJson(self::URL, ['ids' => $tasks->pluck('id')->all()])
            ->assertOk()
            ->assertJsonPath('data.processed_count', 3)
            ->assertJsonPath('data.skipped_count', 0)
            ->assertJsonPath('message', '3 jadwal ditandai selesai.');

        foreach ($tasks as $task) {
            $this->assertSame(now()->toDateString(), $task->fresh()->performed_at->toDateString());
            $this->assertNull($task->fresh()->skipped_at);
        }
    }

    public function test_uses_the_chosen_performed_date(): void
    {
        $task = HealthRecord::factory()->for(Animal::factory()->cow()->available())->overdue()->create();

        $this->actingAs($this->owner())
            ->postJson(self::URL, ['ids' => [$task->id], 'performed_at' => now()->subDays(2)->toDateString()])
            ->assertOk();

        $this->assertSame(now()->subDays(2)->toDateString(), $task->fresh()->performed_at->toDateString());
    }

    public function test_skips_tasks_that_are_already_done_or_skipped(): void
    {
        $animal = Animal::factory()->cow()->available()->create(['name' => 'Bima']);
        $open = HealthRecord::factory()->for($animal)->scheduled()->create(['title' => 'Vaksin PMK']);
        $skipped = HealthRecord::factory()->for($animal)->skipped()->create(['title' => 'Obat cacing']);
        $history = HealthRecord::factory()->for($animal)->done()->create(['title' => 'Vitamin']);

        $response = $this->actingAs($this->owner())
            ->postJson(self::URL, ['ids' => [$open->id, $skipped->id, $history->id]])
            ->assertOk()
            ->assertJsonPath('data.processed.0.id', $open->id)
            ->assertJsonPath('data.processed.0.label', 'Vaksin PMK · Bima ('.$animal->tag_number.')')
            ->assertJsonPath('data.skipped_count', 2)
            ->assertJsonPath('message', '1 berhasil, 2 dilewati.');

        $this->assertStringContainsString('sudah tidak menunggu', $response->json('data.skipped.0.reason'));
        $this->assertNull($skipped->fresh()->performed_at);
    }

    public function test_performed_date_cannot_be_in_the_future(): void
    {
        $task = HealthRecord::factory()->for(Animal::factory()->cow())->scheduled()->create();

        $this->actingAs($this->owner())
            ->postJson(self::URL, ['ids' => [$task->id], 'performed_at' => now()->addDay()->toDateString()])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('performed_at');
    }

    public function test_records_of_trashed_animals_and_deleted_records_are_out_of_scope(): void
    {
        $trashedAnimal = Animal::factory()->cow()->create();
        $ofTrashedAnimal = HealthRecord::factory()->for($trashedAnimal)->scheduled()->create();
        $trashedAnimal->delete();
        $deleted = tap(HealthRecord::factory()->for(Animal::factory()->cow())->scheduled()->create())->delete();

        $this->actingAs($this->owner());

        foreach ([$ofTrashedAnimal, $deleted] as $record) {
            $this->postJson(self::URL, ['ids' => [$record->id]])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('ids');
        }

        $this->assertNull($ofTrashedAnimal->fresh()->performed_at);
    }

    /**
     * @return array<string, array{0: mixed, 1: string}>
     */
    public static function invalidIds(): array
    {
        return [
            'missing' => [null, 'ids'],
            'empty list' => [[], 'ids'],
            'text item' => [['x'], 'ids.0'],
            'duplicate' => [[5, 5], 'ids.0'],
            'over 100' => [range(1, 101), 'ids'],
            'unknown' => [[424242], 'ids'],
        ];
    }

    #[DataProvider('invalidIds')]
    public function test_ids_are_validated(mixed $ids, string $errorKey): void
    {
        $this->actingAs($this->owner())
            ->postJson(self::URL, array_filter(['ids' => $ids], fn (mixed $value): bool => $value !== null))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($errorKey);
    }

    public function test_guest_gets_401(): void
    {
        $this->postJson(self::URL, ['ids' => [1]])->assertUnauthorized();
    }

    public function test_needs_the_complete_permission(): void
    {
        $task = HealthRecord::factory()->for(Animal::factory()->cow())->scheduled()->create();

        $this->actingAs($this->userWith(PermissionKey::HealthView, PermissionKey::HealthCreate, PermissionKey::HealthUpdate, PermissionKey::HealthDelete))
            ->postJson(self::URL, ['ids' => [$task->id]])
            ->assertForbidden();

        $this->actingAs($this->userWith(PermissionKey::HealthComplete))
            ->postJson(self::URL, ['ids' => [$task->id]])
            ->assertOk();
    }
}
