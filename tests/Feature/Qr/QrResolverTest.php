<?php

namespace Tests\Feature\Qr;

use App\Enums\ArchiveReason;
use App\Models\Animal;
use App\Models\QrTag;
use App\Models\QrTagAssignment;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrResolverTest extends TestCase
{
    use RefreshDatabase;

    public function test_scanning_an_attached_tag_redirects_to_the_animal_page_with_the_qr_flag(): void
    {
        $animal = Animal::factory()->cow()->available()->create();
        $tag = QrTag::factory()->assigned($animal)->create(['code' => 'Q001']);

        $this->get('/q/Q001')
            ->assertFound()
            ->assertRedirect($animal->public_url.'?via=qr');

        $this->assertDatabaseHas('qr_scans', ['qr_tag_id' => $tag->id, 'animal_id' => $animal->id]);
    }

    public function test_booked_animal_still_opens_its_page(): void
    {
        $animal = Animal::factory()->goat()->booked()->create();
        QrTag::factory()->assigned($animal)->create(['code' => 'Q002']);

        $this->get('/q/Q002')->assertRedirect($animal->public_url.'?via=qr');
    }

    public function test_tag_left_on_a_sold_animal_opens_its_sold_page(): void
    {
        $animal = Animal::factory()->sold()->create();
        $tag = QrTag::factory()->create(['code' => 'Q003']);
        QrTagAssignment::factory()->create(['qr_tag_id' => $tag->id, 'animal_id' => $animal->id]);

        $this->get('/q/Q003')->assertRedirect($animal->public_url.'?via=qr');
    }

    public function test_code_is_case_insensitive(): void
    {
        $animal = Animal::factory()->available()->create();
        QrTag::factory()->assigned($animal)->create(['code' => 'Q010']);

        $this->get('/q/q010')->assertRedirect($animal->public_url.'?via=qr');
    }

    public function test_free_tag_shows_the_friendly_preparing_page_with_whatsapp(): void
    {
        app(SettingsService::class)->set(['whatsapp' => '081234567890', 'farm_name' => 'Peternakan Uji']);
        $tag = QrTag::factory()->create(['code' => 'Q020']);

        $this->get('/q/Q020')
            ->assertOk()
            ->assertViewIs('pages.public.qr-unassigned')
            ->assertSee('Tag sedang disiapkan')
            ->assertSee('Q020')
            ->assertSee('wa.me/6281234567890', false)
            ->assertSee('noindex', false);

        $this->assertDatabaseHas('qr_scans', ['qr_tag_id' => $tag->id, 'animal_id' => null]);
    }

    public function test_tag_on_a_hidden_animal_shows_the_preparing_page(): void
    {
        $unpublished = Animal::factory()->unpublished()->create();
        QrTag::factory()->assigned($unpublished)->create(['code' => 'Q030']);

        $archived = Animal::factory()->archived(ArchiveReason::Other)->create();
        $tag = QrTag::factory()->create(['code' => 'Q031']);
        QrTagAssignment::factory()->create(['qr_tag_id' => $tag->id, 'animal_id' => $archived->id]);

        $trashed = Animal::factory()->available()->create();
        QrTag::factory()->assigned($trashed)->create(['code' => 'Q032']);
        $trashed->delete();

        foreach (['Q030', 'Q031', 'Q032'] as $code) {
            $this->get("/q/{$code}")->assertOk()->assertViewIs('pages.public.qr-unassigned');
        }
    }

    public function test_unknown_code_is_a_qr_not_recognised_404(): void
    {
        $this->get('/q/ZZ999')
            ->assertNotFound()
            ->assertSee('QR tidak dikenali');

        $this->assertDatabaseCount('qr_scans', 0);
    }

    public function test_repeated_scans_by_the_same_visitor_are_counted_once_for_ten_minutes(): void
    {
        $tag = QrTag::factory()->assigned()->create(['code' => 'Q040']);

        $this->get('/q/Q040');
        $this->get('/q/Q040');
        $this->assertSame(1, $tag->scans()->count());

        $this->travel(11)->minutes();
        $this->get('/q/Q040');
        $this->assertSame(2, $tag->scans()->count());
    }

    public function test_link_preview_bots_are_not_counted(): void
    {
        QrTag::factory()->assigned()->create(['code' => 'Q050']);

        $this->withHeader('User-Agent', 'WhatsApp/2.23.20.0 A')->get('/q/Q050')->assertFound();
        $this->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1)')->get('/q/Q050')->assertFound();

        $this->assertDatabaseCount('qr_scans', 0);
    }

    public function test_resolver_route_is_named(): void
    {
        $this->assertSame(url('/q/Q001'), route('qr.resolve', 'Q001'));
    }

    public function test_resolver_is_rate_limited_per_visitor(): void
    {
        QrTag::factory()->create(['code' => 'Q060']);

        for ($attempt = 1; $attempt <= 120; $attempt++) {
            $this->get('/q/Q060')->assertOk();
        }

        $this->get('/q/Q060')->assertTooManyRequests();
    }
}
