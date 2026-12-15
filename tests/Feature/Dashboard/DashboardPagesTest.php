<?php

namespace Tests\Feature\Dashboard;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_sent_to_the_login_page(): void
    {
        foreach (['/dashboard', '/dashboard/laporan', '/dashboard/pengaturan'] as $url) {
            $this->get($url)->assertRedirect('/dashboard/masuk');
        }
    }

    public function test_home_shell_renders_skeletons_for_any_signed_in_user(): void
    {
        $this->actingAs(User::factory()->worker()->create(['name' => 'Joko Santoso']))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('data-page="dashboard/home"', false)
            ->assertSee('aria-busy', false)
            ->assertSee('Joko')
            ->assertSee('noindex', false);
    }

    public function test_reports_page_requires_finance_permission(): void
    {
        $this->actingAs(User::factory()->worker()->create())->get('/dashboard/laporan')->assertForbidden();

        $this->actingAs(User::factory()->owner()->create())->get('/dashboard/laporan')
            ->assertOk()
            ->assertSee('data-page="dashboard/reports"', false)
            ->assertSee('Laporan');
    }

    public function test_settings_page_requires_settings_permission(): void
    {
        $this->actingAs(User::factory()->worker()->create())->get('/dashboard/pengaturan')->assertForbidden();

        $this->actingAs(User::factory()->owner()->create())->get('/dashboard/pengaturan')
            ->assertOk()
            ->assertSee('data-page="dashboard/settings/index"', false)
            ->assertSee('Profil peternakan')
            ->assertSee('Alamat web &amp; QR', false);
    }

    public function test_named_routes_exist(): void
    {
        $this->assertSame(url('/dashboard'), route('dashboard.home'));
        $this->assertSame(url('/dashboard/laporan'), route('dashboard.reports'));
        $this->assertSame(url('/dashboard/pengaturan'), route('dashboard.settings'));
    }
}
