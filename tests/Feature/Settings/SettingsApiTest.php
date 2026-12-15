<?php

namespace Tests\Feature\Settings;

use App\Models\Animal;
use App\Models\AnimalPhoto;
use App\Models\QrTag;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsApiTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->owner()->create();
    }

    private function settings(): SettingsService
    {
        return app(SettingsService::class);
    }

    /**
     * @return array<string, mixed>
     */
    private function validHome(array $overrides = []): array
    {
        return array_merge([
            'hero_eyebrow' => 'Peternakan keluarga',
            'hero_title' => 'Sapi sehat untuk qurban',
            'hero_description' => 'Semua ternak tercatat rapi.',
            'home_show_hero' => true,
            'home_show_traceability' => true,
            'home_show_featured' => true,
            'home_show_care_story' => false,
            'home_show_contact' => true,
            'home_featured_animal_ids' => [],
        ], $overrides);
    }

    public function test_guest_receives_401(): void
    {
        $this->getJson('/api/v1/settings')->assertUnauthorized();
        $this->putJson('/api/v1/settings/profil', ['farm_name' => 'X'])->assertUnauthorized();
        $this->getJson('/api/v1/settings/featured-animals')->assertUnauthorized();
        $this->postJson('/api/v1/settings/logo')->assertUnauthorized();
        $this->deleteJson('/api/v1/settings/logo')->assertUnauthorized();
    }

    public function test_worker_cannot_search_featured_animals(): void
    {
        Animal::factory()->available()->create();

        $this->actingAs(User::factory()->worker()->create())
            ->getJson('/api/v1/settings/featured-animals')
            ->assertForbidden();
    }

    public function test_deactivated_owner_cannot_change_settings(): void
    {
        $this->settings()->set(['booking_requests_enabled' => true]);

        $this->actingAs(User::factory()->owner()->inactive()->create())
            ->putJson('/api/v1/settings/booking', ['booking_requests_enabled' => false])
            ->assertUnauthorized();

        $this->assertTrue($this->settings()->isBookingRequestsEnabled());
    }

    public function test_worker_cannot_read_or_change_settings(): void
    {
        $worker = User::factory()->worker()->create();

        $this->actingAs($worker)->getJson('/api/v1/settings')->assertForbidden();
        $this->actingAs($worker)->putJson('/api/v1/settings/profil', ['farm_name' => 'Baru'])->assertForbidden();
        $this->assertSame('Dedy Jaya Farm', $this->settings()->farmName());
    }

    public function test_owner_reads_every_group_with_current_values(): void
    {
        $this->settings()->set(['farm_name' => 'Farm Uji', 'whatsapp' => '081234567890', 'booking_requests_enabled' => true]);

        $this->actingAs($this->owner())->getJson('/api/v1/settings')
            ->assertOk()
            ->assertJsonPath('data.profil.farm_name', 'Farm Uji')
            ->assertJsonPath('data.profil.logo_url', null)
            ->assertJsonPath('data.kontak.whatsapp', '0812-3456-7890')
            ->assertJsonPath('data.beranda.home_show_hero', true)
            ->assertJsonPath('data.beranda.featured_animals', [])
            ->assertJsonPath('data.alamat-web-qr.public_url', null)
            ->assertJsonPath('data.alamat-web-qr.effective_public_url', rtrim(config('app.url'), '/'))
            ->assertJsonPath('data.booking.booking_requests_enabled', true)
            ->assertJsonStructure(['data' => [
                'profil' => ['farm_name', 'farm_tagline', 'about_title', 'about_description', 'logo_url'],
                'kontak' => ['whatsapp', 'address', 'google_maps_url', 'instagram_url', 'contact_phone', 'contact_email', 'opening_hours'],
                'beranda' => ['hero_eyebrow', 'hero_title', 'hero_description', 'home_show_hero', 'home_show_traceability', 'home_show_featured', 'home_show_care_story', 'home_show_contact', 'home_featured_animal_ids', 'featured_animals'],
                'alamat-web-qr' => ['public_url', 'effective_public_url', 'sample_qr_url', 'qr_tags_count'],
                'booking' => ['booking_requests_enabled', 'pending_requests_count'],
            ]]);
    }

    public function test_unknown_group_returns_404(): void
    {
        $this->actingAs($this->owner())->putJson('/api/v1/settings/rahasia', ['farm_name' => 'X'])->assertNotFound();
    }

    public function test_profile_is_saved_and_cache_is_refreshed(): void
    {
        $this->settings()->farmName();

        $this->actingAs($this->owner())->putJson('/api/v1/settings/profil', [
            'farm_name' => '  Dedy Jaya Farm Baru ',
            'farm_tagline' => 'Sapi & kambing sehat',
            'about_title' => null,
            'about_description' => 'Kami beternak sejak 2010.',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Profil peternakan sudah disimpan.')
            ->assertJsonPath('data.farm_name', 'Dedy Jaya Farm Baru');

        $this->assertSame('Dedy Jaya Farm Baru', $this->settings()->farmName());
        $this->assertSame('Kami beternak sejak 2010.', $this->settings()->get('about_description'));
    }

    public function test_profile_requires_farm_name_in_indonesian(): void
    {
        $this->actingAs($this->owner())->putJson('/api/v1/settings/profil', ['farm_name' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['farm_name' => 'Nama peternakan wajib diisi.']);

        $this->actingAs($this->owner())->putJson('/api/v1/settings/profil', ['farm_name' => str_repeat('a', 81)])
            ->assertJsonValidationErrors(['farm_name' => 'Nama peternakan paling banyak 80 huruf.']);
    }

    public function test_fields_of_another_group_are_rejected(): void
    {
        $this->actingAs($this->owner())->putJson('/api/v1/settings/profil', ['farm_name' => 'Baru', 'whatsapp' => '0812'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['whatsapp']);
    }

    public function test_contact_normalises_whatsapp_number(): void
    {
        $this->actingAs($this->owner())->putJson('/api/v1/settings/kontak', [
            'whatsapp' => '0812-3456-7890',
            'address' => 'Jl. Raya Sukamaju No. 5, Bogor',
            'google_maps_url' => 'https://maps.app.goo.gl/abc123',
            'instagram_url' => 'https://www.instagram.com/dedyjayafarm',
            'contact_phone' => '0251 123456',
            'contact_email' => 'halo@dedyjayafarm.test',
            'opening_hours' => 'Setiap hari 07.00–17.00',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Kontak sudah disimpan.')
            ->assertJsonPath('data.whatsapp', '0812-3456-7890');

        $this->assertSame('6281234567890', $this->settings()->whatsapp());
    }

    public function test_contact_validation_messages(): void
    {
        $this->actingAs($this->owner())->putJson('/api/v1/settings/kontak', [
            'whatsapp' => '12ab',
            'address' => '',
            'google_maps_url' => 'https://evil.example.com/maps',
            'instagram_url' => 'https://facebook.com/dedy',
            'contact_email' => 'bukan-email',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'whatsapp' => 'Nomor WhatsApp tidak valid. Contoh: 0812-3456-7890.',
                'address' => 'Alamat peternakan wajib diisi.',
                'google_maps_url' => 'Tautan Google Maps tidak valid. Salin tautan dari tombol "Bagikan" di Google Maps.',
                'instagram_url' => 'Tautan Instagram tidak valid. Contoh: https://instagram.com/namaakun.',
                'contact_email' => 'Alamat email tidak valid.',
            ]);
    }

    public function test_optional_contact_links_may_be_cleared(): void
    {
        $this->settings()->set(['google_maps_url' => 'https://maps.app.goo.gl/abc']);

        $this->actingAs($this->owner())->putJson('/api/v1/settings/kontak', [
            'whatsapp' => '6281234567890',
            'address' => 'Bogor',
            'google_maps_url' => null,
        ])->assertOk();

        $this->assertNull($this->settings()->get('google_maps_url'));
    }

    public function test_home_page_settings_keep_featured_order(): void
    {
        $first = Animal::factory()->available()->create();
        $second = Animal::factory()->available()->create();

        $this->actingAs($this->owner())->putJson('/api/v1/settings/beranda', $this->validHome([
            'home_featured_animal_ids' => [$second->id, $first->id],
        ]))
            ->assertOk()
            ->assertJsonPath('message', 'Tampilan beranda sudah disimpan.')
            ->assertJsonPath('data.home_featured_animal_ids', [$second->id, $first->id])
            ->assertJsonPath('data.featured_animals.*.id', [$second->id, $first->id])
            ->assertJsonPath('data.home_show_care_story', false);

        $this->assertSame([$second->id, $first->id], $this->settings()->get('home_featured_animal_ids'));
        $this->assertFalse($this->settings()->get('home_show_care_story'));
    }

    public function test_featured_animal_that_was_deleted_is_dropped_so_the_tab_can_still_be_saved(): void
    {
        $kept = Animal::factory()->available()->create();
        $deleted = Animal::factory()->available()->create();
        $this->settings()->set(['home_featured_animal_ids' => [$deleted->id, $kept->id]]);
        $deleted->delete();

        $response = $this->actingAs($this->owner())->getJson('/api/v1/settings')
            ->assertOk()
            ->assertJsonPath('data.beranda.home_featured_animal_ids', [$kept->id])
            ->assertJsonPath('data.beranda.featured_animals.*.id', [$kept->id]);

        $this->actingAs($this->owner())->putJson('/api/v1/settings/beranda', $this->validHome([
            'home_featured_animal_ids' => $response->json('data.beranda.home_featured_animal_ids'),
        ]))->assertOk();
    }

    public function test_featured_animal_cover_uses_the_public_thumbnail_never_the_private_original(): void
    {
        $animal = Animal::factory()->available()->create();
        $photo = AnimalPhoto::factory()->cover()->for($animal)->create();
        $unprocessed = Animal::factory()->available()->create();
        AnimalPhoto::factory()->cover()->unprocessed()->for($unprocessed)->create();
        $this->settings()->set(['home_featured_animal_ids' => [$animal->id, $unprocessed->id]]);

        $this->actingAs($this->owner())->getJson('/api/v1/settings')
            ->assertOk()
            ->assertJsonPath('data.beranda.featured_animals.0.cover_url', Storage::disk('public')->url($photo->variants['thumb']))
            ->assertJsonPath('data.beranda.featured_animals.1.cover_url', null);
    }

    public function test_featured_animals_must_be_available_published_distinct_and_at_most_nine(): void
    {
        $sold = Animal::factory()->sold()->create();
        $hidden = Animal::factory()->available()->unpublished()->create();
        $available = Animal::factory()->available()->create();

        $this->actingAs($this->owner())->putJson('/api/v1/settings/beranda', $this->validHome([
            'home_featured_animal_ids' => [$sold->id, $hidden->id, $available->id, $available->id],
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'home_featured_animal_ids.0' => 'Ternak unggulan harus ternak yang tersedia dan tampil di website.',
                'home_featured_animal_ids.1' => 'Ternak unggulan harus ternak yang tersedia dan tampil di website.',
                'home_featured_animal_ids.2' => 'Ternak unggulan tidak boleh dipilih dua kali.',
            ]);

        $ids = Animal::factory()->available()->count(10)->create()->pluck('id')->all();

        $this->actingAs($this->owner())->putJson('/api/v1/settings/beranda', $this->validHome(['home_featured_animal_ids' => $ids]))
            ->assertJsonValidationErrors(['home_featured_animal_ids' => 'Pilih paling banyak 9 ternak unggulan.']);
    }

    public function test_home_texts_are_required(): void
    {
        $this->actingAs($this->owner())->putJson('/api/v1/settings/beranda', $this->validHome(['hero_title' => '']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['hero_title' => 'Judul besar wajib diisi.']);
    }

    public function test_public_url_is_normalised_on_first_save(): void
    {
        $this->actingAs($this->owner())->putJson('/api/v1/settings/alamat-web-qr', ['public_url' => 'https://dedyjayafarm.com/'])
            ->assertOk()
            ->assertJsonPath('message', 'Alamat website sudah disimpan.')
            ->assertJsonPath('data.public_url', 'https://dedyjayafarm.com')
            ->assertJsonPath('data.sample_qr_url', 'https://dedyjayafarm.com/q/Q001');

        $this->assertSame('https://dedyjayafarm.com', $this->settings()->publicUrl());
    }

    public function test_sample_qr_url_uses_an_existing_tag_code(): void
    {
        $this->settings()->set(['public_url' => 'https://dedyjayafarm.com']);
        QrTag::factory()->create(['code' => 'Q042']);

        $this->actingAs($this->owner())->getJson('/api/v1/settings')
            ->assertJsonPath('data.alamat-web-qr.sample_qr_url', 'https://dedyjayafarm.com/q/Q042')
            ->assertJsonPath('data.alamat-web-qr.qr_tags_count', 1);
    }

    public function test_public_url_must_be_a_plain_domain(): void
    {
        foreach ([
            'dedyjayafarm',
            'ftp://dedyjayafarm.com',
            'https://dedyjayafarm.com/katalog',
            'https://dedyjayafarm.com?a=1',
            'https://user:pass@dedyjayafarm.com',
        ] as $url) {
            $this->actingAs($this->owner())->putJson('/api/v1/settings/alamat-web-qr', ['public_url' => $url])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['public_url' => 'Masukkan alamat website saja, contoh: https://dedyjayafarm.com (tanpa /halaman di belakangnya).']);
        }
    }

    public function test_changing_an_existing_public_url_requires_confirmation(): void
    {
        $this->settings()->set(['public_url' => 'https://lama.com']);

        $this->actingAs($this->owner())->putJson('/api/v1/settings/alamat-web-qr', ['public_url' => 'https://baru.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['confirm_change' => 'Centang konfirmasi dulu: QR yang sudah tercetak akan mengarah ke alamat baru ini.']);

        $this->assertSame('https://lama.com', $this->settings()->publicUrl());

        $this->actingAs($this->owner())->putJson('/api/v1/settings/alamat-web-qr', ['public_url' => 'https://baru.com', 'confirm_change' => true])
            ->assertOk();

        $this->assertSame('https://baru.com', $this->settings()->publicUrl());
    }

    public function test_saving_the_same_public_url_needs_no_confirmation(): void
    {
        $this->settings()->set(['public_url' => 'https://lama.com']);

        $this->actingAs($this->owner())->putJson('/api/v1/settings/alamat-web-qr', ['public_url' => 'https://lama.com/'])
            ->assertOk();
    }

    public function test_booking_requests_can_be_switched_on_and_off(): void
    {
        $this->actingAs($this->owner())->putJson('/api/v1/settings/booking', ['booking_requests_enabled' => true])
            ->assertOk()
            ->assertJsonPath('message', 'Booking online sudah dinyalakan.')
            ->assertJsonPath('data.booking_requests_enabled', true);

        $this->assertTrue($this->settings()->isBookingRequestsEnabled());

        $this->actingAs($this->owner())->putJson('/api/v1/settings/booking', ['booking_requests_enabled' => false])
            ->assertOk()
            ->assertJsonPath('message', 'Booking online sudah dimatikan.');

        $this->assertFalse($this->settings()->isBookingRequestsEnabled());
    }

    public function test_booking_toggle_is_required(): void
    {
        $this->actingAs($this->owner())->putJson('/api/v1/settings/booking', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['booking_requests_enabled' => 'Pilih nyala atau mati.']);
    }

    public function test_featured_animal_candidates_lists_available_published_animals(): void
    {
        $match = Animal::factory()->cow()->available()->create(['name' => 'Gatotkaca']);
        Animal::factory()->cow()->sold()->create(['name' => 'Gatot Terjual']);
        Animal::factory()->cow()->available()->unpublished()->create(['name' => 'Gatot Sembunyi']);
        Animal::factory()->cow()->available()->create(['name' => 'Bima']);

        $this->actingAs($this->owner())->getJson('/api/v1/settings/featured-animals?q=gatot')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id)
            ->assertJsonPath('data.0.display_name', 'Gatotkaca');

        $this->actingAs(User::factory()->worker()->create())->getJson('/api/v1/settings/featured-animals')->assertForbidden();
    }
}
