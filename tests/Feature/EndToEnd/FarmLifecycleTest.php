<?php

namespace Tests\Feature\EndToEnd;

use App\Models\Animal;
use App\Models\Breed;
use App\Models\HealthRecord;
use App\Models\QrTag;
use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use Database\Seeders\BreedSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Walks one farm through its whole life using only the real HTTP endpoints:
 * setup wizard, login, animals, records, QR, public pages, booking, sale,
 * correction, archive, SEO files and search.
 */
class FarmLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected bool $enforcesSetupGuard = true;

    private const string OWNER_EMAIL = 'dedy@contoh.test';

    private const string PASSWORD = 'SandiKuat!2026';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->withHeader('Referer', config('app.url'));
    }

    private function completeSetup(): User
    {
        $this->postJson('/api/v1/setup', [
            'farm_name' => 'Peternakan Makmur',
            'farm_tagline' => 'Sapi & kambing sehat',
            'whatsapp' => '0812-3456-7890',
            'address' => 'Jl. Desa No. 1, Boyolali',
            'owner_name' => 'Pak Dedy',
            'owner_email' => self::OWNER_EMAIL,
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ])->assertCreated();

        $this->postJson('/api/v1/auth/logout')->assertSuccessful();
        $this->app['auth']->guard('web')->forgetUser();

        return User::query()->where('email', self::OWNER_EMAIL)->sole();
    }

    /**
     * @return array<string, mixed>
     */
    private function animalPayload(string $species, string $breedName, array $overrides = []): array
    {
        return [
            'species' => $species,
            'tag_number' => $species === 'cow' ? 'DJF-001' : 'DJK-001',
            'name' => $species === 'cow' ? 'Bima' : 'Kliwon',
            'breed_id' => Breed::query()->where('species', $species)->where('name', $breedName)->value('id'),
            'gender' => 'jantan',
            'birth_date' => now()->subYears(3)->toDateString(),
            'arrived_at' => now()->subMonths(2)->toDateString(),
            'is_published' => true,
            ...$overrides,
        ];
    }

    public function test_farm_goes_through_its_whole_lifecycle(): void
    {
        // 1. Empty system: everything is guarded by the setup wizard.
        $this->get('/')->assertRedirect('/setup');
        $this->get('/dashboard/masuk')->assertRedirect('/setup');
        $this->get('/setup')->assertOk();

        $owner = $this->completeSetup();
        $this->assertTrue($owner->isOwner());
        $this->get('/setup')->assertNotFound();
        $this->seed(BreedSeeder::class);

        // 2. Owner logs in through the API.
        $this->postJson('/api/v1/auth/login', ['email' => self::OWNER_EMAIL, 'password' => self::PASSWORD])
            ->assertOk()
            ->assertJsonPath('data.is_owner', true);
        $this->getJson('/api/v1/me')->assertSuccessful()->assertJsonPath('data.email', self::OWNER_EMAIL);

        // 3. A cow and a goat.
        $cowId = $this->postJson('/api/v1/animals', $this->animalPayload('cow', 'Limousin', [
            'price_min' => 20_000_000,
            'price_max' => 22_000_000,
        ]))->assertCreated()->json('data.id');
        $goatId = $this->postJson('/api/v1/animals', $this->animalPayload('goat', 'Peranakan Etawa', [
            'gender' => 'betina',
            'birth_date' => now()->subYears(2)->toDateString(),
            'price_min' => 3_000_000,
            'price_max' => 3_500_000,
        ]))->assertCreated()->json('data.id');

        $cow = Animal::query()->findOrFail($cowId);
        $goat = Animal::query()->findOrFail($goatId);
        $this->assertStringStartsWith('/sapi/', parse_url($cow->public_url, PHP_URL_PATH));
        $this->assertStringStartsWith('/kambing/', parse_url($goat->public_url, PHP_URL_PATH));
        $this->assertDatabaseHas('cows', ['animal_id' => $cowId]);
        $this->assertDatabaseHas('goats', ['animal_id' => $goatId]);

        // 4. Record a weight.
        $this->postJson("/api/v1/animals/{$cowId}/weights", ['weighed_at' => now()->subDays(30)->toDateString(), 'weight_kg' => 300])->assertCreated();
        $this->postJson("/api/v1/animals/{$cowId}/weights", ['weighed_at' => now()->toDateString(), 'weight_kg' => 330])->assertCreated();
        $this->getJson("/api/v1/animals/{$cowId}/weights")->assertOk()->assertJsonCount(2, 'data');

        // 5. Schedule a vaccine, then complete it.
        $healthId = $this->postJson("/api/v1/animals/{$cowId}/health-records", [
            'type' => 'scheduled',
            'category' => 'vaccination',
            'title' => 'Vaksin PMK',
            'scheduled_for' => now()->addDays(3)->toDateString(),
        ])->assertCreated()->json('data.id');
        $this->getJson('/api/v1/health-tasks/summary')->assertOk();

        $this->patchJson("/api/v1/health-records/{$healthId}/complete", ['performed_at' => now()->toDateString(), 'cost' => 150_000, 'vet_name' => 'drh. Rahasia'])->assertOk();
        $this->assertDatabaseHas('health_records', ['id' => $healthId, 'cost' => 150_000]);
        $this->assertNotNull(HealthRecord::query()->findOrFail($healthId)->performed_at);

        // 6. Create and assign a QR tag.
        $tagId = $this->postJson('/api/v1/qr-tags', [])->assertCreated()->json('data.id');
        $code = QrTag::query()->findOrFail($tagId)->code;
        $this->postJson("/api/v1/qr-tags/{$tagId}/assign", ['animal_id' => $cowId])->assertSuccessful();
        $this->getJson("/api/v1/animals/{$cowId}/qr-tag")->assertOk();

        // 7. Scanning redirects to the animal page and is logged.
        $this->get("/q/{$code}")->assertRedirect($cow->public_url.'?via=qr');
        $this->assertDatabaseHas('qr_scans', ['qr_tag_id' => $tagId, 'animal_id' => $cowId]);

        // 8. Public page and API show weight + health, never cost or buyers.
        $page = $this->get($cow->public_url)->assertOk()->assertSee('Bima');
        $page->assertDontSee('150.000');

        $publicShow = $this->getJson("/api/v1/public/animals/{$cow->slug}")->assertOk()
            ->assertJsonPath('data.weight_summary.latest_kg', 330)
            ->assertJsonPath('data.weight_summary.records_count', 2);
        $publicHealth = $this->getJson("/api/v1/public/animals/{$cow->slug}/health")->assertOk();
        $this->assertStringContainsString('Vaksin PMK', $publicHealth->getContent());
        $this->getJson("/api/v1/public/animals/{$cow->slug}/weights")->assertOk()->assertJsonCount(2, 'data');
        foreach ([$publicShow->getContent(), $publicHealth->getContent()] as $body) {
            $this->assertStringNotContainsString('150000', $body);
            $this->assertStringNotContainsString('"cost"', $body);
            $this->assertStringNotContainsString('buyer', $body);
        }

        // 9. Online booking is off by default; the owner switches it on, then a buyer asks and the owner confirms.
        $bookingPayload = [
            'animal_slug' => $cow->slug,
            'name' => 'Pak Joko',
            'whatsapp' => '081311112222',
            'address' => 'Jl. Pembeli No. 5',
        ];
        $this->postJson('/api/v1/booking-requests', $bookingPayload)->assertForbidden();
        $this->putJson('/api/v1/settings/booking', ['booking_requests_enabled' => true])->assertOk();
        $this->postJson('/api/v1/booking-requests', $bookingPayload)->assertCreated()->assertJsonPath('data.status', 'pending');
        $this->assertSame('available', $cow->fresh()->status->value);

        $requestId = $this->getJson('/api/v1/booking-requests')->assertOk()->assertJsonCount(1, 'data')->json('data.0.id');
        $this->postJson("/api/v1/booking-requests/{$requestId}/confirm", ['down_payment' => 2_000_000])
            ->assertCreated()
            ->assertJsonPath('data.state', 'active');
        $this->assertSame('booked', $cow->fresh()->status->value);
        $this->get($cow->public_url)->assertOk()->assertSee('Sudah dipesan');
        $this->assertStringNotContainsString('Pak Joko', $this->getJson("/api/v1/public/animals/{$cow->slug}")->getContent());

        // 10. Mark sold: booking converted, QR released.
        $saleId = $this->postJson("/api/v1/animals/{$cowId}/sale", ['sale_amount' => 21_000_000])
            ->assertCreated()
            ->json('data.id');
        $this->assertSame('sold', $cow->fresh()->status->value);
        $this->assertDatabaseMissing('qr_tag_assignments', ['qr_tag_id' => $tagId, 'released_at' => null]);
        $this->getJson("/api/v1/animals/{$cowId}/qr-tag")->assertOk();
        $this->get($cow->public_url)->assertOk()->assertSee('terjual', false);
        $this->get('/terjual')->assertOk()->assertSee('Bima');
        $this->get("/q/{$code}")->assertOk()->assertSee('Tag sedang disiapkan');

        // 11. Owner corrects the sale, which restores the status.
        $this->postJson("/api/v1/sales/{$saleId}/correction", ['reason' => 'Pembeli batal, salah catat'])->assertSuccessful();
        $this->assertSame('booked', $cow->fresh()->status->value);

        // 12. Archive hides the animal publicly, SEO files follow.
        $this->assertStringContainsString($cow->public_url, $this->get('/sitemaps/animals.xml')->getContent());
        $this->assertStringContainsString($cow->slug, $this->get('/llms.txt')->getContent().$this->get('/llms-full.txt')->getContent());

        $this->postJson("/api/v1/animals/{$cowId}/archive", ['reason' => 'mati'])->assertSuccessful();
        $this->get($cow->public_url)->assertNotFound();
        $this->getJson("/api/v1/public/animals/{$cow->slug}")->assertNotFound();
        Cache::flush();
        $this->assertStringNotContainsString($cow->public_url, $this->get('/sitemaps/animals.xml')->getContent());
        $this->assertStringNotContainsString($cow->slug, $this->get('/llms.txt')->getContent().$this->get('/llms-full.txt')->getContent());
        $this->assertStringContainsString($goat->public_url, $this->get('/sitemaps/animals.xml')->getContent());

        $this->postJson("/api/v1/animals/{$cowId}/unarchive")->assertSuccessful();
        Cache::flush();
        $this->get($cow->public_url)->assertOk();

        // 13. Search understands farmer slang.
        $goatHits = $this->getJson('/api/v1/search?q='.rawurlencode('kmb pe jtn murah'))->assertOk()->json('data');
        $this->assertContains($goatId, array_column($goatHits, 'id'));
        $this->assertNotContains($cowId, array_column($goatHits, 'id'));

        $cowHits = $this->getJson('/api/v1/search?q='.rawurlencode('sapi limo 20an jt'))->assertOk()->json('data');
        $this->assertContains($cowId, array_column($cowHits, 'id'));
        $this->assertNotContains($goatId, array_column($cowHits, 'id'));

        $this->get('/cari?q='.rawurlencode('sapi limo 20an jt'))->assertRedirect(url('/sapi').'?q='.rawurlencode('sapi limo 20an jt'));
        $this->get('/sapi?q='.rawurlencode('sapi limo 20an jt'))->assertOk();
    }

    public function test_pekerja_can_record_weights_and_health_but_not_sales_qr_or_settings(): void
    {
        $this->completeSetup();
        $this->seed(BreedSeeder::class);
        $worker = User::factory()->worker()->create();
        $this->assertTrue($worker->roles->contains('slug', Role::WORKER_SLUG));

        $animal = Animal::factory()->cow()->create();
        $tag = QrTag::factory()->create();
        $sale = Sale::factory()->create();

        $this->actingAs($worker);

        $this->getJson("/api/v1/animals/{$animal->id}")->assertOk();
        $this->postJson("/api/v1/animals/{$animal->id}/weights", ['weighed_at' => now()->toDateString(), 'weight_kg' => 310])->assertCreated();
        $this->getJson("/api/v1/animals/{$animal->id}/weights")->assertOk();
        $this->postJson("/api/v1/animals/{$animal->id}/health-records", [
            'type' => 'scheduled', 'category' => 'vaccination', 'title' => 'Vaksin', 'scheduled_for' => now()->addDay()->toDateString(),
        ])->assertCreated();
        $this->getJson("/api/v1/animals/{$animal->id}/health-records")->assertOk();

        $this->postJson("/api/v1/animals/{$animal->id}/sale", ['sale_amount' => 1_000_000, 'buyer_name' => 'A', 'buyer_whatsapp' => '081311112222'])->assertForbidden();
        $this->getJson('/api/v1/sales')->assertForbidden();
        $this->postJson('/api/v1/sales/'.$sale->id.'/correction', ['reason' => 'x'])->assertForbidden();
        $this->postJson('/api/v1/qr-tags', [])->assertForbidden();
        $this->postJson("/api/v1/qr-tags/{$tag->id}/assign", ['animal_id' => $animal->id])->assertForbidden();
        $this->getJson('/api/v1/settings')->assertForbidden();
        $this->putJson('/api/v1/settings/profil', ['farm_name' => 'Dibajak'])->assertForbidden();
        $this->getJson('/api/v1/users')->assertForbidden();
        $this->get('/dashboard/pengaturan')->assertForbidden();
        $this->get('/dashboard/penjualan')->assertForbidden();
        $this->get('/dashboard/qr')->assertForbidden();
        $this->get('/dashboard/catat/timbang')->assertOk();
    }
}
