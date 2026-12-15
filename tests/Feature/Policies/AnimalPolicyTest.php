<?php

namespace Tests\Feature\Policies;

use App\Enums\PermissionKey;
use App\Models\Animal;
use App\Models\User;
use Closure;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Policies\Concerns\AssertsPermissionAbilities;
use Tests\TestCase;

class AnimalPolicyTest extends TestCase
{
    use AssertsPermissionAbilities, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    /**
     * Ability => [ability, gate arguments, permissions (any one grants it)].
     *
     * @return array<string, array{0: string, 1: Closure(): mixed, 2: list<PermissionKey>}>
     */
    public static function abilities(): array
    {
        return [
            'viewAny' => ['viewAny', fn (): mixed => Animal::class, [PermissionKey::AnimalsView]],
            'create' => ['create', fn (): mixed => Animal::class, [PermissionKey::AnimalsCreate]],
            'update' => ['update', fn (): mixed => Animal::factory()->create(), [PermissionKey::AnimalsUpdate]],
            'delete' => ['delete', fn (): mixed => Animal::factory()->create(), [PermissionKey::AnimalsDelete]],
            'delete many' => ['delete', fn (): mixed => Animal::class, [PermissionKey::AnimalsDelete]],
            'viewTrash' => ['viewTrash', fn (): mixed => Animal::class, [PermissionKey::AnimalsRestore]],
            'restore' => ['restore', fn (): mixed => Animal::factory()->create(), [PermissionKey::AnimalsRestore]],
            'restore many' => ['restore', fn (): mixed => Animal::class, [PermissionKey::AnimalsRestore]],
            'archive' => ['archive', fn (): mixed => Animal::factory()->create(), [PermissionKey::AnimalsArchive]],
            'publish' => ['publish', fn (): mixed => Animal::factory()->create(), [PermissionKey::AnimalsPublish]],
            'publish many' => ['publish', fn (): mixed => Animal::class, [PermissionKey::AnimalsPublish]],
            'managePhotos' => ['managePhotos', fn (): mixed => Animal::factory()->create(), [PermissionKey::AnimalPhotosManage]],
            'viewCommerce' => ['viewCommerce', fn (): mixed => Animal::factory()->create(), [PermissionKey::BookingsView, PermissionKey::SalesView]],
        ];
    }

    /**
     * @param  Closure(): mixed  $arguments
     * @param  list<PermissionKey>  $permissions
     */
    #[DataProvider('abilities')]
    public function test_ability_follows_its_permissions(string $ability, Closure $arguments, array $permissions): void
    {
        $this->assertAbilityFollowsPermissions($ability, $arguments, $permissions);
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
