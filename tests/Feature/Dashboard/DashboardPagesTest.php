<?php

namespace Tests\Feature\Dashboard;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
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

    public function test_home_orders_greeting_then_stock_summary_then_quick_actions_then_tasks(): void
    {
        $html = $this->actingAs(User::factory()->owner()->create(['name' => 'Budi Santoso']))
            ->get('/dashboard')
            ->assertOk()
            ->getContent();

        $positions = array_map(
            fn (string $needle): int|false => strpos($html, $needle),
            ['Budi', 'id="judul-ringkasan"', 'id="judul-aksi-cepat"', 'id="judul-tugas"'],
        );

        $this->assertNotContains(false, $positions);
        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions, 'Home sections must follow: greeting, Ringkasan ternak, Aksi cepat, Perlu dikerjakan.');
        $this->assertStringContainsString('Aksi cepat', $html);
    }

    public function test_home_task_cards_show_only_the_top_three_items_with_a_see_all_link(): void
    {
        $card = file_get_contents(resource_path('views/pages/dashboard/partials/task-card.blade.php'));

        $this->assertStringContainsString('.slice(0, 3)', $card);
        $this->assertStringNotContainsString('.slice(0, 5)', $card);
        $this->assertStringContainsString('Lihat semua', $card);
    }

    public function test_global_search_with_live_preview_is_shown_only_to_users_who_may_view_animals(): void
    {
        $this->seed(RbacSeeder::class);

        $this->actingAs(User::factory()->worker()->create())->get('/dashboard')
            ->assertOk()
            ->assertSee('id="cari-dashboard"', false)
            ->assertSee('dashboardSearch(', false)
            ->assertSee('x-on:input.debounce.450ms="onInput()"', false)
            ->assertSee('id="cari-dashboard-hasil"', false);

        $role = Role::factory()->create();
        $role->permissions()->sync(Permission::query()->where('slug', 'dashboard:home:view')->pluck('id'));
        $homeOnly = User::factory()->create();
        $homeOnly->roles()->attach($role);

        $this->actingAs($homeOnly)->get('/dashboard')
            ->assertOk()
            ->assertDontSee('id="cari-dashboard"', false);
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
