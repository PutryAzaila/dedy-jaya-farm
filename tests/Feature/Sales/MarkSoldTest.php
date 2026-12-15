<?php

namespace Tests\Feature\Sales;

use App\Enums\AnimalStatus;
use App\Models\Animal;
use App\Models\Permission;
use App\Models\QrTagAssignment;
use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use App\Services\Sales\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MarkSoldTest extends TestCase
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
            'buyer_name' => 'Bu Siti',
            'buyer_whatsapp' => '081298765432',
            'buyer_address' => 'Kampung Rambutan',
            'sale_amount' => 25_000_000,
        ], $overrides);
    }

    public function test_owner_sells_an_available_animal_directly(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->cow()->create();

        $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/sale", $this->payload(['note' => 'Lunas tunai']))
            ->assertCreated()
            ->assertJsonPath('data.sale_amount', 25_000_000)
            ->assertJsonPath('data.sold_at', '2026-06-10')
            ->assertJsonPath('data.booking_id', null)
            ->assertJsonPath('data.down_payment', null)
            ->assertJsonPath('data.buyer.name', 'Bu Siti')
            ->assertJsonPath('data.animal.status.value', 'sold')
            ->assertJsonStructure(['message', 'data' => ['receipt' => ['text', 'whatsapp_url']]]);

        $this->assertSame(AnimalStatus::Sold, $animal->fresh()->status);
        $this->assertDatabaseHas('sales', [
            'animal_id' => $animal->id,
            'sale_amount' => 25_000_000,
            'note' => 'Lunas tunai',
            'created_by' => $owner->id,
        ]);
    }

    public function test_selling_a_booked_animal_converts_its_booking_and_defaults_to_the_booking_buyer(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->booked()->create();
        $booking = $animal->activeBooking;

        $response = $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/sale", ['sale_amount' => 30_000_000])
            ->assertCreated()
            ->assertJsonPath('data.booking_id', $booking->id)
            ->assertJsonPath('data.down_payment', $booking->down_payment)
            ->assertJsonPath('data.remaining_amount', 30_000_000 - $booking->down_payment)
            ->assertJsonPath('data.buyer.id', $booking->buyer_id);

        $this->assertTrue($booking->fresh()->isConverted());
        $this->assertFalse($booking->fresh()->isActive());
        $this->assertSame(AnimalStatus::Sold, $animal->fresh()->status);
        $this->assertSame($booking->buyer_id, Sale::query()->sole()->buyer_id);
        $this->assertNotNull($response->json('data.id'));
    }

    public function test_selling_a_booked_animal_to_a_different_buyer_cancels_the_booking_instead_of_converting_it(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->booked()->create();
        $booking = $animal->activeBooking;

        $response = $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/sale", $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.buyer.name', 'Bu Siti')
            ->assertJsonPath('data.booking_id', null)
            ->assertJsonPath('data.down_payment', null)
            ->assertJsonPath('data.remaining_amount', null);

        $this->assertStringNotContainsString('DP', $response->json('data.receipt.text'));

        $booking->refresh();
        $this->assertNotNull($booking->cancelled_at);
        $this->assertSame(SaleService::SOLD_TO_OTHER_BUYER_REASON, $booking->cancel_reason);
        $this->assertFalse($booking->isConverted());
        $this->assertNotSame($booking->buyer_id, Sale::query()->sole()->buyer_id);
        $this->assertSame(AnimalStatus::Sold, $animal->fresh()->status);
    }

    public function test_re_entering_the_booking_buyers_number_still_converts_the_booking(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->booked()->create();
        $booking = $animal->activeBooking;

        $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/sale", $this->payload([
                'buyer_name' => $booking->buyer->name,
                'buyer_whatsapp' => '0'.substr($booking->buyer->whatsapp, 2),
            ]))
            ->assertCreated()
            ->assertJsonPath('data.booking_id', $booking->id)
            ->assertJsonPath('data.down_payment', $booking->down_payment);

        $this->assertTrue($booking->fresh()->isConverted());
        $this->assertNull($booking->fresh()->cancelled_at);
    }

    public function test_sale_amount_below_the_paid_down_payment_is_refused(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->booked()->create();
        $animal->activeBooking->update(['down_payment' => 5_000_000]);

        $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/sale", ['sale_amount' => 4_999_999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sale_amount' => 'Harga jual tidak boleh lebih kecil dari DP yang sudah dibayar (Rp 5.000.000).']);

        $this->assertSame(0, Sale::query()->count());
        $this->assertSame(AnimalStatus::Booked, $animal->fresh()->status);

        $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/sale", ['sale_amount' => 5_000_000])
            ->assertCreated()
            ->assertJsonPath('data.remaining_amount', 0);
    }

    public function test_sold_animal_without_a_qr_tag_reports_nothing_released(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->create();

        $response = $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/sale", $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.qr_released', null);

        $this->assertStringNotContainsString('QR', $response->json('message'));
    }

    public function test_sale_date_can_be_set_to_an_earlier_day(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->create();

        $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/sale", $this->payload(['sold_at' => '2026-06-05']))
            ->assertCreated()
            ->assertJsonPath('data.sold_at', '2026-06-05');
    }

    public function test_selling_releases_the_qr_tag_but_keeps_its_history(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->withTag('Q007')->create();

        $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/sale", $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.qr_released', 'Q007');

        $assignment = QrTagAssignment::query()->where('animal_id', $animal->id)->sole();
        $this->assertNotNull($assignment->released_at);
        $this->assertNull($animal->fresh()->qrTag);
    }

    public function test_buyer_is_required_when_there_is_no_booking(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->create();

        $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/sale", ['sale_amount' => 1_000_000])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'buyer_name' => 'Nama pembeli wajib diisi.',
                'buyer_whatsapp' => 'Nomor WhatsApp pembeli wajib diisi.',
            ]);

        $this->assertSame(0, Sale::query()->count());
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'missing amount' => [['sale_amount' => null], 'sale_amount', 'Harga jual wajib diisi.'],
            'zero amount' => [['sale_amount' => 0], 'sale_amount', 'Harga jual minimal Rp 1.'],
            'too large' => [['sale_amount' => 1_000_000_000_000], 'sale_amount', 'Harga jual terlalu besar.'],
            'future date' => [['sold_at' => '2026-06-11'], 'sold_at', 'Tanggal jual tidak boleh setelah hari ini.'],
            'date in another format' => [['sold_at' => 'yesterday'], 'sold_at', 'Tanggal jual harus berupa tanggal.'],
            'bad whatsapp' => [['buyer_whatsapp' => '12'], 'buyer_whatsapp', 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.'],
        ];
    }

    #[DataProvider('invalidPayloads')]
    public function test_invalid_input_is_rejected(array $overrides, string $field, string $message): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->create();

        $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/sale", $this->payload($overrides))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field => $message]);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function unsellableStatuses(): array
    {
        return [
            'already sold' => ['sold', 'Ternak ini sudah tercatat terjual.'],
            'archived' => ['archived', 'Ternak yang diarsipkan tidak bisa dijual. Pulihkan dari arsip dulu.'],
        ];
    }

    #[DataProvider('unsellableStatuses')]
    public function test_sold_or_archived_animals_cannot_be_sold(string $state, string $message): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->{$state}()->create();
        $salesBefore = Sale::query()->count();

        $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/sale", $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['animal' => $message]);

        $this->assertSame($salesBefore, Sale::query()->count());
    }

    public function test_user_with_bookings_but_without_sales_permission_gets_403(): void
    {
        $user = User::factory()->worker()->create();
        $role = Role::factory()->create();
        $role->permissions()->sync(Permission::query()->whereIn('slug', ['dashboard:bookings:view', 'dashboard:bookings:create', 'dashboard:bookings:extend', 'dashboard:bookings:cancel', 'dashboard:booking-requests:view', 'dashboard:booking-requests:confirm', 'dashboard:booking-requests:reject'])->pluck('id'));
        $user->roles()->attach($role);
        $user->flushPermissionCache();
        $animal = Animal::factory()->create();

        $this->actingAs($user)
            ->postJson("/api/v1/animals/{$animal->id}/sale", $this->payload())
            ->assertForbidden();

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('buyers', 0);
        $this->assertSame(AnimalStatus::Available, $animal->fresh()->status);

        $this->actingAs($user)
            ->postJson("/api/v1/animals/{$animal->id}/bookings", [
                'buyer_name' => 'X', 'buyer_whatsapp' => '081234567890', 'down_payment' => 100,
            ])
            ->assertCreated();
    }

    public function test_guest_gets_401(): void
    {
        $animal = Animal::factory()->create();

        $this->postJson("/api/v1/animals/{$animal->id}/sale", $this->payload())->assertUnauthorized()->assertExactJson(['message' => 'Silakan masuk terlebih dahulu.']);

        $this->assertDatabaseCount('sales', 0);
    }

    public function test_sales_list_shows_newest_first_and_filters_by_species_and_month(): void
    {
        $owner = User::factory()->owner()->create();
        $old = Sale::factory()->for(Animal::factory()->cow()->state(['status' => AnimalStatus::Sold]))->create(['sold_at' => '2026-05-02']);
        $new = Sale::factory()->for(Animal::factory()->goat()->state(['status' => AnimalStatus::Sold]))->create(['sold_at' => '2026-06-03']);

        $response = $this->actingAs($owner)->getJson('/api/v1/sales')->assertOk();
        $this->assertSame([$new->id, $old->id], array_column($response->json('data'), 'id'));
        $response->assertJsonPath('data.0.can_correct', true);

        $this->actingAs($owner)->getJson('/api/v1/sales?species=cow')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $old->id);

        $this->actingAs($owner)->getJson('/api/v1/sales?month=2026-06')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $new->id);
    }

    public function test_sales_list_requires_sales_permission(): void
    {
        $this->actingAs(User::factory()->worker()->create())->getJson('/api/v1/sales')->assertForbidden();
    }
}
