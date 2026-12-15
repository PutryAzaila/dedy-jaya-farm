<?php

namespace Tests\Feature\Sales;

use App\Enums\AnimalStatus;
use App\Models\Animal;
use App\Models\Booking;
use App\Models\Buyer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookAnimalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-10 09:00:00');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'buyer_name' => 'Pak Slamet',
            'buyer_whatsapp' => '0812-3456-7890',
            'buyer_address' => 'Desa Sukamaju RT 02',
            'down_payment' => 2_000_000,
        ], $overrides);
    }

    public function test_owner_books_an_available_animal(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->cow()->available()->create(['name' => 'Jumbo']);

        $response = $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/bookings", $this->payload(['note' => 'Ambil sebelum Idul Adha']));

        $response->assertCreated()
            ->assertJsonPath('data.state', 'active')
            ->assertJsonPath('data.down_payment', 2_000_000)
            ->assertJsonPath('data.expires_at', '2026-06-17')
            ->assertJsonPath('data.buyer.name', 'Pak Slamet')
            ->assertJsonPath('data.buyer.whatsapp', '6281234567890')
            ->assertJsonPath('data.animal.id', $animal->id)
            ->assertJsonPath('data.animal.status.value', 'booked')
            ->assertJsonStructure(['data' => ['receipt' => ['text', 'whatsapp_url']], 'message']);

        $this->assertSame(AnimalStatus::Booked, $animal->fresh()->status);
        $this->assertDatabaseHas('bookings', [
            'animal_id' => $animal->id,
            'down_payment' => 2_000_000,
            'note' => 'Ambil sebelum Idul Adha',
            'created_by' => $owner->id,
            'cancelled_at' => null,
        ]);
        $this->assertDatabaseHas('buyers', ['whatsapp' => '6281234567890', 'name' => 'Pak Slamet']);
    }

    public function test_booking_reuses_the_buyer_with_the_same_whatsapp_number_and_refreshes_their_details(): void
    {
        $owner = User::factory()->owner()->create();
        $buyer = Buyer::factory()->create(['name' => 'Slamet', 'whatsapp' => '6281234567890', 'address' => 'Lama']);
        $animal = Animal::factory()->goat()->create();

        $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/bookings", $this->payload(['buyer_whatsapp' => '+62 812 3456 7890']))
            ->assertCreated();

        $this->assertSame(1, Buyer::query()->count());
        $this->assertSame('Pak Slamet', $buyer->fresh()->name);
        $this->assertSame('Desa Sukamaju RT 02', $buyer->fresh()->address);
        $this->assertSame($buyer->id, Booking::query()->sole()->buyer_id);
    }

    public function test_empty_address_keeps_the_buyers_saved_address(): void
    {
        $owner = User::factory()->owner()->create();
        $buyer = Buyer::factory()->create(['whatsapp' => '6281234567890', 'address' => 'Dusun Krajan']);
        $animal = Animal::factory()->create();

        $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/bookings", $this->payload(['buyer_address' => null]))
            ->assertCreated();

        $this->assertSame('Dusun Krajan', $buyer->fresh()->address);
    }

    public function test_custom_expiry_date_is_saved(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->create();

        $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/bookings", $this->payload(['expires_at' => '2026-07-01']))
            ->assertCreated()
            ->assertJsonPath('data.expires_at', '2026-07-01')
            ->assertJsonPath('data.days_left', 21);
    }

    public function test_booking_without_deadline_when_expiry_is_null(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->create();

        $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/bookings", $this->payload(['expires_at' => null]))
            ->assertCreated()
            ->assertJsonPath('data.expires_at', null)
            ->assertJsonPath('data.is_expired', false);
    }

    public function test_required_fields_are_reported_in_indonesian(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->create();

        $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/bookings", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'buyer_name' => 'Nama pembeli wajib diisi.',
                'buyer_whatsapp' => 'Nomor WhatsApp pembeli wajib diisi.',
                'down_payment' => 'Jumlah DP wajib diisi.',
            ]);

        $this->assertSame(AnimalStatus::Available, $animal->fresh()->status);
        $this->assertSame(0, Booking::query()->count());
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'whatsapp with letters' => [['buyer_whatsapp' => 'abc-defg-hij'], 'buyer_whatsapp', 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.'],
            'whatsapp too short' => [['buyer_whatsapp' => '0812'], 'buyer_whatsapp', 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.'],
            'zero down payment' => [['down_payment' => 0], 'down_payment', 'Jumlah DP minimal Rp 1.'],
            'text down payment' => [['down_payment' => 'dua juta'], 'down_payment', 'Jumlah DP harus berupa angka.'],
            'huge down payment' => [['down_payment' => 1_000_000_000_000], 'down_payment', 'Jumlah DP terlalu besar.'],
            'long name' => [['buyer_name' => str_repeat('a', 151)], 'buyer_name', 'Nama pembeli maksimal 150 huruf.'],
            'expiry in the past' => [['expires_at' => '2026-06-09'], 'expires_at', 'Batas waktu booking tidak boleh sebelum hari ini.'],
            'expiry not a date' => [['expires_at' => 'besok'], 'expires_at', 'Batas waktu booking harus berupa tanggal.'],
            'expiry as words' => [['expires_at' => 'tomorrow'], 'expires_at', 'Batas waktu booking harus berupa tanggal.'],
            'expiry with time' => [['expires_at' => '2026-06-20 10:00:00'], 'expires_at', 'Batas waktu booking harus berupa tanggal.'],
        ];
    }

    #[DataProvider('invalidPayloads')]
    public function test_invalid_input_is_rejected(array $overrides, string $field, string $message): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->create();

        $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/bookings", $this->payload($overrides))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field => $message]);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function unbookableStatuses(): array
    {
        return [
            'already booked' => ['booked', 'Ternak ini sudah dipesan. Batalkan booking lama dulu jika ingin mengganti pembeli.'],
            'already sold' => ['sold', 'Ternak ini sudah terjual, jadi tidak bisa di-booking.'],
            'archived' => ['archived', 'Ternak ini sudah diarsipkan, jadi tidak bisa di-booking.'],
        ];
    }

    #[DataProvider('unbookableStatuses')]
    public function test_only_available_animals_can_be_booked(string $state, string $message): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->{$state}()->create();
        $bookingsBefore = Booking::query()->count();

        $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/bookings", $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['animal' => $message]);

        $this->assertSame($bookingsBefore, Booking::query()->count());
    }

    public function test_trashed_animal_is_not_found(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->create();
        $animal->delete();

        $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/bookings", $this->payload())
            ->assertNotFound();
    }

    public function test_guest_gets_401(): void
    {
        $animal = Animal::factory()->create();

        $this->postJson("/api/v1/animals/{$animal->id}/bookings", $this->payload())->assertUnauthorized()->assertExactJson(['message' => 'Silakan masuk terlebih dahulu.']);

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_worker_without_booking_permission_gets_403(): void
    {
        $worker = User::factory()->worker()->create();
        $animal = Animal::factory()->create();

        $this->actingAs($worker)
            ->postJson("/api/v1/animals/{$animal->id}/bookings", $this->payload())
            ->assertForbidden();

        $this->assertSame(AnimalStatus::Available, $animal->fresh()->status);
    }

    public function test_unknown_fields_are_rejected(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->create();

        $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/bookings", $this->payload(['status' => 'sold']))
            ->assertUnprocessable();

        $this->assertSame(AnimalStatus::Available, $animal->fresh()->status);
    }
}
