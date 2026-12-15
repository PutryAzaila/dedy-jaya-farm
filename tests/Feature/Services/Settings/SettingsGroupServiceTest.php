<?php

namespace Tests\Feature\Services\Settings;

use App\Enums\SettingsGroup;
use App\Exceptions\BusinessRuleException;
use App\Models\Animal;
use App\Models\BookingRequest;
use App\Models\QrTag;
use App\Services\Settings\SettingsGroupService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsGroupServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): SettingsGroupService
    {
        return app(SettingsGroupService::class);
    }

    public function test_every_group_is_returned_with_its_derived_values(): void
    {
        app(SettingsService::class)->set(['whatsapp' => '6281234567890']);
        QrTag::factory()->create(['code' => 'Q007']);
        BookingRequest::factory()->count(2)->create();

        $all = $this->service()->all();

        $this->assertSame(array_map(fn (SettingsGroup $group): string => $group->value, SettingsGroup::cases()), array_keys($all));
        $this->assertSame('0812-3456-7890', $all['kontak']['whatsapp']);
        $this->assertStringContainsString('6281234567890', $all['kontak']['whatsapp_link']);
        $this->assertStringEndsWith('/q/Q007', $all['alamat-web-qr']['sample_qr_url']);
        $this->assertSame(1, $all['alamat-web-qr']['qr_tags_count']);
        $this->assertSame(2, $all['booking']['pending_requests_count']);
        $this->assertArrayHasKey('logo_url', $all['profil']);
    }

    public function test_sample_qr_url_falls_back_to_the_first_code_when_there_are_no_tags(): void
    {
        config(['farm.qr.code_prefix' => 'Q', 'farm.qr.code_min_digits' => 3]);

        $this->assertStringEndsWith('/q/Q001', $this->service()->values(SettingsGroup::PublicUrl)['sample_qr_url']);
    }

    public function test_update_only_touches_keys_of_its_group(): void
    {
        app(SettingsService::class)->set(['address' => 'Lama']);

        $this->service()->update(SettingsGroup::Profile, ['farm_name' => 'Baru', 'address' => 'Diselundupkan']);

        $this->assertSame('Baru', app(SettingsService::class)->farmName());
        $this->assertSame('Lama', app(SettingsService::class)->get('address'));
    }

    public function test_first_public_url_needs_no_confirmation_but_a_change_does(): void
    {
        $this->service()->update(SettingsGroup::PublicUrl, ['public_url' => 'https://lama.com/']);
        $this->assertSame('https://lama.com', app(SettingsService::class)->publicUrl());

        try {
            $this->service()->update(SettingsGroup::PublicUrl, ['public_url' => 'https://baru.com']);
            $this->fail('Changing the printed QR target needs confirmation.');
        } catch (BusinessRuleException $exception) {
            $this->assertArrayHasKey('confirm_change', $exception->errors());
        }

        $this->service()->update(SettingsGroup::PublicUrl, ['public_url' => 'https://lama.com']);
        $this->service()->update(SettingsGroup::PublicUrl, ['public_url' => 'https://baru.com', 'confirm_change' => true]);
        $this->assertSame('https://baru.com', app(SettingsService::class)->publicUrl());
    }

    public function test_featured_ids_are_stored_as_integers_and_deleted_animals_are_dropped(): void
    {
        $kept = Animal::factory()->cow()->create(['is_published' => true]);
        $gone = Animal::factory()->cow()->create(['is_published' => true]);

        $this->service()->update(SettingsGroup::Home, ['home_featured_animal_ids' => [(string) $gone->id, (string) $kept->id]]);
        $this->assertSame([$gone->id, $kept->id], app(SettingsService::class)->get('home_featured_animal_ids'));

        $gone->delete();

        $this->assertSame([$kept->id], $this->service()->values(SettingsGroup::Home)['home_featured_animal_ids']);
    }

    public function test_replacing_the_logo_deletes_the_previous_file_and_removing_clears_it(): void
    {
        Storage::fake('public');

        $first = $this->service()->replaceLogo(UploadedFile::fake()->image('a.png', 1600, 400));
        $firstPath = app(SettingsService::class)->get('logo_path');
        Storage::disk('public')->assertExists($firstPath);
        [$width] = getimagesizefromstring(Storage::disk('public')->get($firstPath));
        $this->assertLessThanOrEqual(SettingsGroupService::LOGO_MAX_SIZE, $width);
        $this->assertNotNull($first['logo_url']);

        $this->service()->replaceLogo(UploadedFile::fake()->image('b.png', 200, 200));
        Storage::disk('public')->assertMissing($firstPath);

        $this->assertNull($this->service()->removeLogo()['logo_url']);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_unreadable_logo_is_refused_and_keeps_the_old_one(): void
    {
        Storage::fake('public');
        $this->service()->replaceLogo(UploadedFile::fake()->image('a.png', 200, 200));
        $path = app(SettingsService::class)->get('logo_path');

        try {
            $this->service()->replaceLogo(UploadedFile::fake()->createWithContent('rusak.png', 'bukan gambar'));
            $this->fail('An unreadable logo must be refused.');
        } catch (BusinessRuleException $exception) {
            $this->assertSame(['logo' => ['Gambar logo tidak bisa dibaca. Coba pilih gambar lain.']], $exception->errors());
        }

        $this->assertSame($path, app(SettingsService::class)->get('logo_path'));
        Storage::disk('public')->assertExists($path);
    }
}
