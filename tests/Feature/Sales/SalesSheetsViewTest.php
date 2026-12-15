<?php

namespace Tests\Feature\Sales;

use App\Models\Animal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Revision 3 · D6 / G2 / G4: booking & sale sheets on /dashboard/penjualan and the animal "Jual" tab.
 * Behaviour of the Alpine component itself is covered in tests/js/sales-qr-scopes.test.js (npm run test:js).
 */
class SalesSheetsViewTest extends TestCase
{
    use RefreshDatabase;

    private function salesPage(): string
    {
        return $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/penjualan')
            ->assertOk()
            ->getContent();
    }

    public function test_form_sheets_are_rendered_once_with_a_cancel_and_a_primary_action(): void
    {
        $html = $this->salesPage();

        foreach ([
            'sales-new-sale' => null,
            'sales-book' => 'Simpan booking',
            'sales-sell' => 'Tandai terjual',
            'sales-edit-booking' => 'Simpan perubahan',
            'sales-confirm-request' => 'Terima booking',
            'sales-receipt' => 'Kirim lewat WhatsApp',
        ] as $sheet => $primary) {
            $this->assertSame(1, substr_count($html, "data-overlay-root=\"{$sheet}\""), "{$sheet} must be rendered once.");

            $start = strpos($html, "data-overlay-root=\"{$sheet}\"");
            $end = strpos($html, 'data-overlay-root=', $start + 1) ?: strlen($html);
            $markup = substr($html, $start, $end - $start);

            if ($primary !== null) {
                $this->assertStringContainsString($primary, $markup, "{$sheet} primary action");
                $this->assertGreaterThan(strpos($markup, $sheet === 'sales-receipt' ? 'Salin teks' : '>Batal<'), strpos($markup, $primary), 'Primary action comes last in the footer.');
            }
        }
    }

    public function test_crucial_sheets_save_through_the_confirmation_step(): void
    {
        $html = $this->salesPage();

        $this->assertSame(4, substr_count($html, '@click="save()"'), 'book, sell, edit-booking and confirm-request save through save()');
        $this->assertStringNotContainsString('@click="submit()"', $html, 'Nothing saves without the checks in save().');
        $this->assertStringNotContainsString("step === 'review'", $html, 'The old in-sheet review step is replaced by the shared confirm dialog.');
    }

    public function test_reason_only_actions_use_the_shared_confirm_dialog_instead_of_own_sheets(): void
    {
        $html = $this->salesPage();

        foreach (['sales-cancel-booking', 'sales-reject-request', 'sales-correct-sale'] as $sheet) {
            $this->assertStringNotContainsString("data-overlay-root=\"{$sheet}\"", $html);
        }

        $this->assertStringContainsString('id="confirm-dialog"', $html);
    }

    public function test_the_sheets_never_use_backdrop_blur(): void
    {
        $this->assertStringNotContainsString('backdrop-blur', $this->salesPage());
    }

    public function test_animal_booking_tab_includes_the_same_sheets(): void
    {
        $animal = Animal::factory()->create();

        $html = $this->actingAs(User::factory()->owner()->create())
            ->get("/dashboard/ternak/{$animal->id}")
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($html, 'data-overlay-root="sales-sell"'));
        $this->assertStringContainsString('x-data="animalBookingTab(', $html);
    }
}
