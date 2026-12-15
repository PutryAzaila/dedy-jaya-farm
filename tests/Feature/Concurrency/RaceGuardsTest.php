<?php

namespace Tests\Feature\Concurrency;

use App\Exceptions\BusinessRuleException;
use App\Models\Animal;
use App\Models\HealthRecord;
use App\Models\Role;
use App\Models\User;
use App\Models\WeightRecord;
use App\Services\Rbac\RoleManagementService;
use App\Services\Rbac\UserManagementService;
use App\Services\Records\HealthRecordService;
use App\Services\Records\WeightRecordService;
use Database\Seeders\RbacSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Logic side of the row-lock guards (sqlite ignores FOR UPDATE, so this covers the re-check after
 * the lock: stale instances must see the latest database state).
 */
class RaceGuardsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_assigning_a_role_deleted_in_the_meantime_is_refused(): void
    {
        $owner = User::factory()->owner()->create();
        $role = Role::factory()->create();
        $service = app(UserManagementService::class);

        $role->delete();

        try {
            $service->create($owner, [
                'name' => 'Budi',
                'email' => 'budi@dedyjayafarm.test',
                'password' => 'RahasiaBaru!2026',
                'role_ids' => [$role->id],
            ]);
            $this->fail('Expected the assignment to be refused.');
        } catch (BusinessRuleException $exception) {
            $this->assertArrayHasKey('role_ids', $exception->errors());
        }

        $this->assertDatabaseMissing('users', ['email' => 'budi@dedyjayafarm.test']);
    }

    public function test_role_given_to_a_user_after_the_form_was_opened_cannot_be_deleted(): void
    {
        $owner = User::factory()->owner()->create();
        $role = Role::factory()->create();
        $staleRole = Role::query()->findOrFail($role->id);

        app(UserManagementService::class)->create($owner, [
            'name' => 'Siti',
            'email' => 'siti@dedyjayafarm.test',
            'password' => 'RahasiaBaru!2026',
            'role_ids' => [$role->id],
        ]);

        $this->expectException(BusinessRuleException::class);

        try {
            app(RoleManagementService::class)->delete($owner, $staleRole);
        } finally {
            $this->assertDatabaseHas('roles', ['id' => $role->id]);
        }
    }

    public function test_stale_health_task_cannot_be_skipped_after_it_was_completed(): void
    {
        $user = User::factory()->owner()->create();
        $task = HealthRecord::factory()->scheduled(now()->addDay()->toDateString())->create();
        $stale = HealthRecord::query()->findOrFail($task->id);
        $service = app(HealthRecordService::class);

        $service->complete($task, [], $user);

        try {
            $service->skip($stale, 'Terlewat');
            $this->fail('Expected skip to be refused.');
        } catch (BusinessRuleException $exception) {
            $this->assertArrayHasKey('task', $exception->errors());
        }

        $this->assertNull($task->fresh()->skipped_at);
        $this->assertNotNull($task->fresh()->performed_at);
    }

    public function test_editing_a_stale_health_record_keeps_the_concurrent_completion(): void
    {
        $user = User::factory()->owner()->create();
        $task = HealthRecord::factory()->scheduled(now()->addDay()->toDateString())->create();
        $stale = HealthRecord::query()->findOrFail($task->id);
        $service = app(HealthRecordService::class);

        $service->complete($task, [], $user);
        $updated = $service->update($stale, ['title' => 'Judul baru']);

        $this->assertSame('Judul baru', $updated->title);
        $this->assertNotNull($task->fresh()->performed_at);
        $this->assertTrue($updated->relationLoaded('animal'));
    }

    public function test_editing_a_weight_record_deleted_in_the_meantime_fails_cleanly(): void
    {
        $weight = WeightRecord::factory()->create();
        $stale = WeightRecord::query()->with('animal')->findOrFail($weight->id);

        $weight->delete();

        $this->expectException(ModelNotFoundException::class);

        app(WeightRecordService::class)->update($stale, [
            'weighed_at' => $stale->weighed_at->toDateString(),
            'weight_kg' => 99,
        ], null);
    }

    public function test_weight_edit_returns_the_updated_record(): void
    {
        $weight = WeightRecord::factory()->create();

        $updated = app(WeightRecordService::class)->update(WeightRecord::query()->with('animal')->findOrFail($weight->id), [
            'weighed_at' => $weight->weighed_at->toDateString(),
            'weight_kg' => 123.5,
        ], null);

        $this->assertEquals(123.5, (float) $updated->weight_kg);
        $this->assertEquals(123.5, (float) $weight->fresh()->weight_kg);
        $this->assertInstanceOf(Animal::class, $updated->animal);
    }
}
