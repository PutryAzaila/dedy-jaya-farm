<?php

namespace Tests\Feature\Qr;

use App\Models\Animal;
use App\Models\Breed;
use App\Models\QrTag;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrDashboardPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_sent_away_from_the_qr_pages(): void
    {
        $this->get('/dashboard/qr')->assertRedirect();
        $this->get('/dashboard/qr/cetak')->assertRedirect();
    }

    public function test_worker_without_qr_permission_is_forbidden(): void
    {
        $this->actingAs(User::factory()->worker()->create());

        $this->get('/dashboard/qr')->assertForbidden();
        $this->get('/dashboard/qr/cetak')->assertForbidden();
    }

    public function test_owner_gets_the_qr_page_shell(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/qr')
            ->assertOk()
            ->assertViewIs('pages.dashboard.qr.index')
            ->assertSee('data-page="dashboard/qr/index"', false)
            ->assertSee('QR Code')
            ->assertSee('aria-busy', false);
    }

    public function test_print_page_renders_labels_for_the_chosen_tags(): void
    {
        app(SettingsService::class)->set(['farm_name' => 'Dedy Jaya Farm', 'public_url' => 'https://dedyjaya.test']);
        $breed = Breed::factory()->cow()->create(['name' => 'Limosin']);
        $animal = Animal::factory()->cow()->available()->create(['name' => 'Jumbo', 'breed_id' => $breed->id]);
        $chosen = QrTag::factory()->assigned($animal)->create(['code' => 'Q001']);
        $blank = QrTag::factory()->create(['code' => 'Q002']);
        QrTag::factory()->create(['code' => 'Q003']);

        $this->actingAs(User::factory()->owner()->create())
            ->get("/dashboard/qr/cetak?ids[]={$chosen->id}&ids[]={$blank->id}")
            ->assertOk()
            ->assertViewIs('pages.dashboard.qr.print')
            ->assertSee('Dedy Jaya Farm')
            ->assertSee('Q001')
            ->assertSee('Jumbo')
            ->assertSee('Sapi')
            ->assertSee('Limosin')
            ->assertSee('dedyjaya.test/q/Q001')
            ->assertSee('Q002')
            ->assertDontSee('Q003')
            ->assertSee('<svg', false)
            ->assertSee('noindex', false);
    }

    public function test_print_page_without_selection_prints_every_attached_tag(): void
    {
        QrTag::factory()->assigned()->create(['code' => 'Q001']);
        QrTag::factory()->create(['code' => 'Q002']);

        $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/qr/cetak')
            ->assertOk()
            ->assertSee('Q001')
            ->assertDontSee('Q002');
    }

    public function test_print_page_supports_two_label_sizes(): void
    {
        QrTag::factory()->assigned()->create(['code' => 'Q001']);
        $this->actingAs(User::factory()->owner()->create());

        $this->get('/dashboard/qr/cetak?ukuran=kecil')->assertOk()->assertSee('data-label-size="kecil"', false);
        $this->get('/dashboard/qr/cetak?ukuran=besar')->assertOk()->assertSee('data-label-size="besar"', false);
        $this->get('/dashboard/qr/cetak?ukuran=raksasa')->assertOk()->assertSee('data-label-size="kecil"', false);
    }

    public function test_print_page_with_nothing_to_print_explains_what_to_do(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/qr/cetak')
            ->assertOk()
            ->assertSee('Belum ada QR untuk dicetak');
    }

    public function test_animal_detail_qr_tab_partial_renders_its_mount_point(): void
    {
        $animal = Animal::factory()->available()->create();

        $html = view('pages.dashboard.animals.tabs.qr', ['animal' => $animal])->render();

        $this->assertStringContainsString('animalQrTab', $html);
        $this->assertStringContainsString((string) $animal->id, $html);
        $this->assertStringContainsString('aria-busy', $html);
    }

    public function test_print_page_ignores_malformed_parameters(): void
    {
        QrTag::factory()->assigned()->create(['code' => 'Q001']);
        $this->actingAs(User::factory()->owner()->create());

        $this->get('/dashboard/qr/cetak?ukuran[]=besar')->assertOk()->assertSee('data-label-size="kecil"', false);
        $this->get('/dashboard/qr/cetak?ids[]=abc&ids[]=-3')->assertOk()->assertSee('Belum ada QR untuk dicetak');
        $this->get('/dashboard/qr/cetak?ids=1')->assertOk()->assertSee('Q001');
    }

    public function test_print_page_can_skip_the_first_labels_of_a_used_sticker_sheet(): void
    {
        QrTag::factory()->assigned()->create(['code' => 'Q001']);
        $this->actingAs(User::factory()->owner()->create());

        $this->get('/dashboard/qr/cetak?lewati=3')
            ->assertOk()
            ->assertSee('data-skipped="3"', false)
            ->assertSee('Q001');

        $this->get('/dashboard/qr/cetak?lewati=99')->assertOk()->assertSee('data-skipped="0"', false);
        $this->get('/dashboard/qr/cetak?lewati=abc')->assertOk()->assertSee('data-skipped="0"', false);
    }

    public function test_qr_page_uses_custom_controls_only(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get('/dashboard/qr')
            ->assertOk()
            ->assertSee('data-form-control="number-stepper"', false)
            ->assertDontSee('type="number"', false)
            ->assertDontSee('accent-brand', false)
            ->assertDontSee('overflow-x-auto', false);
    }
}
