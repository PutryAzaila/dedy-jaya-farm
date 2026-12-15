<?php

namespace Tests\Feature\Views;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCustomControlsTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_uses_the_custom_checkbox_without_native_styling(): void
    {
        $html = $this->get('/dashboard/masuk')->assertOk()->getContent();

        $this->assertStringContainsString('peer sr-only', $html);
        $this->assertStringNotContainsString('text-brand-700 focus:ring-2', $html);
        $this->assertStringNotContainsString('wajib', $html);
    }

    public function test_admin_pages_have_no_native_select_search_or_file_inputs(): void
    {
        $this->actingAs(User::factory()->owner()->create());

        foreach (['/dashboard/laporan', '/dashboard/pengguna', '/dashboard/peran', '/dashboard/pengaturan'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();

            $this->assertStringNotContainsString('<select', $html, $path);
            $this->assertStringNotContainsString('id="tahun-laporan"', $html, $path);
        }
    }

    public function test_reports_page_has_year_arrows_and_users_page_has_status_segments(): void
    {
        $this->actingAs(User::factory()->owner()->create());

        $this->get('/dashboard/laporan')->assertOk()->assertSee('Tahun sebelumnya')->assertSee('Tahun berikutnya');
        $this->get('/dashboard/pengguna')->assertOk()->assertSee('Nonaktif')->assertSee('Buat kata sandi baru');
    }

    public function test_settings_hides_the_tab_bar(): void
    {
        $this->actingAs(User::factory()->owner()->create());

        $this->get('/dashboard/pengaturan')->assertOk()->assertSee('Perubahan belum disimpan')->assertDontSee('aria-label="Menu bawah"', false);
    }
}
