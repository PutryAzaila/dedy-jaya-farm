<?php

namespace Tests\Feature\Sales;

use App\Enums\AnimalStatus;
use App\Models\Animal;
use App\Models\Booking;
use App\Models\BookingRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Every staff endpoint of the bookings & sales area: guests and deactivated users get 401, a Pekerja gets 403,
 * and a role holding only one of the permissions cannot reach the other area. Nothing changes on refusal.
 */
class SalesAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private Animal $available;

    private Booking $booking;

    private BookingRequest $request;

    private Sale $sale;

    /**
     * @return array<string, array{0: string, 1: string, 2: list<string>}>
     */
    public static function staffEndpoints(): array
    {
        return [
            'overview' => ['get', '/api/v1/sales-overview', ['bookings.manage', 'sales.manage']],
            'animal commerce' => ['get', '/api/v1/animals/{animal}/commerce', ['bookings.manage', 'sales.manage']],
            'list requests' => ['get', '/api/v1/booking-requests', ['bookings.manage']],
            'confirm request' => ['post', '/api/v1/booking-requests/{request}/confirm', ['bookings.manage']],
            'reject request' => ['post', '/api/v1/booking-requests/{request}/reject', ['bookings.manage']],
            'list bookings' => ['get', '/api/v1/bookings', ['bookings.manage']],
            'book' => ['post', '/api/v1/animals/{animal}/bookings', ['bookings.manage']],
            'edit booking' => ['patch', '/api/v1/bookings/{booking}', ['bookings.manage']],
            'cancel booking' => ['post', '/api/v1/bookings/{booking}/cancel', ['bookings.manage']],
            'list sales' => ['get', '/api/v1/sales', ['sales.manage']],
            'sell' => ['post', '/api/v1/animals/{animal}/sale', ['sales.manage']],
            'correct sale' => ['post', '/api/v1/sales/{sale}/correction', ['sales.correct']],
            'list corrections' => ['get', '/api/v1/sale-corrections', ['sales.correct']],
        ];
    }

    #[DataProvider('staffEndpoints')]
    public function test_guest_gets_401(string $method, string $uri, array $allowed): void
    {
        $this->json($method, $this->resolve($uri))->assertUnauthorized();

        $this->assertNothingChanged();
    }

    #[DataProvider('staffEndpoints')]
    public function test_pekerja_gets_403(string $method, string $uri, array $allowed): void
    {
        $this->actingAs(User::factory()->worker()->create())
            ->json($method, $this->resolve($uri))
            ->assertForbidden();

        $this->assertNothingChanged();
    }

    #[DataProvider('staffEndpoints')]
    public function test_deactivated_owner_is_logged_out(string $method, string $uri, array $allowed): void
    {
        $this->actingAs(User::factory()->owner()->inactive()->create())
            ->json($method, $this->resolve($uri))
            ->assertUnauthorized();

        $this->assertNothingChanged();
    }

    #[DataProvider('staffEndpoints')]
    public function test_a_role_without_the_needed_permission_gets_403(string $method, string $uri, array $allowed): void
    {
        $others = array_values(array_diff(['bookings.manage', 'sales.manage', 'sales.correct'], $allowed));

        $this->actingAs($this->userWith($others))
            ->json($method, $this->resolve($uri))
            ->assertForbidden();

        $this->assertNothingChanged();
    }

    public function test_public_booking_request_endpoint_needs_no_login(): void
    {
        app(SettingsService::class)->set(['booking_requests_enabled' => true]);
        $animal = Animal::factory()->create();

        $this->postJson('/api/v1/booking-requests', [
            'animal_slug' => $animal->slug,
            'name' => 'Pak Joko',
            'whatsapp' => '081311112222',
            'address' => 'Desa Mekarsari',
        ])->assertCreated()->assertJsonMissingPath('data.buyer');
    }

    /**
     * @param  list<string>  $slugs
     */
    private function userWith(array $slugs): User
    {
        $user = User::factory()->worker()->create();
        $role = Role::factory()->create();
        $role->permissions()->sync(Permission::query()->whereIn('slug', [...$slugs, 'dashboard.view'])->pluck('id'));
        $user->roles()->attach($role);
        $user->flushPermissionCache();

        return $user;
    }

    private function resolve(string $uri): string
    {
        $this->available = Animal::factory()->create();
        $this->booking = Animal::factory()->booked()->create()->activeBooking;
        $this->request = BookingRequest::factory()->create();
        $this->sale = Sale::factory()->for(Animal::factory()->state(['status' => AnimalStatus::Sold]))->create();

        return strtr($uri, [
            '{animal}' => (string) $this->available->id,
            '{booking}' => (string) $this->booking->id,
            '{request}' => (string) $this->request->id,
            '{sale}' => (string) $this->sale->id,
        ]);
    }

    private function assertNothingChanged(): void
    {
        $this->assertSame(AnimalStatus::Available, $this->available->fresh()->status);
        $this->assertTrue($this->booking->fresh()->isActive());
        $this->assertSame($this->request->status, $this->request->fresh()->status);
        $this->assertModelExists($this->sale);
    }
}
