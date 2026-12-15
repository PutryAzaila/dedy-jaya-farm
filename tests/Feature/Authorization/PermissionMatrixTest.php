<?php

namespace Tests\Feature\Authorization;

use App\Enums\AnimalStatus;
use App\Enums\PermissionKey;
use App\Models\Animal;
use App\Models\AnimalPhoto;
use App\Models\BookingRequest;
use App\Models\Breed;
use App\Models\HealthRecord;
use App\Models\Permission;
use App\Models\QrTag;
use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use App\Models\WeightRecord;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Permission matrix: every dashboard page and every authenticated API endpoint, with the
 * permission(s) it needs. Each route is requested as Pemilik, Pekerja, a custom role holding
 * only the needed permission(s) and a custom role holding every other permission.
 */
class PermissionMatrixTest extends TestCase
{
    use RefreshDatabase;

    public const string ANY = 'any';

    public const string ALL = 'all';

    /**
     * @var array<string, string>
     */
    private array $parameters = [];

    /**
     * Route name => [route name, permissions, mode]. Mode "any" passes with one of the
     * permissions, "all" needs every listed permission.
     *
     * @return array<string, array{0: string, 1: list<string>, 2: string}>
     */
    public static function routePermissions(): array
    {
        $matrix = [
            // Dashboard pages.
            'dashboard.home' => ['dashboard:home:view'],
            'dashboard.profile' => ['dashboard:profile:view'],
            'dashboard.reports' => ['dashboard:reports:view'],
            'dashboard.animals.index' => ['dashboard:animals:view'],
            'dashboard.animals.create' => ['dashboard:animals:create'],
            'dashboard.animals.trash' => ['dashboard:animals:restore'],
            'dashboard.animals.show' => ['dashboard:animals:view'],
            'dashboard.animals.edit' => ['dashboard:animals:update'],
            'dashboard.breeds.index' => ['dashboard:breeds:view'],
            'dashboard.health.index' => ['dashboard:health:view'],
            'dashboard.records.weigh' => ['dashboard:weights:create'],
            'dashboard.records.health' => ['dashboard:health:create'],
            'dashboard.sales.index' => ['dashboard:bookings:view', 'dashboard:booking-requests:view', 'dashboard:sales:view', 'dashboard:sale-corrections:view'],
            'dashboard.qr.index' => ['dashboard:qr:view'],
            'dashboard.qr.print' => ['dashboard:qr:print'],
            'dashboard.settings' => ['dashboard:settings:view'],
            'dashboard.users.index' => ['dashboard:users:view'],
            'dashboard.roles.index' => ['dashboard:roles:view'],

            // Profile & dashboard summary API.
            'api.v1.me.profile' => ['dashboard:profile:update'],
            'api.v1.me.password' => ['dashboard:profile:update'],
            'api.v1.dashboard.today' => ['dashboard:home:view'],
            'api.v1.dashboard.stats' => ['dashboard:home:view'],
            'api.v1.dashboard.reports' => ['dashboard:reports:view'],

            // Animals, photos, breeds.
            'api.v1.breeds.index' => ['dashboard:breeds:view', 'dashboard:animals:create', 'dashboard:animals:update'],
            'api.v1.breeds.store' => ['dashboard:breeds:create'],
            'api.v1.breeds.update' => ['dashboard:breeds:update'],
            'api.v1.breeds.destroy' => ['dashboard:breeds:delete'],
            'api.v1.animals.trash' => ['dashboard:animals:restore'],
            'api.v1.animals.restore' => ['dashboard:animals:restore'],
            'api.v1.animals.bulk.publish' => ['dashboard:animals:publish'],
            'api.v1.animals.bulk.trash' => ['dashboard:animals:delete'],
            'api.v1.animals.trash.bulk-restore' => ['dashboard:animals:restore'],
            'api.v1.animals.index' => ['dashboard:animals:view'],
            'api.v1.animals.show' => ['dashboard:animals:view'],
            'api.v1.animals.store' => ['dashboard:animals:create'],
            'api.v1.animals.update' => ['dashboard:animals:update'],
            'api.v1.animals.destroy' => ['dashboard:animals:delete'],
            'api.v1.animals.archive' => ['dashboard:animals:archive'],
            'api.v1.animals.unarchive' => ['dashboard:animals:archive'],
            'api.v1.animals.publish' => ['dashboard:animals:publish'],
            'api.v1.animals.qurban' => ['dashboard:animals:update'],
            'api.v1.animals.photos.index' => ['dashboard:animals:view'],
            'api.v1.animals.photos.store' => ['dashboard:animal-photos:manage'],
            'api.v1.animals.photos.order' => ['dashboard:animal-photos:manage'],
            'api.v1.animals.photos.cover' => ['dashboard:animal-photos:manage'],
            'api.v1.animals.photos.destroy' => ['dashboard:animal-photos:manage'],

            // Weights & health.
            'api.v1.animals.weights.index' => ['dashboard:weights:view'],
            'api.v1.animals.weights.store' => ['dashboard:weights:create'],
            'api.v1.weights.update' => ['dashboard:weights:update'],
            'api.v1.weights.destroy' => ['dashboard:weights:delete'],
            'api.v1.weights.restore' => ['dashboard:weights:delete'],
            'api.v1.records.animals.index' => ['dashboard:weights:create', 'dashboard:health:create'],
            'api.v1.records.animals.show' => ['dashboard:weights:create', 'dashboard:health:create'],
            'api.v1.animals.health-records.index' => ['dashboard:health:view'],
            'api.v1.health-tasks.index' => ['dashboard:health:view'],
            'api.v1.health-tasks.summary' => ['dashboard:health:view'],
            'api.v1.animals.health-records.store' => ['dashboard:health:create'],
            'api.v1.health-records.update' => ['dashboard:health:update'],
            'api.v1.health-records.complete' => ['dashboard:health:complete'],
            'api.v1.health-records.bulk-complete' => ['dashboard:health:complete'],
            'api.v1.health-records.skip' => ['dashboard:health:complete'],
            'api.v1.health-records.reopen' => ['dashboard:health:complete'],
            'api.v1.health-records.destroy' => ['dashboard:health:delete'],
            'api.v1.health-records.restore' => ['dashboard:health:delete'],

            // Bookings & sales.
            'api.v1.sales-overview' => ['dashboard:bookings:view', 'dashboard:booking-requests:view', 'dashboard:sales:view', 'dashboard:sale-corrections:view'],
            'api.v1.animals.commerce' => ['dashboard:bookings:view', 'dashboard:sales:view'],
            'api.v1.booking-requests.index' => ['dashboard:booking-requests:view'],
            'api.v1.booking-requests.confirm' => ['dashboard:booking-requests:confirm'],
            'api.v1.booking-requests.reject' => ['dashboard:booking-requests:reject'],
            'api.v1.bookings.index' => ['dashboard:bookings:view'],
            'api.v1.animals.bookings.store' => ['dashboard:bookings:create'],
            'api.v1.bookings.update' => ['dashboard:bookings:extend'],
            'api.v1.bookings.cancel' => ['dashboard:bookings:cancel'],
            'api.v1.sales.buyers' => ['dashboard:bookings:create', 'dashboard:sales:create', 'dashboard:booking-requests:confirm'],
            'api.v1.sales.animal-options' => ['dashboard:bookings:create', 'dashboard:sales:create'],
            'api.v1.sales.index' => ['dashboard:sales:view'],
            'api.v1.animals.sale.store' => ['dashboard:sales:create'],
            'api.v1.sales.correction.store' => ['dashboard:sale-corrections:create'],
            'api.v1.sale-corrections.index' => ['dashboard:sale-corrections:view'],

            // QR.
            'api.v1.qr-tags.index' => ['dashboard:qr:view'],
            'api.v1.qr-tags.stats' => ['dashboard:qr:view'],
            'api.v1.qr-tags.show' => ['dashboard:qr:view'],
            'api.v1.qr-tags.svg' => ['dashboard:qr:view', 'dashboard:qr:print'],
            'api.v1.qr-tags.png' => ['dashboard:qr:view', 'dashboard:qr:print'],
            'api.v1.qr-tags.animal-options' => ['dashboard:qr:assign'],
            'api.v1.qr-tags.store' => ['dashboard:qr:create'],
            'api.v1.qr-tags.bulk' => ['dashboard:qr:create'],
            'api.v1.qr-tags.update' => ['dashboard:qr:update'],
            'api.v1.qr-tags.destroy' => ['dashboard:qr:delete'],
            'api.v1.qr-tags.bulk-delete' => ['dashboard:qr:delete'],
            'api.v1.qr-tags.assign' => ['dashboard:qr:assign'],
            'api.v1.qr-tags.release' => ['dashboard:qr:release'],
            'api.v1.animals.qr-tag.show' => ['dashboard:qr:view'],
            'api.v1.animals.qr-tag.store' => [self::ALL => ['dashboard:qr:create', 'dashboard:qr:assign']],
            'api.v1.animals.qr-tag.destroy' => ['dashboard:qr:release'],

            // Settings.
            'api.v1.settings.index' => ['dashboard:settings:view'],
            'api.v1.settings.featured-animals' => ['dashboard:settings:update'],
            'api.v1.settings.logo.store' => ['dashboard:settings:update'],
            'api.v1.settings.logo.destroy' => ['dashboard:settings:update'],
            'api.v1.settings.update' => ['dashboard:settings:update'],

            // Users, roles & permissions.
            'api.v1.users.role-options' => ['dashboard:users:create', 'dashboard:users:update'],
            'api.v1.users.index' => ['dashboard:users:view'],
            'api.v1.users.show' => ['dashboard:users:view'],
            'api.v1.users.store' => ['dashboard:users:create'],
            'api.v1.users.update' => ['dashboard:users:update'],
            'api.v1.users.deactivate' => ['dashboard:users:deactivate'],
            'api.v1.users.activate' => ['dashboard:users:deactivate'],
            'api.v1.users.password' => ['dashboard:users:reset-password'],
            'api.v1.permissions.index' => ['dashboard:roles:view'],
            'api.v1.roles.index' => ['dashboard:roles:view'],
            'api.v1.roles.show' => ['dashboard:roles:view'],
            'api.v1.roles.store' => ['dashboard:roles:create'],
            'api.v1.roles.update' => ['dashboard:roles:update'],
            'api.v1.roles.destroy' => ['dashboard:roles:delete'],
        ];

        $cases = [];

        foreach ($matrix as $name => $permissions) {
            $cases[$name] = isset($permissions[self::ALL])
                ? [$name, $permissions[self::ALL], self::ALL]
                : [$name, $permissions, self::ANY];
        }

        return $cases;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_matrix_only_uses_known_permissions(): void
    {
        foreach (self::routePermissions() as [$name, $permissions]) {
            foreach ($permissions as $permission) {
                $this->assertNotNull(PermissionKey::tryFrom($permission), "{$name}: {$permission}");
            }
        }
    }

    /**
     * @param  list<string>  $permissions
     */
    #[DataProvider('routePermissions')]
    public function test_pemilik_is_never_forbidden(string $name, array $permissions, string $mode): void
    {
        $this->assertAllowed($this->requestRoute($name, User::factory()->owner()->create()), $name);
    }

    /**
     * @param  list<string>  $permissions
     */
    #[DataProvider('routePermissions')]
    public function test_pekerja_reaches_only_routes_covered_by_worker_defaults(string $name, array $permissions, string $mode): void
    {
        $granted = array_intersect($permissions, array_map(fn (PermissionKey $key): string => $key->value, PermissionKey::workerDefaults()));
        $allowed = $mode === self::ALL ? count($granted) === count($permissions) : $granted !== [];

        $response = $this->requestRoute($name, User::factory()->worker()->create());

        $allowed ? $this->assertAllowed($response, $name) : $response->assertForbidden();
    }

    /**
     * @param  list<string>  $permissions
     */
    #[DataProvider('routePermissions')]
    public function test_custom_role_with_only_the_needed_permission_is_allowed(string $name, array $permissions, string $mode): void
    {
        $grants = $mode === self::ALL ? [$permissions] : array_map(fn (string $permission): array => [$permission], $permissions);

        foreach ($grants as $granted) {
            $this->assertAllowed($this->requestRoute($name, $this->userWith($granted)), $name.' with '.implode(', ', $granted));
        }
    }

    /**
     * @param  list<string>  $permissions
     */
    #[DataProvider('routePermissions')]
    public function test_custom_role_with_every_other_permission_is_forbidden(string $name, array $permissions, string $mode): void
    {
        $this->requestRoute($name, $this->userWith(array_values(array_diff(PermissionKey::values(), $permissions))))
            ->assertForbidden();
    }

    /**
     * @param  list<string>  $permissions
     */
    #[DataProvider('routePermissions')]
    public function test_route_needing_several_permissions_is_forbidden_with_only_part_of_them(string $name, array $permissions, string $mode): void
    {
        if ($mode !== self::ALL) {
            $this->expectNotToPerformAssertions();

            return;
        }

        foreach ($permissions as $missing) {
            $this->requestRoute($name, $this->userWith(array_values(array_diff($permissions, [$missing]))))->assertForbidden();
        }
    }

    /**
     * @param  list<string>  $slugs
     */
    private function userWith(array $slugs): User
    {
        $role = Role::factory()->create();
        $role->permissions()->sync(Permission::query()->whereIn('slug', $slugs)->pluck('id'));
        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $user;
    }

    /**
     * Sends the route's request with route parameters bound to fresh fixtures.
     */
    private function requestRoute(string $name, User $user): TestResponse
    {
        $route = Route::getRoutes()->getByName($name);
        $this->assertNotNull($route, "Route [{$name}] is not registered.");

        $method = collect($route->methods())->reject(fn (string $verb): bool => $verb === 'HEAD')->first();
        $uri = '/'.ltrim(preg_replace_callback('/\{(\w+)\??\}/', fn (array $match): string => $this->parameter($match[1]), $route->uri()), '/');

        $this->actingAs($user);

        return str_starts_with($route->uri(), 'api/')
            ? $this->json($method, $uri)
            : $this->call($method, $uri);
    }

    private function parameter(string $name): string
    {
        return $this->parameters[$name] ??= (string) match ($name) {
            'animal' => $this->animal()->id,
            'photo' => AnimalPhoto::factory()->for($this->animal())->create()->id,
            'weightRecord' => WeightRecord::factory()->for($this->animal())->create()->id,
            'deletedWeightRecord' => tap(WeightRecord::factory()->for($this->animal())->create())->delete()->id,
            'healthRecord' => HealthRecord::factory()->for($this->animal())->scheduled()->create()->id,
            'deletedHealthRecord' => tap(HealthRecord::factory()->for($this->animal())->create())->delete()->id,
            'booking' => Animal::factory()->booked()->create()->activeBooking->id,
            'bookingRequest' => BookingRequest::factory()->create()->id,
            'sale' => Sale::factory()->for(Animal::factory()->state(['status' => AnimalStatus::Sold]))->create()->id,
            'qrTag' => QrTag::factory()->create()->id,
            'user' => User::factory()->create()->id,
            'role' => Role::factory()->create()->id,
            'breed' => Breed::factory()->cow()->create()->id,
            'group' => 'kontak',
        };
    }

    private function animal(): Animal
    {
        return Animal::query()->find($this->parameters['animal'] ?? 0)
            ?? Animal::query()->findOrFail($this->parameters['animal'] = (string) Animal::factory()->available()->create()->id);
    }

    private function assertAllowed(TestResponse $response, string $context): void
    {
        $status = $response->getStatusCode();

        $this->assertNotContains($status, [401, 403], "{$context} answered {$status}.");
        $this->assertLessThan(500, $status, "{$context} answered {$status}: ".mb_substr((string) $response->getContent(), 0, 500));
    }
}
