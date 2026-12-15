<?php

namespace Tests\Feature\Policies;

use App\Enums\PermissionKey;
use App\Models\Animal;
use App\Models\Booking;
use Closure;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Policies\Concerns\AssertsPermissionAbilities;
use Tests\TestCase;

class BookingPolicyTest extends TestCase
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
            'viewAny' => ['viewAny', fn (): mixed => Booking::class, [PermissionKey::BookingsView]],
            'create' => ['create', fn (): mixed => Booking::class, [PermissionKey::BookingsCreate]],
            'extend' => ['extend', fn (): mixed => Animal::factory()->booked()->create()->activeBooking, [PermissionKey::BookingsExtend]],
            'cancel' => ['cancel', fn (): mixed => Animal::factory()->booked()->create()->activeBooking, [PermissionKey::BookingsCancel]],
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
