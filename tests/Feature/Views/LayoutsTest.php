<?php

namespace Tests\Feature\Views;

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class LayoutsTest extends TestCase
{
    use RefreshDatabase;

    private function renderDashboardFor(User $user): string
    {
        $this->actingAs($user);

        return Blade::render("@extends('layouts.dashboard', ['title' => 'Uji'])\n@section('content')<p>Isi</p>@endsection");
    }

    public function test_worker_sees_only_permitted_menu_items(): void
    {
        $html = $this->renderDashboardFor(User::factory()->worker()->create());

        $this->assertStringContainsString('Ternak', $html);
        $this->assertStringContainsString('Kesehatan &amp; Jadwal', $html);
        $this->assertStringNotContainsString('Peran &amp; Akses', $html);
        $this->assertStringNotContainsString('dashboard/pengguna', $html);
        $this->assertStringNotContainsString('dashboard/laporan', $html);
    }

    public function test_worker_bottom_tab_bar_links_to_health_instead_of_forbidden_qr_page(): void
    {
        $html = $this->renderDashboardFor(User::factory()->worker()->create());
        $tabBar = $this->bottomTabBar($html);

        $this->assertStringNotContainsString(url('/dashboard/qr'), $tabBar);
        $this->assertStringContainsString(url('/dashboard/kesehatan'), $tabBar);
    }

    public function test_owner_bottom_tab_bar_links_to_qr_page(): void
    {
        $tabBar = $this->bottomTabBar($this->renderDashboardFor(User::factory()->owner()->create()));

        $this->assertStringContainsString(url('/dashboard/qr'), $tabBar);
    }

    private function bottomTabBar(string $html): string
    {
        $start = (int) strpos($html, 'aria-label="Menu bawah"');

        return substr($html, $start, (int) strpos($html, '</nav>', $start) - $start);
    }

    public function test_owner_sees_management_menus_and_dashboard_is_noindex(): void
    {
        $html = $this->renderDashboardFor(User::factory()->owner()->create());

        $this->assertStringContainsString('dashboard/pengguna', $html);
        $this->assertStringContainsString('dashboard/peran', $html);
        $this->assertStringContainsString('noindex', $html);
        $this->assertStringContainsString('Menu bawah', $html);
    }

    public function test_public_layout_uses_the_saved_farm_name(): void
    {
        app(SettingsService::class)->set(['farm_name' => 'Peternakan Uji Coba']);

        $html = Blade::render("@extends('layouts.public', ['title' => 'Beranda'])\n@section('content')<p>Isi</p>@endsection");

        $this->assertStringContainsString('Peternakan Uji Coba', $html);
    }

    public function test_layouts_no_longer_offer_a_text_size_toggle(): void
    {
        $public = Blade::render("@extends('layouts.public', ['title' => 'Beranda'])\n@section('content')<p>Isi</p>@endsection");
        $auth = Blade::render("@extends('layouts.auth', ['title' => 'Masuk'])\n@section('content')<p>Isi</p>@endsection");

        foreach ([$public, $auth] as $html) {
            $this->assertStringNotContainsString('Ukuran tulisan', $html);
            $this->assertStringNotContainsString('dj-text-size', $html);
            $this->assertStringNotContainsString('textSize', $html);
        }
    }
}
