<?php

namespace Tests\Feature\Views;

use Tests\TestCase;

/**
 * Revision 3 · G5: every search / combobox / typeahead goes through the shared helper in
 * resources/js/lib/debounce.js (≈300 ms debounce, AbortController, min length, no duplicate queries).
 * The helper itself is unit-tested in tests/js/debounce.test.js (npm run test:js).
 */
class SearchDebounceTest extends TestCase
{
    private function js(string $path): string
    {
        return (string) file_get_contents(resource_path("js/{$path}"));
    }

    /** Source of one Alpine.data(...) registration, up to the next one. */
    private function registration(string $source, string $name): string
    {
        $start = strpos($source, "'{$name}'");
        $this->assertNotFalse($start, "{$name} is not registered.");
        $next = strpos($source, 'Alpine.data(', $start + 1);

        return substr($source, $start, $next === false ? null : $next - $start);
    }

    public function test_shared_helper_uses_a_300ms_delay_and_abort_controller(): void
    {
        $helper = $this->js('lib/debounce.js');

        $this->assertStringContainsString('export const SEARCH_DELAY = 300;', $helper);
        $this->assertStringContainsString('new AbortController()', $helper);
        $this->assertStringContainsString('minLength', $helper);
        $this->assertStringContainsString('duplicate', $helper);
    }

    public function test_combobox_and_search_field_use_the_shared_helper_instead_of_own_timers(): void
    {
        $controls = $this->js('components/form-controls.js');

        $this->assertStringContainsString("from '../lib/debounce'", $controls);

        foreach (['uiCombobox', 'uiSearch'] as $name) {
            $source = $this->registration($controls, $name);

            $this->assertStringNotContainsString('setTimeout(', $source, "{$name} must not keep its own debounce timer.");
            $this->assertStringNotContainsString('latest()', $source, "{$name} must use createSearch() for abortable requests.");
            $this->assertStringContainsString('createSearch(', $source);
        }
    }

    public function test_search_field_does_not_emit_the_same_query_twice(): void
    {
        $source = $this->registration($this->js('components/form-controls.js'), 'uiSearch');

        $this->assertStringContainsString('lastEmitted', $source);
        $this->assertStringContainsString('debounce(', $source);
    }

    public function test_public_typeahead_and_generic_live_search_use_the_shared_helper(): void
    {
        $searchBox = $this->js('components/search-box.js');

        $this->assertStringContainsString("from '../lib/debounce'", $searchBox);
        $this->assertStringContainsString('createSearch(', $searchBox);
        $this->assertStringNotContainsString('setTimeout(', $searchBox);

        $shared = $this->registration($this->js('components/shared.js'), 'debouncedSearch');

        $this->assertStringContainsString('createSearch(', $shared);
        $this->assertStringNotContainsString('setTimeout(', $shared);
    }

    public function test_pages_do_not_add_a_second_debounce_on_top_of_the_search_field(): void
    {
        foreach (['pages/dashboard/animals/index.js', 'pages/dashboard/records/health-overview.js', 'pages/dashboard/records/shared/picker.js', 'pages/public/catalog-list.js'] as $page) {
            $this->assertDoesNotMatchRegularExpression('/setTimeout\(\(\) => this\.(load|refresh|pickerLoad|loadPreview)\(\)/', $this->js($page), "{$page} debounces by hand.");
        }
    }
}
