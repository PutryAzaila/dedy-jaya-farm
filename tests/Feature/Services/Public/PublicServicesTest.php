<?php

namespace Tests\Feature\Services\Public;

use App\Models\Animal;
use App\Models\HealthRecord;
use App\Models\WeightRecord;
use App\Services\Public\ContactPageService;
use App\Services\Public\PublicCatalogService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class PublicServicesTest extends TestCase
{
    use RefreshDatabase;

    private function catalog(): PublicCatalogService
    {
        return app(PublicCatalogService::class);
    }

    public function test_hidden_animals_are_not_found(): void
    {
        $visible = Animal::factory()->cow()->create(['is_published' => true]);
        $draft = Animal::factory()->cow()->unpublished()->create();

        $this->assertTrue($visible->is($this->catalog()->findVisible($visible->slug)));
        $this->expectException(NotFoundHttpException::class);
        $this->catalog()->findVisible($draft->slug);
    }

    public function test_weight_summary_reports_gain_and_average_daily_gain(): void
    {
        $animal = Animal::factory()->cow()->create();
        WeightRecord::factory()->for($animal)->create(['weighed_at' => '2026-01-01', 'weight_kg' => 300]);
        WeightRecord::factory()->for($animal)->create(['weighed_at' => '2026-01-11', 'weight_kg' => 315.5]);

        $summary = $this->catalog()->weightSummary($animal->fresh());

        $this->assertSame(300.0, $summary['first_kg']);
        $this->assertSame(315.5, $summary['latest_kg']);
        $this->assertSame(15.5, $summary['gain_kg']);
        $this->assertSame(10, $summary['days']);
        $this->assertSame(1.55, $summary['average_daily_gain_kg']);
        $this->assertSame('2026-01-11', $summary['latest_at']);
    }

    public function test_weight_summary_of_one_or_no_weighing(): void
    {
        $animal = Animal::factory()->cow()->create();

        $this->assertSame(0, $this->catalog()->weightSummary($animal)['records_count']);

        $single = Animal::factory()->cow()->create();
        WeightRecord::factory()->for($single)->create(['weight_kg' => 280]);
        $summary = $this->catalog()->weightSummary($single->fresh());
        $this->assertNull($summary['gain_kg']);
        $this->assertNull($summary['average_daily_gain_kg']);
    }

    public function test_private_health_records_are_never_public_and_the_next_task_is_open(): void
    {
        $animal = Animal::factory()->goat()->create();
        HealthRecord::factory()->for($animal)->private()->done()->create(['title' => 'Rahasia']);
        HealthRecord::factory()->for($animal)->done()->create(['title' => 'Vaksin']);
        HealthRecord::factory()->for($animal)->scheduled(now()->addWeek())->create(['title' => 'Obat cacing']);

        $titles = $this->catalog()->health($animal)->pluck('title')->all();

        $this->assertNotContains('Rahasia', $titles);
        $this->assertContains('Vaksin', $titles);
        $this->assertSame('Obat cacing', $this->catalog()->nextHealthTask($animal)?->title);
    }

    public function test_featured_falls_back_to_the_newest_available_animals(): void
    {
        $chosen = Animal::factory()->cow()->create(['is_published' => true]);
        Animal::factory()->cow()->count(2)->create(['is_published' => true]);

        $this->assertCount(3, $this->catalog()->featured());

        app(SettingsService::class)->set(['home_featured_animal_ids' => [$chosen->id, $chosen->id, 0]]);
        $this->assertSame([$chosen->id], $this->catalog()->featured()->pluck('id')->all());
    }

    public function test_booking_requests_only_for_available_animals_when_switched_on(): void
    {
        $available = Animal::factory()->cow()->create();
        $booked = Animal::factory()->cow()->booked()->create();

        $this->assertFalse($this->catalog()->isBookingRequestAllowed($available));

        app(SettingsService::class)->set(['booking_requests_enabled' => true]);
        $this->assertTrue($this->catalog()->isBookingRequestAllowed($available));
        $this->assertFalse($this->catalog()->isBookingRequestAllowed($booked));
    }

    public function test_whatsapp_link_needs_a_number_and_carries_the_animal_message(): void
    {
        $animal = Animal::factory()->cow()->create(['tag_number' => 'DJF-77']);

        app(SettingsService::class)->set(['whatsapp' => null]);
        $this->assertNull($this->catalog()->whatsappUrl('Halo'));

        app(SettingsService::class)->set(['whatsapp' => '081234567890', 'farm_name' => 'Dedy Jaya Farm']);
        $message = $this->catalog()->whatsappMessage($animal);
        $this->assertStringContainsString('Halo Dedy Jaya Farm', $message);
        $this->assertStringContainsString('nomor DJF-77', $message);
        $this->assertStringContainsString($animal->public_url, $message);
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', (string) $this->catalog()->whatsappUrl($message));
    }

    public function test_contact_page_without_whatsapp_or_phone_has_no_buttons_but_keeps_the_message(): void
    {
        app(SettingsService::class)->set(['whatsapp' => null, 'contact_phone' => null, 'farm_name' => 'Dedy Jaya Farm']);

        $page = app(ContactPageService::class)->page();

        $this->assertNull($page['whatsapp']);
        $this->assertNull($page['phone']);
        $this->assertStringStartsWith('Halo Dedy Jaya Farm,', $page['whatsappMessage']);
    }

    public function test_contact_page_builds_whatsapp_phone_and_opening_hours(): void
    {
        app(SettingsService::class)->set(['whatsapp' => '081234567890', 'contact_phone' => '(0251) 123-456', 'opening_hours' => 'Senin–Sabtu 07.00–16.00, Minggu tutup', 'booking_requests_enabled' => true]);

        $page = app(ContactPageService::class)->page();

        $this->assertSame('0812-3456-7890', $page['whatsapp']['display']);
        $this->assertStringContainsString(rawurlencode('rencana berkunjung'), $page['whatsapp']['url']);
        $this->assertSame('tel:0251123456', $page['phone']['href']);
        $this->assertStringContainsString('Minggu tutup', $page['visitSteps'][0]['text']);
        $this->assertStringContainsString('Ajukan booking', $page['faq'][1]['answer']);
        $this->assertCount(4, $page['buySteps']);
    }
}
