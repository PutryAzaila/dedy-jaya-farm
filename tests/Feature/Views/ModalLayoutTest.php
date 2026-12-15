<?php

namespace Tests\Feature\Views;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * Revision 3 · G4: every modal / sheet shares the same spacing, scroll behaviour and footer layout.
 */
class ModalLayoutTest extends TestCase
{
    private const FOOTER = 'flex-col-reverse gap-3';

    private const FOOTER_DESKTOP = 'sm:flex-row sm:items-center sm:justify-end';

    private function modal(string $props = 'title="Catat timbang"', bool $footer = true): string
    {
        $footerSlot = $footer ? '<x-slot:footer><x-ui.button variant="secondary">Batal</x-ui.button><x-ui.button block>Simpan</x-ui.button></x-slot:footer>' : '';

        return Blade::render("<x-ui.modal name=\"uji\" {$props}><p>Isi</p>{$footerSlot}</x-ui.modal>");
    }

    public function test_titled_modal_has_padded_header_scrollable_body_and_close_button(): void
    {
        $html = $this->modal();

        $this->assertStringContainsString('px-5 pt-4 pb-4 sm:px-6 sm:pt-6', $html);
        $this->assertMatchesRegularExpression('/class="scroll-area min-h-0 flex-1 px-5 sm:px-6[^"]*pb-5/', $html);
        $this->assertStringContainsString('max-h-[92dvh]', $html);
        $this->assertStringContainsString('sm:max-h-[min(88dvh,52rem)]', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*size-11[^>]*@click="close\(\)"/', $html);
    }

    public function test_footer_stacks_full_width_on_phones_and_is_a_right_aligned_row_on_desktop(): void
    {
        $html = $this->modal();

        $this->assertStringContainsString(self::FOOTER, $html);
        $this->assertStringContainsString(self::FOOTER_DESKTOP, $html);
        $this->assertStringContainsString('sm:[&>*]:w-auto', html_entity_decode($html), 'Block buttons must not stretch the desktop footer row.');
        $this->assertStringContainsString('px-5 pt-4 safe-pb-5', $html);
    }

    public function test_footer_keeps_bottom_spacing_instead_of_only_the_safe_area_inset(): void
    {
        $html = $this->modal();

        // `safe-bottom` sets padding-bottom to the notch inset only (0 on desktop), which glued the buttons to the edge.
        $this->assertDoesNotMatchRegularExpression('/class="[^"]*\bsafe-bottom\b[^"]*border-t/', $html);
        $this->assertStringContainsString('sm:safe-pb-6', $html);
    }

    public function test_untitled_modal_floats_the_close_button_instead_of_an_empty_header_row(): void
    {
        $html = $this->modal('', false);

        $this->assertMatchesRegularExpression('/<button[^>]*absolute top-3 right-3[^>]*@click="close\(\)"/', $html);
        $this->assertStringContainsString('pt-5 sm:pt-6', $html);
        $this->assertStringContainsString('pb-6', $html);
    }

    public function test_bottom_sheet_shares_the_modal_layout(): void
    {
        $html = Blade::render('<x-ui.bottom-sheet name="uji" title="Mau mencatat apa?"><p>Isi</p><x-slot:footer><x-ui.button>OK</x-ui.button></x-slot:footer></x-ui.bottom-sheet>');

        $this->assertStringContainsString(self::FOOTER_DESKTOP, $html);
        $this->assertStringContainsString('rounded-t-sheet sm:rounded-sheet', $html);
    }

    public function test_confirm_dialog_uses_the_same_footer_layout(): void
    {
        $html = Blade::render('<x-ui.confirm-dialog />');

        $this->assertStringContainsString(self::FOOTER, $html);
        $this->assertStringContainsString('sm:flex-row sm:justify-end', $html);
        $this->assertStringContainsString('max-h-[92dvh]', $html);
        $this->assertStringContainsString('scroll-area', $html);
    }
}
