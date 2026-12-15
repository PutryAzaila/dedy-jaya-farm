<?php

namespace Tests\Feature\Sales;

use App\Enums\AnimalStatus;
use App\Models\Animal;
use App\Models\Booking;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleCorrection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleCorrectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-10 09:00:00');
    }

    public function test_owner_corrects_a_direct_sale_and_the_animal_is_available_again(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->sold()->create();
        $sale = $animal->sale;

        $this->actingAs($owner)
            ->postJson("/api/v1/sales/{$sale->id}/correction", ['reason' => 'Salah pilih ternak'])
            ->assertOk()
            ->assertJsonPath('data.reason', 'Salah pilih ternak')
            ->assertJsonPath('data.sale_amount', $sale->sale_amount)
            ->assertJsonPath('data.restored_status.value', 'available')
            ->assertJsonPath('data.animal.status.value', 'available')
            ->assertJsonPath('message', 'Penjualan dibatalkan. Ternak kembali berstatus Tersedia.');

        $this->assertModelMissing($sale);
        $this->assertSame(AnimalStatus::Available, $animal->fresh()->status);
        $this->assertDatabaseHas('sale_corrections', [
            'animal_id' => $animal->id,
            'buyer_id' => $sale->buyer_id,
            'sale_amount' => $sale->sale_amount,
            'reason' => 'Salah pilih ternak',
            'previous_status' => 'available',
            'corrected_by' => $owner->id,
        ]);
    }

    public function test_correcting_a_sale_from_a_booking_restores_the_booking(): void
    {
        $owner = User::factory()->owner()->create();
        $booking = Booking::factory()->for(Animal::factory()->state(['status' => AnimalStatus::Sold]))->converted()->create();
        $sale = $booking->sale;

        $this->actingAs($owner)
            ->postJson("/api/v1/sales/{$sale->id}/correction", ['reason' => 'Pembayaran belum lunas'])
            ->assertOk()
            ->assertJsonPath('data.restored_status.value', 'booked')
            ->assertJsonPath('data.booking_id', $booking->id)
            ->assertJsonPath('message', 'Penjualan dibatalkan. Ternak kembali berstatus Sudah dipesan.');

        $this->assertSame(AnimalStatus::Booked, $booking->animal->fresh()->status);
        $this->assertTrue($booking->fresh()->isActive());
    }

    public function test_reason_is_required(): void
    {
        $owner = User::factory()->owner()->create();
        $sale = Animal::factory()->sold()->create()->sale;

        $this->actingAs($owner)
            ->postJson("/api/v1/sales/{$sale->id}/correction", ['reason' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason' => 'Alasan koreksi wajib diisi.']);

        $this->assertModelExists($sale);
    }

    public function test_sale_of_a_trashed_animal_cannot_be_corrected(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->sold()->create();
        $animal->delete();

        $this->actingAs($owner)
            ->postJson("/api/v1/sales/{$animal->sale->id}/correction", ['reason' => 'x'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sale' => 'Ternak ini ada di Sampah. Pulihkan ternaknya dulu.']);
    }

    public function test_sale_of_an_animal_whose_status_changed_cannot_be_corrected(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->sold()->create();
        $animal->update(['status' => AnimalStatus::Archived]);

        $this->actingAs($owner)
            ->postJson("/api/v1/sales/{$animal->sale->id}/correction", ['reason' => 'Salah input'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sale' => 'Status ternak sudah berubah, penjualan ini tidak bisa dikoreksi.']);

        $this->assertSame(0, SaleCorrection::query()->count());
        $this->assertModelExists($animal->sale);
    }

    public function test_correcting_a_sale_to_another_buyer_than_the_booking_makes_the_animal_available(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->booked()->create();

        $saleId = $this->actingAs($owner)
            ->postJson("/api/v1/animals/{$animal->id}/sale", [
                'buyer_name' => 'Bu Siti', 'buyer_whatsapp' => '081298765432', 'sale_amount' => 20_000_000,
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($owner)
            ->postJson("/api/v1/sales/{$saleId}/correction", ['reason' => 'Salah pilih ternak'])
            ->assertOk()
            ->assertJsonPath('data.restored_status.value', 'available');

        $this->assertSame(AnimalStatus::Available, $animal->fresh()->status);
        $this->assertSame(0, Booking::query()->active()->count());
    }

    public function test_unknown_sale_is_404(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->postJson('/api/v1/sales/999/correction', ['reason' => 'x'])
            ->assertNotFound();
    }

    public function test_correcting_an_already_corrected_sale_is_422_with_a_friendly_message(): void
    {
        $owner = User::factory()->owner()->create();
        $sale = Animal::factory()->sold()->create()->sale;

        $this->actingAs($owner)->postJson("/api/v1/sales/{$sale->id}/correction", ['reason' => 'Salah pilih'])->assertOk();

        $this->actingAs($owner)
            ->postJson("/api/v1/sales/{$sale->id}/correction", ['reason' => 'Sekali lagi'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.sale.0', 'Penjualan ini sudah dikoreksi sebelumnya, jadi tidak bisa dikoreksi lagi. Lihat riwayat koreksi untuk detailnya.');

        $this->assertSame(1, SaleCorrection::query()->count());
    }

    public function test_user_without_sales_correct_does_not_learn_that_a_sale_was_corrected(): void
    {
        $sale = Animal::factory()->sold()->create()->sale;
        $this->actingAs(User::factory()->owner()->create())->postJson("/api/v1/sales/{$sale->id}/correction", ['reason' => 'x'])->assertOk();

        $worker = User::factory()->worker()->create();
        $role = Role::factory()->create();
        $role->permissions()->sync(Permission::query()->whereIn('slug', ['dashboard:sales:view', 'dashboard:sales:create'])->pluck('id'));
        $worker->roles()->attach($role);
        $worker->flushPermissionCache();

        $this->actingAs($worker)->postJson("/api/v1/sales/{$sale->id}/correction", ['reason' => 'x'])->assertNotFound();
    }

    public function test_user_with_sales_manage_but_without_sales_correct_gets_403(): void
    {
        $user = User::factory()->worker()->create();
        $role = Role::factory()->create();
        $role->permissions()->sync(Permission::query()->whereIn('slug', ['dashboard:sales:view', 'dashboard:sales:create', 'dashboard:bookings:view', 'dashboard:bookings:create', 'dashboard:bookings:extend', 'dashboard:bookings:cancel', 'dashboard:booking-requests:view', 'dashboard:booking-requests:confirm', 'dashboard:booking-requests:reject'])->pluck('id'));
        $user->roles()->attach($role);
        $user->flushPermissionCache();
        $sale = Animal::factory()->sold()->create()->sale;

        $this->actingAs($user)
            ->postJson("/api/v1/sales/{$sale->id}/correction", ['reason' => 'x'])
            ->assertForbidden();

        $this->actingAs($user)->getJson('/api/v1/sales')
            ->assertOk()
            ->assertJsonPath('data.0.can_correct', false);
        $this->assertModelExists($sale);
    }

    public function test_guest_gets_401(): void
    {
        $sale = Animal::factory()->sold()->create()->sale;

        $this->postJson("/api/v1/sales/{$sale->id}/correction", ['reason' => 'x'])->assertUnauthorized()->assertExactJson(['message' => 'Silakan masuk terlebih dahulu.']);

        $this->assertModelExists($sale);
        $this->assertDatabaseCount('sale_corrections', 0);
    }

    public function test_corrections_list_shows_the_audit_trail_newest_first(): void
    {
        $owner = User::factory()->owner()->create();
        $first = SaleCorrection::factory()->create(['corrected_at' => '2026-06-01 10:00:00']);
        $second = SaleCorrection::factory()->create(['corrected_at' => '2026-06-05 10:00:00']);

        $response = $this->actingAs($owner)->getJson('/api/v1/sale-corrections')->assertOk();

        $this->assertSame([$second->id, $first->id], array_column($response->json('data'), 'id'));
        $response->assertJsonStructure(['data' => [['id', 'animal', 'buyer', 'sale_amount', 'sold_at', 'reason', 'restored_status', 'corrected_at', 'corrected_by']]]);
    }

    public function test_corrections_list_requires_sales_correct(): void
    {
        $this->actingAs(User::factory()->worker()->create())->getJson('/api/v1/sale-corrections')->assertForbidden();
    }

    public function test_corrected_sale_is_no_longer_listed_as_a_sale(): void
    {
        $owner = User::factory()->owner()->create();
        $sale = Animal::factory()->sold()->create()->sale;

        $this->actingAs($owner)->postJson("/api/v1/sales/{$sale->id}/correction", ['reason' => 'x'])->assertOk();

        $this->actingAs($owner)->getJson('/api/v1/sales')->assertOk()->assertJsonCount(0, 'data');
        $this->assertSame(0, Sale::query()->count());
    }
}
