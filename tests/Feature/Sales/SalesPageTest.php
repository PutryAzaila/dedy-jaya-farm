<?php

namespace Tests\Feature\Sales;

use App\Models\Animal;
use App\Models\Booking;
use App\Models\BookingRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_the_sales_page_shell_with_tabs(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/penjualan')
            ->assertOk()
            ->assertViewIs('pages.dashboard.sales.index')
            ->assertSee('data-page="dashboard/sales/index"', false)
            ->assertSee('Permintaan')
            ->assertSee('Booking aktif')
            ->assertSee('Terjual')
            ->assertSee('Koreksi')
            ->assertSee('noindex', false);
    }

    public function test_tabs_follow_permissions(): void
    {
        $user = User::factory()->worker()->create();
        $role = Role::factory()->create();
        $role->permissions()->sync(Permission::query()->whereIn('slug', ['dashboard:bookings:view', 'dashboard:bookings:create', 'dashboard:bookings:extend', 'dashboard:bookings:cancel', 'dashboard:booking-requests:view', 'dashboard:booking-requests:confirm', 'dashboard:booking-requests:reject'])->pluck('id'));
        $user->roles()->attach($role);
        $user->flushPermissionCache();

        $this->actingAs($user)
            ->get('/dashboard/penjualan')
            ->assertOk()
            ->assertSee('Booking aktif')
            ->assertDontSee('Koreksi penjualan');
    }

    public function test_worker_gets_403(): void
    {
        $this->actingAs(User::factory()->worker()->create())->get('/dashboard/penjualan')->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard/penjualan')->assertRedirect();
    }

    public function test_animal_booking_tab_partial_renders_for_staff_with_sales_permissions(): void
    {
        $animal = Animal::factory()->create();
        $this->actingAs(User::factory()->owner()->create());

        $html = view('pages.dashboard.animals.tabs.booking', ['animal' => $animal])->render();

        $this->assertStringContainsString("animalBookingTab({ animalId: {$animal->id} })", $html);
        $this->assertStringContainsString('salesActions(', $html);
    }

    public function test_animal_booking_tab_partial_explains_missing_access_to_workers(): void
    {
        $animal = Animal::factory()->create();
        $this->actingAs(User::factory()->worker()->create());

        $html = view('pages.dashboard.animals.tabs.booking', ['animal' => $animal])->render();

        $this->assertStringContainsString('Tidak ada akses', $html);
        $this->assertStringNotContainsString('animalBookingTab', $html);
    }

    public function test_route_is_named(): void
    {
        $this->assertSame(url('/dashboard/penjualan'), route('dashboard.sales.index'));
    }

    public function test_page_uses_custom_controls_and_offers_a_walk_in_sale(): void
    {
        $response = $this->actingAs(User::factory()->owner()->create())->get('/dashboard/penjualan')->assertOk();

        $response->assertSee('Jual ternak')
            ->assertSee('data-form-control="date"', false)
            ->assertSee('data-form-control="combobox"', false)
            ->assertSee('data-form-control="search"', false)
            ->assertDontSee('<select', false)
            ->assertDontSee('type="date"', false)
            ->assertDontSee('type="month"', false)
            ->assertDontSee('accent-brand', false);
    }

    public function test_tabs_show_how_many_requests_and_bookings_wait(): void
    {
        BookingRequest::factory()->count(2)->create();
        Booking::factory()->create(['expires_at' => now()->addDays(10)->toDateString()]);

        $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/penjualan')
            ->assertOk()
            ->assertViewHas('tabs', fn (array $tabs): bool => $tabs['permintaan']['count'] === 2 && $tabs['booking']['count'] === 1)
            ->assertViewHas('monthOptions', fn (array $months): bool => count($months) === 13 && $months[''] === 'Semua bulan');
    }
}
