<?php

namespace Tests\Feature\Services\Setup;

use App\Data\Setup\SetupData;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Services\SettingsService;
use App\Services\Setup\SetupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Repositories\Contracts\SettingRepository;
use Illuminate\Support\Facades\Cache;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class SetupServiceTest extends TestCase
{
    use RefreshDatabase;

    private function data(string $email = 'dedy@contoh.test'): SetupData
    {
        return new SetupData('Peternakan Makmur', null, '6281234567890', 'Boyolali', null, 'Pak Dedy', $email, null, 'SandiKuat!2026');
    }

    public function test_complete_creates_the_owner_saves_the_settings_and_marks_setup_done(): void
    {
        $service = app(SetupService::class);
        $this->assertFalse($service->isComplete());

        $owner = $service->complete($this->data());

        $this->assertTrue($owner->isOwner());
        $this->assertTrue($service->isComplete());
        $this->assertSame('Peternakan Makmur', $service->defaults()['farm_name']);
    }

    public function test_setup_is_atomic_when_saving_the_settings_fails(): void
    {
        $settings = Mockery::mock(SettingsService::class, [app(SettingRepository::class)])->makePartial();
        $settings->shouldReceive('markSetupComplete')->andThrow(new RuntimeException('disk penuh'));
        $this->instance(SettingsService::class, $settings);

        try {
            app(SetupService::class)->complete($this->data());
            $this->fail('The failure must bubble up.');
        } catch (RuntimeException) {
            // expected
        }

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseMissing('site_settings', ['key' => 'farm_name']);
        $this->forgetMock(SettingsService::class);
        $this->assertFalse(app(SettingsService::class)->isSetupComplete());
        $this->assertNotSame('Peternakan Makmur', app(SettingsService::class)->farmName());
    }

    public function test_second_run_and_existing_owner_are_refused(): void
    {
        User::factory()->owner()->create();

        try {
            app(SetupService::class)->complete($this->data('lain@contoh.test'));
            $this->fail('An existing owner must block the setup.');
        } catch (BusinessRuleException $exception) {
            $this->assertArrayHasKey('owner_email', $exception->errors());
        }

        $this->assertDatabaseMissing('users', ['email' => 'lain@contoh.test']);
    }

    public function test_concurrent_run_is_refused_while_the_lock_is_held(): void
    {
        $lock = Cache::lock('farm:setup', 30);
        $lock->get();

        try {
            app(SetupService::class)->complete($this->data());
            $this->fail('A held lock must block the setup.');
        } catch (BusinessRuleException $exception) {
            $this->assertArrayHasKey('setup', $exception->errors());
        } finally {
            $lock->release();
        }

        $this->assertDatabaseCount('users', 0);
    }
}
