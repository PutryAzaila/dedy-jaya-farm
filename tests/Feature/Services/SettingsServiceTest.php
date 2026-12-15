<?php

namespace Tests\Feature\Services;

use App\Models\SiteSetting;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class SettingsServiceTest extends TestCase
{
    use RefreshDatabase;

    private function settings(): SettingsService
    {
        return app(SettingsService::class);
    }

    public function test_returns_configured_defaults_when_nothing_is_stored(): void
    {
        $this->assertSame('Dedy Jaya Farm', $this->settings()->farmName());
        $this->assertNull($this->settings()->whatsapp());
        $this->assertTrue($this->settings()->get('home_show_hero'));
        $this->assertSame([], $this->settings()->get('home_featured_animal_ids'));
        $this->assertFalse($this->settings()->isBookingRequestsEnabled());
    }

    public function test_stored_values_are_cast_to_their_declared_types(): void
    {
        $this->settings()->set([
            'farm_name' => 'Peternakan Makmur',
            'home_show_hero' => false,
            'home_featured_animal_ids' => [3, 1, 2],
            'booking_requests_enabled' => true,
        ]);

        $this->assertSame('Peternakan Makmur', $this->settings()->farmName());
        $this->assertFalse($this->settings()->get('home_show_hero'));
        $this->assertSame([3, 1, 2], $this->settings()->get('home_featured_animal_ids'));
        $this->assertTrue($this->settings()->isBookingRequestsEnabled());
        $this->assertDatabaseHas('site_settings', ['key' => 'home_show_hero', 'value' => '0']);
    }

    public function test_whatsapp_setting_is_normalized_when_saved(): void
    {
        $this->settings()->set(['whatsapp' => '0812-3456-7890']);

        $this->assertSame('6281234567890', $this->settings()->whatsapp());
    }

    public function test_public_url_has_no_trailing_slash_and_falls_back_to_app_url(): void
    {
        config(['app.url' => 'http://farm.test/']);
        $this->assertSame('http://farm.test', $this->settings()->publicUrl());

        $this->settings()->set(['public_url' => 'https://dedyjayafarm.com/']);
        $this->assertSame('https://dedyjayafarm.com', $this->settings()->publicUrl());
    }

    public function test_reads_are_served_from_cache_after_first_load(): void
    {
        $this->settings()->farmName();

        DB::enableQueryLog();
        $this->settings()->farmName();
        $this->settings()->whatsapp();
        $this->settings()->all();

        $this->assertSame([], DB::getQueryLog());
    }

    public function test_saving_flushes_the_cache_so_new_values_are_visible(): void
    {
        $this->assertSame('Dedy Jaya Farm', $this->settings()->farmName());

        $this->settings()->set(['farm_name' => 'Baru']);

        $this->assertSame('Baru', $this->settings()->farmName());
    }

    public function test_setting_null_removes_the_override_and_restores_default(): void
    {
        $this->settings()->set(['farm_name' => 'Baru']);
        $this->settings()->set(['farm_name' => null]);

        $this->assertSame('Dedy Jaya Farm', $this->settings()->farmName());
        $this->assertSame(0, SiteSetting::query()->where('key', 'farm_name')->count());
    }

    public function test_unknown_keys_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->settings()->set(['not_a_setting' => 'x']);
    }

    public function test_setup_is_complete_only_after_being_marked(): void
    {
        $this->assertFalse($this->settings()->isSetupComplete());

        $this->freezeTime();
        $this->settings()->markSetupComplete();

        $this->assertTrue($this->settings()->isSetupComplete());
        $this->assertSame(now()->toIso8601String(), $this->settings()->get('setup_completed_at'));
    }
}
