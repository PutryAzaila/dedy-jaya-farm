<?php

namespace Tests\Feature\Views;

use Illuminate\Support\Facades\Blade;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * Revision 3 · G3: no backdrop-filter anywhere (laggy on Edge). Overlays are a solid translucent
 * colour that only fades (opacity); sheets only move with transform.
 */
class OverlayPerformanceTest extends TestCase
{
    public function test_no_view_script_or_stylesheet_uses_backdrop_blur(): void
    {
        $offenders = [];

        foreach (Finder::create()->files()->in([resource_path('views'), resource_path('js'), resource_path('css')]) as $file) {
            if (preg_match('/backdrop-blur|backdrop-filter|backdrop-saturate/', $file->getContents())) {
                $offenders[] = $file->getRelativePathname();
            }
        }

        $this->assertSame([], $offenders, 'backdrop-filter is expensive to repaint; use a solid translucent background instead.');
    }

    public function test_modal_overlay_is_solid_and_fades_with_opacity_only(): void
    {
        $html = Blade::render('<x-ui.modal name="uji" title="Uji">Isi</x-ui.modal>');

        $this->assertMatchesRegularExpression('/x-transition\.opacity[^>]*class="[^"]*bg-brand-950\/60/', $html);
    }

    public function test_confirm_overlay_is_solid_and_fades_with_opacity_only(): void
    {
        $html = Blade::render('<x-ui.confirm-dialog />');

        $this->assertMatchesRegularExpression('/x-transition\.opacity[^>]*class="[^"]*bg-brand-950\/60/', $html);
    }

    public function test_overlay_animations_never_transition_layout_properties(): void
    {
        foreach (['ui/modal', 'ui/confirm-dialog', 'form/popover'] as $component) {
            $source = (string) file_get_contents(resource_path("views/components/{$component}.blade.php"));

            $this->assertDoesNotMatchRegularExpression('/transition-(all|\[height|\[width|\[top|\[bottom)/', $source, "{$component} must only animate opacity/transform.");
        }
    }
}
