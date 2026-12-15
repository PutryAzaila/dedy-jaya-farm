<?php

namespace Tests\Feature\Views;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * Revision 3 · G2: one reusable confirmation modal for every crucial action.
 */
class ConfirmDialogTest extends TestCase
{
    use RefreshDatabase;

    private function js(string $path): string
    {
        return (string) file_get_contents(resource_path("js/{$path}"));
    }

    public function test_dialog_is_an_accessible_focus_trapped_alertdialog(): void
    {
        $html = Blade::render('<x-ui.confirm-dialog />');

        $this->assertStringContainsString('id="confirm-dialog"', $html);
        $this->assertStringContainsString('role="alertdialog"', $html);
        $this->assertStringContainsString('aria-modal="true"', $html);
        $this->assertStringContainsString('x-trap.noscroll.inert="$store.confirm.open"', $html);
        $this->assertStringContainsString('@keydown.escape.prevent.stop="$store.confirm.cancel()"', $html);
    }

    public function test_dialog_offers_an_optional_required_reason_field(): void
    {
        $html = Blade::render('<x-ui.confirm-dialog />');

        $this->assertMatchesRegularExpression('/<textarea[^>]*id="confirm-reason"/', $html);
        $this->assertStringContainsString('x-model="$store.confirm.reasonValue"', $html);
        $this->assertStringContainsString(':aria-required="$store.confirm.reason.required', $html);
        $this->assertStringContainsString('$store.confirm.reasonError', $html);
        $this->assertStringContainsString('@keydown.ctrl.enter', $html);
    }

    public function test_dialog_shows_progress_and_errors_of_an_async_action(): void
    {
        $html = Blade::render('<x-ui.confirm-dialog />');

        $this->assertStringContainsString('$store.confirm.busy', $html);
        $this->assertStringContainsString('x-text="$store.confirm.error"', $html);
    }

    public function test_store_exposes_ask_ask_reason_and_async_actions(): void
    {
        $store = $this->js('stores/index.js');

        $this->assertStringContainsString('ask(options', $store);
        $this->assertStringContainsString('askReason(options', $store);
        $this->assertStringContainsString('async confirm()', $store);
        $this->assertStringContainsString('cancel()', $store);
        $this->assertStringContainsString("removeAttribute('inert')", $store, 'A confirm opened from inside a modal must stay clickable.');
    }

    public function test_x_confirm_directive_is_registered_for_forms_links_and_buttons(): void
    {
        $shared = $this->js('components/shared.js');

        $this->assertStringContainsString("Alpine.directive('confirm'", $shared);
        $this->assertStringContainsString('requestSubmit', $shared);
        $this->assertStringContainsString("new CustomEvent('confirmed'", $shared);
    }

    public function test_button_component_accepts_a_confirm_prop(): void
    {
        $html = Blade::render('<x-ui.button variant="danger" :confirm="[\'title\' => \'Hapus foto?\', \'tone\' => \'danger\']">Hapus</x-ui.button>');

        $this->assertMatchesRegularExpression('/<button[^>]*x-confirm="/', $html);
        $this->assertStringContainsString('Hapus foto?', html_entity_decode($html));
    }

    public function test_every_logout_form_in_the_dashboard_asks_for_confirmation(): void
    {
        $this->actingAs(User::factory()->owner()->create());
        $html = Blade::render("@extends('layouts.dashboard', ['title' => 'Uji'])\n@section('content')<p>Isi</p>@endsection");

        preg_match_all('/<form[^>]*action="[^"]*(?:keluar|logout)[^"]*"[^>]*>/', $html, $forms);

        $this->assertCount(2, $forms[0], 'Desktop user menu and mobile "Lainnya" sheet both offer logout.');

        foreach ($forms[0] as $form) {
            $this->assertStringContainsString('x-confirm=', $form);
        }

        $this->assertStringContainsString('Keluar dari dasbor?', html_entity_decode($html));
    }

    public function test_removing_saved_files_in_shared_controls_is_confirmed(): void
    {
        $controls = $this->js('components/form-controls.js');
        $start = (int) strpos($controls, 'async removeExisting()');

        $this->assertGreaterThan(0, $start, 'uiFilePicker.removeExisting must ask first.');
        $this->assertStringContainsString("store('confirm').ask", substr($controls, $start, 600));

        $weight = $this->js('pages/dashboard/records/shared/weight-form.js');
        $start = (int) strpos($weight, 'async removeExistingWeightPhoto()');

        $this->assertGreaterThan(0, $start);
        $this->assertStringContainsString('confirm.ask', substr($weight, $start, 600));
    }
}
