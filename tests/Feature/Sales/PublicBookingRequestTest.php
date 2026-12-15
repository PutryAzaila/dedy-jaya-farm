<?php

namespace Tests\Feature\Sales;

use App\Enums\BookingRequestStatus;
use App\Models\Animal;
use App\Models\BookingRequest;
use App\Models\Buyer;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicBookingRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(SettingsService::class)->set(['booking_requests_enabled' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Animal $animal, array $overrides = []): array
    {
        return array_merge([
            'animal_slug' => $animal->slug,
            'name' => 'Pak Joko',
            'whatsapp' => '0813 1111 2222',
            'address' => 'Desa Mekarsari',
            'message' => 'Bisa diantar hari Sabtu?',
        ], $overrides);
    }

    public function test_visitor_requests_a_booking_for_an_available_animal(): void
    {
        $animal = Animal::factory()->create(['name' => 'Bima']);

        $this->postJson('/api/v1/booking-requests', $this->payload($animal))
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.animal_name', 'Bima')
            ->assertJsonPath('message', 'Permintaan booking terkirim. Kami akan menghubungi Anda lewat WhatsApp.')
            ->assertJsonMissingPath('data.buyer');

        $request = BookingRequest::query()->sole();
        $this->assertSame(BookingRequestStatus::Pending, $request->status);
        $this->assertSame($animal->id, $request->animal_id);
        $this->assertSame('Bisa diantar hari Sabtu?', $request->message);
        $this->assertDatabaseHas('buyers', ['whatsapp' => '6281311112222', 'name' => 'Pak Joko', 'address' => 'Desa Mekarsari']);
    }

    public function test_request_does_not_change_the_animal_status(): void
    {
        $animal = Animal::factory()->create();

        $this->postJson('/api/v1/booking-requests', $this->payload($animal))->assertCreated();

        $this->assertSame('available', $animal->fresh()->status->value);
    }

    public function test_returning_buyer_does_not_overwrite_saved_name_and_address(): void
    {
        $buyer = Buyer::factory()->create(['name' => 'H. Joko Santoso', 'whatsapp' => '6281311112222', 'address' => 'Alamat lengkap']);
        $animal = Animal::factory()->create();

        $this->postJson('/api/v1/booking-requests', $this->payload($animal, ['name' => 'joko']))->assertCreated();

        $this->assertSame('H. Joko Santoso', $buyer->fresh()->name);
        $this->assertSame('Alamat lengkap', $buyer->fresh()->address);
        $this->assertSame($buyer->id, BookingRequest::query()->sole()->buyer_id);
    }

    public function test_feature_disabled_returns_403_with_friendly_message(): void
    {
        app(SettingsService::class)->set(['booking_requests_enabled' => false]);
        $animal = Animal::factory()->create();

        $this->postJson('/api/v1/booking-requests', $this->payload($animal))
            ->assertForbidden()
            ->assertJsonPath('message', 'Booking online sedang ditutup. Silakan hubungi kami lewat WhatsApp.');

        $this->assertSame(0, BookingRequest::query()->count());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function notOpenAnimals(): array
    {
        return [
            'sold' => ['sold'],
            'archived' => ['archived'],
            'unpublished' => ['unpublished'],
        ];
    }

    #[DataProvider('notOpenAnimals')]
    public function test_hidden_or_sold_animals_cannot_be_requested(string $state): void
    {
        $animal = Animal::factory()->{$state}()->create();

        $this->postJson('/api/v1/booking-requests', $this->payload($animal))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['animal_slug' => 'Ternak ini sudah tidak tersedia.']);
    }

    public function test_booked_animal_gets_a_specific_message(): void
    {
        $animal = Animal::factory()->booked()->create();

        $this->postJson('/api/v1/booking-requests', $this->payload($animal))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['animal_slug' => 'Maaf, ternak ini baru saja dipesan pembeli lain.']);
    }

    public function test_trashed_or_unknown_animal_is_rejected(): void
    {
        $animal = Animal::factory()->create();
        $animal->delete();

        $this->postJson('/api/v1/booking-requests', $this->payload($animal))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['animal_slug' => 'Ternak ini sudah tidak tersedia.']);

        $this->postJson('/api/v1/booking-requests', $this->payload($animal, ['animal_slug' => 'tidak-ada']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['animal_slug' => 'Ternak ini sudah tidak tersedia.']);
    }

    public function test_repeated_submit_from_the_same_buyer_returns_the_existing_pending_request(): void
    {
        $animal = Animal::factory()->create();

        $first = $this->postJson('/api/v1/booking-requests', $this->payload($animal))->assertCreated();

        $this->postJson('/api/v1/booking-requests', $this->payload($animal, ['whatsapp' => '+62 813-1111-2222']))
            ->assertOk()
            ->assertJsonPath('message', 'Anda sudah mengajukan booking untuk ternak ini. Kami akan segera menghubungi Anda lewat WhatsApp.')
            ->assertJsonPath('data.status', $first->json('data.status'));

        $this->assertSame(1, BookingRequest::query()->count());
    }

    public function test_repeat_submit_after_the_first_was_handled_creates_a_new_request(): void
    {
        $animal = Animal::factory()->create();

        $this->postJson('/api/v1/booking-requests', $this->payload($animal))->assertCreated();
        BookingRequest::query()->update(['status' => BookingRequestStatus::Rejected]);

        $this->postJson('/api/v1/booking-requests', $this->payload($animal))->assertCreated();

        $this->assertSame(2, BookingRequest::query()->count());
    }

    public function test_required_fields_are_reported_in_indonesian(): void
    {
        $this->postJson('/api/v1/booking-requests', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'animal_slug' => 'Ternak yang ingin dipesan belum dipilih.',
                'name' => 'Nama wajib diisi.',
                'whatsapp' => 'Nomor WhatsApp wajib diisi.',
                'address' => 'Alamat wajib diisi.',
            ]);
    }

    public function test_invalid_whatsapp_and_long_message_are_rejected(): void
    {
        $animal = Animal::factory()->create();

        $this->postJson('/api/v1/booking-requests', $this->payload($animal, [
            'whatsapp' => 'wa saya',
            'message' => str_repeat('x', 1001),
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'whatsapp' => 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.',
                'message' => 'Pesan maksimal 1000 huruf.',
            ]);
    }

    public function test_requests_are_rate_limited(): void
    {
        $animals = Animal::factory()->count(4)->create();

        foreach ($animals->take(3) as $index => $animal) {
            $this->postJson('/api/v1/booking-requests', $this->payload($animal, ['whatsapp' => '08131111222'.$index]))->assertCreated();
        }

        $this->postJson('/api/v1/booking-requests', $this->payload($animals->last()))->assertTooManyRequests();
    }
}
