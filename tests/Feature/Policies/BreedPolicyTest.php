<?php

namespace Tests\Feature\Policies;

use App\Enums\PermissionKey;
use App\Models\Breed;
use Closure;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Policies\Concerns\AssertsPermissionAbilities;
use Tests\TestCase;

class BreedPolicyTest extends TestCase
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
            'viewAny' => ['viewAny', fn (): mixed => Breed::class, [PermissionKey::BreedsView]],
            'lookup' => ['lookup', fn (): mixed => Breed::class, [PermissionKey::BreedsView, PermissionKey::AnimalsCreate, PermissionKey::AnimalsUpdate]],
            'create' => ['create', fn (): mixed => Breed::class, [PermissionKey::BreedsCreate]],
            'update' => ['update', fn (): mixed => Breed::factory()->cow()->create(), [PermissionKey::BreedsUpdate]],
            'delete' => ['delete', fn (): mixed => Breed::factory()->cow()->create(), [PermissionKey::BreedsDelete]],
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
}
