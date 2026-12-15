<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * D5: every settings tab is built from the same label-left / fields-right sections, never half-width blocks.
 */
class SettingsPageLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_tab_is_made_of_consistent_sections(): void
    {
        $html = $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/pengaturan')->assertOk()->getContent();

        foreach (['Logo', 'Nama dan slogan', 'Tentang kami', 'WhatsApp', 'Lokasi', 'Kontak lain', 'Tulisan di bagian atas', 'Bagian halaman depan', 'Ternak unggulan', 'Alamat website', 'Booking dari website'] as $title) {
            $this->assertStringContainsString('<h2 class="text-lg font-bold text-brand-900">'.$title.'</h2>', $html, "Section [{$title}] missing.");
        }

        $this->assertSame(11, substr_count($html, 'lg:grid-cols-[minmax(0,17rem)_minmax(0,1fr)]'));
    }

    public function test_tab_panels_are_no_longer_squeezed_into_a_narrow_column(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/pengaturan')->assertOk()
            ->assertDontSee('<div x-bind="panel(\'profil\')" class="max-w-2xl', false)
            ->assertDontSee('max-w-2xl focus:outline-none', false);
    }

    public function test_worker_without_update_permission_sees_the_page_read_only(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($worker)->get('/dashboard/pengaturan')->assertForbidden();
    }
}
