<?php

namespace Tests\Feature\Views;

use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * QA (revision 3 follow-up) layout regressions on the Ternak list:
 *  - 360px: a second floating "Tambah ternak" button sat above the bottom-nav "+" and covered "Pilih semua";
 *  - 360px: the Semua / Sapi / Kambing segmented control wrapped "Kambing" onto a second row;
 *  - 1280px: "2 ternak dipilih" in the sticky bulk bar was squeezed and covered by the first action button.
 */
class AnimalListLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_the_animal_list_has_a_single_add_animal_button(): void
    {
        $html = $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/ternak')
            ->assertOk()
            ->getContent();

        $this->assertSame(2, preg_match_all('/Tambah ternak(?! pertama)/', $html), 'The page-header button and the bottom-nav "Catat" sheet, no floating duplicate.');
        $this->assertStringNotContainsString('bottom-[calc(5.5rem', $html);
    }

    public function test_three_segments_fit_one_row_on_a_360px_phone(): void
    {
        $html = $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/ternak')
            ->assertOk()
            ->getContent();

        // 360px viewport − 2×16px page padding − 2×4px track padding − 2×4px gaps = 312px ≥ 3 × 6rem (288px).
        $this->assertStringContainsString('grid-cols-[repeat(auto-fit,minmax(min(100%,6rem),1fr))]', $html);
        // A ~100px segment has no room for icon + "Kambing": the icon hides instead of the word breaking.
        $this->assertStringContainsString('@max-[6.5rem]:hidden', $html);
    }

    public function test_the_bulk_bar_label_never_shrinks_under_the_action_buttons(): void
    {
        $html = $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/ternak')
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<p class="[^"]*\bmin-w-max\b[^"]*"[^>]*aria-live="polite">\s*<svg/', $html);
    }
}
