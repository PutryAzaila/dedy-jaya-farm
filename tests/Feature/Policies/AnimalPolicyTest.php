<?php

namespace Tests\Feature\Policies;

use App\Models\Animal;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AnimalPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_guests_can_view_published_animals_that_are_not_archived(): void
    {
        $this->assertTrue(Gate::allows('view', Animal::factory()->available()->create()));
        $this->assertTrue(Gate::allows('view', Animal::factory()->sold()->create()));
        $this->assertFalse(Gate::allows('view', Animal::factory()->archived()->create()));
        $this->assertFalse(Gate::allows('view', Animal::factory()->create(['is_published' => false])));
    }

    public function test_staff_with_view_permission_can_see_hidden_animals(): void
    {
        $worker = User::factory()->worker()->create();

        $this->assertTrue(Gate::forUser($worker)->allows('view', Animal::factory()->archived()->create()));
        $this->assertTrue(Gate::forUser($worker)->allows('viewAny', Animal::class));
    }

    public function test_worker_can_not_create_update_or_delete_animals(): void
    {
        $worker = User::factory()->worker()->create();
        $animal = Animal::factory()->create();

        $this->assertFalse(Gate::forUser($worker)->allows('create', Animal::class));
        $this->assertFalse(Gate::forUser($worker)->allows('update', $animal));
        $this->assertFalse(Gate::forUser($worker)->allows('delete', $animal));
        $this->assertFalse(Gate::forUser($worker)->allows('restore', $animal));
    }

    public function test_owner_can_manage_animals(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->create();

        $this->assertTrue(Gate::forUser($owner)->allows('create', Animal::class));
        $this->assertTrue(Gate::forUser($owner)->allows('update', $animal));
        $this->assertTrue(Gate::forUser($owner)->allows('delete', $animal));
    }
}
