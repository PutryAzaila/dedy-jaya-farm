<?php

namespace Tests\Feature\Sales;

use App\Enums\AnimalStatus;
use App\Models\Animal;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManageBookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-10 09:00:00');
    }

    private function bookedAnimal(): Animal
    {
        return Animal::factory()->booked()->create();
    }

    public function test_owner_extends_the_booking_deadline_and_changes_down_payment(): void
    {
        $owner = User::factory()->owner()->create();
        $booking = $this->bookedAnimal()->activeBooking;

        $this->actingAs($owner)
            ->patchJson("/api/v1/bookings/{$booking->id}", [
                'expires_at' => '2026-06-30',
                'down_payment' => 3_500_000,
                'note' => 'DP ditambah',
            ])
            ->assertOk()
            ->assertJsonPath('data.expires_at', '2026-06-30')
            ->assertJsonPath('data.down_payment', 3_500_000)
            ->assertJsonPath('data.note', 'DP ditambah')
            ->assertJsonPath('message', 'Booking diperbarui.');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'down_payment' => 3_500_000]);
    }

    public function test_deadline_can_be_removed(): void
    {
        $owner = User::factory()->owner()->create();
        $booking = $this->bookedAnimal()->activeBooking;

        $this->actingAs($owner)
            ->patchJson("/api/v1/bookings/{$booking->id}", ['expires_at' => null])
            ->assertOk()
            ->assertJsonPath('data.expires_at', null);
    }

    public function test_cancelled_booking_cannot_be_edited(): void
    {
        $owner = User::factory()->owner()->create();
        $booking = Booking::factory()->cancelled()->create();

        $this->actingAs($owner)
            ->patchJson("/api/v1/bookings/{$booking->id}", ['down_payment' => 1_000_000])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['booking' => 'Booking ini sudah tidak aktif, jadi tidak bisa diubah.']);
    }

    public function test_update_validates_input(): void
    {
        $owner = User::factory()->owner()->create();
        $booking = $this->bookedAnimal()->activeBooking;

        $this->actingAs($owner)
            ->patchJson("/api/v1/bookings/{$booking->id}", ['expires_at' => '2026-01-01', 'down_payment' => -5])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'expires_at' => 'Batas waktu booking tidak boleh sebelum hari ini.',
                'down_payment' => 'Jumlah DP minimal Rp 1.',
            ]);
    }

    public function test_overdue_booking_can_be_edited_when_its_old_deadline_is_sent_back_unchanged(): void
    {
        $owner = User::factory()->owner()->create();
        $booking = Booking::factory()->create(['expires_at' => '2026-06-05', 'down_payment' => 1_000_000]);

        $this->actingAs($owner)
            ->patchJson("/api/v1/bookings/{$booking->id}", ['down_payment' => 2_000_000, 'expires_at' => '2026-06-05', 'note' => null])
            ->assertOk()
            ->assertJsonPath('data.down_payment', 2_000_000)
            ->assertJsonPath('data.expires_at', '2026-06-05')
            ->assertJsonPath('data.urgency', 'expired');

        $this->actingAs($owner)
            ->patchJson("/api/v1/bookings/{$booking->id}", ['expires_at' => '2026-06-06'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['expires_at' => 'Batas waktu booking tidak boleh sebelum hari ini.']);

        $this->actingAs($owner)
            ->patchJson("/api/v1/bookings/{$booking->id}", ['expires_at' => '2026-06-10'])
            ->assertOk()
            ->assertJsonPath('data.urgency', 'soon')
            ->assertJsonPath('data.days_left', 0);
    }

    public function test_expiry_must_be_a_plain_date(): void
    {
        $owner = User::factory()->owner()->create();
        $booking = $this->bookedAnimal()->activeBooking;

        $this->actingAs($owner)
            ->patchJson("/api/v1/bookings/{$booking->id}", ['expires_at' => 'tomorrow'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['expires_at' => 'Batas waktu booking harus berupa tanggal.']);
    }

    public function test_owner_cancels_a_booking_with_a_reason_and_the_animal_is_available_again(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = $this->bookedAnimal();
        $booking = $animal->activeBooking;

        $this->actingAs($owner)
            ->postJson("/api/v1/bookings/{$booking->id}/cancel", ['reason' => 'Pembeli tidak jadi'])
            ->assertOk()
            ->assertJsonPath('data.state', 'cancelled')
            ->assertJsonPath('data.cancel_reason', 'Pembeli tidak jadi')
            ->assertJsonPath('data.animal.status.value', 'available');

        $this->assertSame(AnimalStatus::Available, $animal->fresh()->status);
        $this->assertNotNull($booking->fresh()->cancelled_at);
        $this->assertNull($animal->fresh()->activeBooking);
    }

    public function test_cancel_requires_a_reason(): void
    {
        $owner = User::factory()->owner()->create();
        $booking = $this->bookedAnimal()->activeBooking;

        $this->actingAs($owner)
            ->postJson("/api/v1/bookings/{$booking->id}/cancel", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason' => 'Alasan pembatalan wajib diisi.']);

        $this->assertNull($booking->fresh()->cancelled_at);
    }

    public function test_cancelling_twice_is_refused(): void
    {
        $owner = User::factory()->owner()->create();
        $booking = Booking::factory()->cancelled()->create();

        $this->actingAs($owner)
            ->postJson("/api/v1/bookings/{$booking->id}/cancel", ['reason' => 'Lagi'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['booking' => 'Booking ini sudah tidak aktif.']);
    }

    public function test_converted_booking_cannot_be_cancelled(): void
    {
        $owner = User::factory()->owner()->create();
        $booking = Booking::factory()->converted()->create();

        $this->actingAs($owner)
            ->postJson("/api/v1/bookings/{$booking->id}/cancel", ['reason' => 'Salah'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['booking' => 'Booking ini sudah tidak aktif.']);
    }

    public function test_worker_cannot_cancel_or_edit(): void
    {
        $worker = User::factory()->worker()->create();
        $booking = $this->bookedAnimal()->activeBooking;

        $this->actingAs($worker)->postJson("/api/v1/bookings/{$booking->id}/cancel", ['reason' => 'x'])->assertForbidden();
        $this->actingAs($worker)->patchJson("/api/v1/bookings/{$booking->id}", ['note' => 'x'])->assertForbidden();

        $booking->refresh();
        $this->assertNull($booking->cancelled_at);
        $this->assertNotSame('x', $booking->note);
        $this->assertSame(AnimalStatus::Booked, $booking->animal->status);
    }

    public function test_guest_cannot_cancel(): void
    {
        $booking = $this->bookedAnimal()->activeBooking;

        $this->postJson("/api/v1/bookings/{$booking->id}/cancel", ['reason' => 'x'])->assertUnauthorized();
    }

    public function test_unknown_booking_is_404(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->postJson('/api/v1/bookings/999/cancel', ['reason' => 'x'])->assertNotFound();
    }

    public function test_active_bookings_list_orders_by_nearest_deadline_and_flags_expired(): void
    {
        $owner = User::factory()->owner()->create();
        $later = Booking::factory()->create(['expires_at' => '2026-06-20']);
        $expired = Booking::factory()->create(['expires_at' => '2026-06-08']);
        $noDeadline = Booking::factory()->create(['expires_at' => null]);
        Booking::factory()->cancelled()->create();
        Booking::factory()->converted()->create();

        $response = $this->actingAs($owner)->getJson('/api/v1/bookings')->assertOk();

        $this->assertSame([$expired->id, $later->id, $noDeadline->id], array_column($response->json('data'), 'id'));
        $response->assertJsonPath('data.0.is_expired', true)
            ->assertJsonPath('data.0.urgency', 'expired')
            ->assertJsonPath('data.1.urgency', 'normal')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonStructure(['data', 'links' => ['next'], 'meta']);
    }

    public function test_expiring_filter_returns_bookings_due_within_two_days_or_overdue(): void
    {
        $owner = User::factory()->owner()->create();
        $soon = Booking::factory()->create(['expires_at' => '2026-06-12']);
        $expired = Booking::factory()->create(['expires_at' => '2026-06-01']);
        Booking::factory()->create(['expires_at' => '2026-06-13']);
        Booking::factory()->create(['expires_at' => null]);

        $response = $this->actingAs($owner)->getJson('/api/v1/bookings?filter=expiring')->assertOk();

        $this->assertSame([$expired->id, $soon->id], array_column($response->json('data'), 'id'));
        $response->assertJsonPath('data.1.urgency', 'soon');
    }

    public function test_booking_list_searches_by_buyer_name_and_tag_number(): void
    {
        $owner = User::factory()->owner()->create();
        $match = Booking::factory()->create();
        $match->buyer->update(['name' => 'Haji Mansur']);
        $byTag = Booking::factory()->create();
        $byTag->animal->update(['tag_number' => 'DJF-7777']);
        Booking::factory()->create();

        $this->actingAs($owner)->getJson('/api/v1/bookings?q=mansur')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $match->id);

        $this->actingAs($owner)->getJson('/api/v1/bookings?q=7777')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $byTag->id);
    }

    public function test_booking_list_filters_by_species(): void
    {
        $owner = User::factory()->owner()->create();
        $cow = Booking::factory()->for(Animal::factory()->cow())->create();
        Booking::factory()->for(Animal::factory()->goat())->create();

        $this->actingAs($owner)->getJson('/api/v1/bookings?species=cow')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $cow->id);
    }

    public function test_booking_list_rejects_unknown_filter_values(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->getJson('/api/v1/bookings?species=domba&filter=semua')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['species', 'filter']);
    }

    public function test_worker_cannot_list_bookings(): void
    {
        $this->actingAs(User::factory()->worker()->create())->getJson('/api/v1/bookings')->assertForbidden();
    }
}
