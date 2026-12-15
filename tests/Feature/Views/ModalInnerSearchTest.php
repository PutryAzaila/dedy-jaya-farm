<?php

namespace Tests\Feature\Views;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Revision 3 · G6: using a search / combobox / listbox inside a modal never closes the modal.
 * The overlay layer stack itself is unit-tested in tests/js/layers.test.js (npm run test:js).
 */
class ModalInnerSearchTest extends TestCase
{
    private function js(string $path): string
    {
        return (string) file_get_contents(resource_path("js/{$path}"));
    }

    public function test_modal_backdrop_only_closes_on_a_press_that_starts_and_ends_on_the_backdrop(): void
    {
        $html = Blade::render('<x-ui.modal name="uji" title="Uji">Isi</x-ui.modal>');

        $this->assertStringContainsString('@pointerdown.self="onBackdropPress($event)"', $html);
        $this->assertStringContainsString('@click.self="onBackdropClick($event)"', $html);
        $this->assertStringNotContainsString('@click="close()" aria-hidden="true"', $html);
        $this->assertStringContainsString('data-overlay-root="uji"', $html);
    }

    public function test_non_dismissible_modal_has_no_backdrop_close(): void
    {
        $html = Blade::render('<x-ui.modal name="uji" title="Uji" :dismissible="false">Isi</x-ui.modal>');

        $this->assertStringNotContainsString('onBackdropClick', $html);
    }

    public function test_overlay_component_ignores_backdrop_clicks_and_esc_while_an_inner_layer_is_open(): void
    {
        $shared = $this->js('components/shared.js');
        $start = (int) strpos($shared, "Alpine.data('overlay'");
        $overlay = substr($shared, $start, (int) strpos($shared, 'Alpine.data(', $start + 1) - $start);

        $this->assertStringContainsString('openLayer(', $overlay);
        $this->assertStringContainsString('closeLayer(', $overlay);
        $this->assertStringContainsString('hasLayerAbove(', $overlay);
        $this->assertStringContainsString("removeAttribute('inert')", $overlay, 'A modal opened over another modal must stay clickable.');
    }

    public function test_floating_panels_register_as_layers(): void
    {
        $controls = $this->js('components/form-controls.js');

        $this->assertStringContainsString("from '../lib/layers'", $controls);
        $this->assertGreaterThanOrEqual(2, substr_count($controls, 'openLayer('), 'popover mixin and uiSearch suggestions');
        $this->assertGreaterThanOrEqual(2, substr_count($controls, 'closeLayer('));

        $searchBox = $this->js('components/search-box.js');

        $this->assertStringContainsString('openLayer(', $searchBox);
        $this->assertStringContainsString('closeLayer(', $searchBox);

        $stores = $this->js('stores/index.js');

        $this->assertStringContainsString("openLayer('confirm'", $stores);
        $this->assertStringContainsString("closeLayer('confirm')", $stores);
    }

    public function test_combobox_keeps_native_change_events_of_its_inner_inputs_inside(): void
    {
        $html = Blade::render('<x-form.combobox name="breed_id" label="Ras" url="breeds" />');

        preg_match_all('/<input[^>]*role="combobox"[^>]*>/', $html, $inputs);

        $this->assertCount(2, $inputs[0]);

        foreach ($inputs[0] as $input) {
            $this->assertStringContainsString('@change.stop', $input, 'Only the component\'s own change event (with detail) may reach @change listeners.');
        }
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function controlsWithListeners(): array
    {
        return [
            'combobox' => ['<x-form.combobox name="animal" label="Ternak" url="sales/animal-options" class="flex-1" x-model="form.animal" @change="pickSaleAnimal($event.detail.option)" />', 'uiCombobox'],
            'search' => ['<x-form.search name="q" label="Cari" class="flex-1" x-model="q" @search="q = $event.detail.q; load()" />', 'uiSearch'],
            'select' => ['<x-form.select name="sort" label="Urutkan" :options="[\'a\' => \'A\']" class="flex-1" x-model="sort" @change="load()" />', 'uiSelect'],
            'multi-select' => ['<x-form.multi-select name="breeds" label="Ras" :options="[\'a\' => \'A\']" class="flex-1" x-model="breeds" @change="load()" />', 'uiMultiSelect'],
            'date' => ['<x-form.date name="sold_at" label="Tanggal" class="flex-1" x-model="form.sold_at" @change="load()" />', 'uiDatePicker'],
        ];
    }

    #[DataProvider('controlsWithListeners')]
    public function test_parent_listeners_run_outside_the_control_scope(string $blade, string $component): void
    {
        $html = Blade::render($blade);
        $listener = strpos($html, '@change=') !== false ? strpos($html, '@change=') : strpos($html, '@search=');
        $scope = strpos($html, "x-data=\"{$component}(");

        $this->assertNotFalse($listener);
        $this->assertNotFalse($scope);
        $this->assertLessThan($scope, $listener, 'The parent handler must sit on the wrapper, before the control\'s x-data.');
        $this->assertMatchesRegularExpression('/<div[^>]*class="min-w-0 flex-1"[^>]*>\s*<(div|form)[^>]*data-form-control/', $html);
        $this->assertMatchesRegularExpression("/x-data=\"{$component}\\([^\n]*\n?[^>]*x-model=/", $html, 'x-model stays on the control root for x-modelable.');
    }

    public function test_phone_listbox_backdrop_does_not_propagate_its_click(): void
    {
        $html = Blade::render('<div x-data="{ open: false, sheet: false, panelStyle: \'\' }"><x-form.popover title="Ras">Isi</x-form.popover></div>');

        $this->assertStringContainsString('@click.stop="closePanel(true)"', $html);
    }
}
