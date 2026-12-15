<?php

namespace Tests\Feature\Records;

use App\Models\Animal;
use App\Models\HealthRecord;
use App\Models\WeightRecord;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecordPruningTest extends TestCase
{
    use RefreshDatabase;

    public function test_model_prune_is_scheduled_daily(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event): bool => str_contains((string) $event->command, 'model:prune'));

        $this->assertCount(1, $events);
        $this->assertSame('0 0 * * *', $events->first()->expression);
    }

    public function test_weight_and_health_records_deleted_over_30_days_ago_are_pruned(): void
    {
        $animal = Animal::factory()->cow()->create();

        $oldWeight = WeightRecord::factory()->for($animal)->create();
        $recentWeight = WeightRecord::factory()->for($animal)->create();
        $activeWeight = WeightRecord::factory()->for($animal)->create();
        $oldHealth = HealthRecord::factory()->for($animal)->create();
        $recentHealth = HealthRecord::factory()->for($animal)->create();

        $oldWeight->delete();
        $recentWeight->delete();
        $oldHealth->delete();
        $recentHealth->delete();

        DB::table('weight_records')->where('id', $oldWeight->id)->update(['deleted_at' => now()->subDays(31)]);
        DB::table('weight_records')->where('id', $recentWeight->id)->update(['deleted_at' => now()->subDays(10)]);
        DB::table('health_records')->where('id', $oldHealth->id)->update(['deleted_at' => now()->subDays(31)]);
        DB::table('health_records')->where('id', $recentHealth->id)->update(['deleted_at' => now()->subDays(10)]);

        $this->artisan('model:prune', ['--model' => [WeightRecord::class, HealthRecord::class]])->assertSuccessful();

        $this->assertDatabaseMissing('weight_records', ['id' => $oldWeight->id]);
        $this->assertDatabaseHas('weight_records', ['id' => $recentWeight->id]);
        $this->assertDatabaseHas('weight_records', ['id' => $activeWeight->id, 'deleted_at' => null]);
        $this->assertDatabaseMissing('health_records', ['id' => $oldHealth->id]);
        $this->assertDatabaseHas('health_records', ['id' => $recentHealth->id]);
    }

    public function test_pruning_a_weight_record_deletes_its_photo_file(): void
    {
        Storage::fake('public');
        $animal = Animal::factory()->cow()->create();
        Storage::disk('public')->put('weights/1/lama-large.webp', 'x');
        Storage::disk('public')->put('weights/1/baru-large.webp', 'x');
        $old = WeightRecord::factory()->for($animal)->create(['photo_path' => 'weights/1/lama-large.webp']);
        $recent = WeightRecord::factory()->for($animal)->create(['photo_path' => 'weights/1/baru-large.webp']);
        $old->delete();
        $recent->delete();
        DB::table('weight_records')->where('id', $old->id)->update(['deleted_at' => now()->subDays(31)]);

        $this->artisan('model:prune', ['--model' => [WeightRecord::class]])->assertSuccessful();

        Storage::disk('public')->assertMissing('weights/1/lama-large.webp');
        Storage::disk('public')->assertExists('weights/1/baru-large.webp');
    }
}
