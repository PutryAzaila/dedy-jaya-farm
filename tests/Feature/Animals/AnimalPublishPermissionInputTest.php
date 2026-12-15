<?php

namespace Tests\Feature\Animals;

use App\Models\Animal;
use App\Models\Breed;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regression: a user without dashboard:animals:publish must not be able to change
 * website visibility by sending is_published through any input source (body or query string).
 */
class AnimalPublishPermissionInputTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_is_published_in_query_string_is_ignored_without_publish_permission(): void
    {
        $this->actingAs($this->userWith('dashboard:animals:view', 'dashboard:animals:create'))
            ->postJson('/api/v1/animals?is_published=0', $this->cowPayload())
            ->assertCreated();

        $this->assertTrue(Animal::query()->sole()->is_published);
    }

    public function test_is_published_in_body_is_ignored_without_publish_permission(): void
    {
        $this->actingAs($this->userWith('dashboard:animals:view', 'dashboard:animals:create'))
            ->postJson('/api/v1/animals', $this->cowPayload(['is_published' => false]))
            ->assertCreated();

        $this->assertTrue(Animal::query()->sole()->is_published);
    }

    public function test_user_with_publish_permission_can_hide_the_animal(): void
    {
        $this->actingAs($this->userWith('dashboard:animals:view', 'dashboard:animals:create', 'dashboard:animals:publish'))
            ->postJson('/api/v1/animals', $this->cowPayload(['is_published' => false]))
            ->assertCreated();

        $this->assertFalse(Animal::query()->sole()->is_published);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function cowPayload(array $overrides = []): array
    {
        return array_merge([
            'species' => 'cow',
            'tag_number' => 'DJF-2001',
            'name' => 'Bima',
            'breed_id' => Breed::factory()->cow()->create()->id,
            'gender' => 'jantan',
            'arrived_at' => now()->subMonth()->toDateString(),
        ], $overrides);
    }

    private function userWith(string ...$slugs): User
    {
        $role = Role::factory()->create();
        $role->permissions()->sync(Permission::query()->whereIn('slug', $slugs)->pluck('id'));
        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $user;
    }
}
