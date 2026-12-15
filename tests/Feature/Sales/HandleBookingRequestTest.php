<?php

namespace Tests\Feature\Sales;

use App\Enums\AnimalStatus;
use App\Enums\BookingRequestStatus;
use App\Models\Animal;
use App\Models\Booking;
use App\Models\BookingRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HandleBookingRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-10 09:00:00');
    }

    public function test_pending_requests_are_listed_oldest_first_with_buyer_contact(): void
    {
        $owner = User::factory()->owner()->create();
        $newer = BookingRequest::factory()->create(['created_at' => '2026-06-09 10:00:00']);
        $older = BookingRequest::factory()->create(['created_at' => '2026-06-08 10:00:00']);
        BookingRequest::factory()->rejected()->create();

        $response = $this->actingAs($owner)->getJson('/api/v1/booking-requests')->assertOk();

        $this->assertSame([$older->id, $newer->id], array_column($response->json('data'), 'id'));
        $response->assertJsonPath('data.0.status.value', 'pending')
            ->assertJsonPath('data.0.can_confirm', true)
            ->assertJsonStructure(['data' => [['id', 'animal' => ['id', 'display_name', 'status'], 'buyer' => ['name', 'whatsapp', 'whatsapp_url'], 'message', 'created_at']], 'meta']);
    }

    public function test_handled_requests_can_be_listed_by_status(): void
    {
        $owner = User::factory()->owner()->create();
        $rejected = BookingRequest::factory()->rejected()->create();
        BookingRequest::factory()->create();

        $this->actingAs($owner)->getJson('/api/v1/booking-requests?status=rejected')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $rejected->id)
            ->assertJsonPath('data.0.rejection_reason', 'Ternak sudah dipesan pembeli lain');
    }

    public function test_pending_requests_of_animals_in_the_trash_are_hidden_like_in_the_counter(): void
    {
        $owner = User::factory()->owner()->create();
        $visible = BookingRequest::factory()->create();
        $trashedAnimal = Animal::factory()->create();
        BookingRequest::factory()->for($trashedAnimal)->create();
        $trashedAnimal->delete();

        $this->actingAs($owner)->getJson('/api/v1/booking-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $visible->id);

        $this->actingAs($owner)->getJson('/api/v1/sales-overview')
            ->assertOk()
            ->assertJsonPath('data.pending_requests', 1);
    }

    public function test_confirming_a_request_of_a_trashed_animal_fails(): void
    {
        $owner = User::factory()->owner()->create();
        $animal = Animal::factory()->create();
        $request = BookingRequest::factory()->for($animal)->create();
        $animal->delete();

        $this->actingAs($owner)
            ->postJson("/api/v1/booking-requests/{$request->id}/confirm", ['down_payment' => 1_000_000])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['animal' => 'Ternak ini sudah dihapus.']);

        $this->assertSame(BookingRequestStatus::Pending, $request->fresh()->status);
    }

    public function test_request_for_a_no_longer_available_animal_is_flagged(): void
    {
        $owner = User::factory()->owner()->create();
        BookingRequest::factory()->for(Animal::factory()->booked())->create();

        $this->actingAs($owner)->getJson('/api/v1/booking-requests')
            ->assertOk()
            ->assertJsonPath('data.0.can_confirm', false);
    }

    public function test_owner_confirms_a_request_which_books_the_animal(): void
    {
        $owner = User::factory()->owner()->create();
        $request = BookingRequest::factory()->create(['message' => 'Mau ambil minggu depan']);

        $this->actingAs($owner)
            ->postJson("/api/v1/booking-requests/{$request->id}/confirm", ['down_payment' => 1_500_000, 'expires_at' => '2026-06-20'])
            ->assertCreated()
            ->assertJsonPath('data.state', 'active')
            ->assertJsonPath('data.buyer.id', $request->buyer_id)
            ->assertJsonPath('data.expires_at', '2026-06-20')
            ->assertJsonPath('message', 'Permintaan dikonfirmasi. Ternak sekarang berstatus Sudah dipesan.');

        $request->refresh();
        $booking = Booking::query()->sole();
        $this->assertSame(BookingRequestStatus::Confirmed, $request->status);
        $this->assertSame($booking->id, $request->booking_id);
        $this->assertSame($owner->id, $request->handled_by);
        $this->assertNotNull($request->handled_at);
        $this->assertSame('Mau ambil minggu depan', $booking->note);
        $this->assertSame(AnimalStatus::Booked, $request->animal->fresh()->status);
    }

    public function test_confirm_requires_down_payment(): void
    {
        $owner = User::factory()->owner()->create();
        $request = BookingRequest::factory()->create();

        $this->actingAs($owner)
            ->postJson("/api/v1/booking-requests/{$request->id}/confirm", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['down_payment' => 'Jumlah DP wajib diisi.']);

        $this->assertSame(BookingRequestStatus::Pending, $request->fresh()->status);
    }

    public function test_confirming_when_the_animal_was_booked_meanwhile_fails(): void
    {
        $owner = User::factory()->owner()->create();
        $request = BookingRequest::factory()->for(Animal::factory()->booked())->create();

        $this->actingAs($owner)
            ->postJson("/api/v1/booking-requests/{$request->id}/confirm", ['down_payment' => 100_000])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['animal']);

        $this->assertSame(BookingRequestStatus::Pending, $request->fresh()->status);
    }

    public function test_handled_request_cannot_be_confirmed_or_rejected_again(): void
    {
        $owner = User::factory()->owner()->create();
        $request = BookingRequest::factory()->rejected()->create();

        $this->actingAs($owner)
            ->postJson("/api/v1/booking-requests/{$request->id}/confirm", ['down_payment' => 100_000])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['booking_request' => 'Permintaan ini sudah diproses sebelumnya.']);

        $this->actingAs($owner)
            ->postJson("/api/v1/booking-requests/{$request->id}/reject", ['reason' => 'x'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['booking_request' => 'Permintaan ini sudah diproses sebelumnya.']);
    }

    public function test_owner_rejects_a_request_with_a_reason(): void
    {
        $owner = User::factory()->owner()->create();
        $request = BookingRequest::factory()->create();

        $this->actingAs($owner)
            ->postJson("/api/v1/booking-requests/{$request->id}/reject", ['reason' => 'Harga belum cocok'])
            ->assertOk()
            ->assertJsonPath('data.status.value', 'rejected')
            ->assertJsonPath('data.rejection_reason', 'Harga belum cocok')
            ->assertJsonPath('message', 'Permintaan ditolak.');

        $this->assertSame(AnimalStatus::Available, $request->animal->fresh()->status);
        $this->assertSame(0, Booking::query()->count());
    }

    public function test_reject_requires_a_reason(): void
    {
        $owner = User::factory()->owner()->create();
        $request = BookingRequest::factory()->create();

        $this->actingAs($owner)
            ->postJson("/api/v1/booking-requests/{$request->id}/reject", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason' => 'Alasan penolakan wajib diisi.']);
    }

    public function test_worker_cannot_see_or_handle_requests(): void
    {
        $worker = User::factory()->worker()->create();
        $request = BookingRequest::factory()->create();

        $this->actingAs($worker)->getJson('/api/v1/booking-requests')->assertForbidden();
        $this->actingAs($worker)->postJson("/api/v1/booking-requests/{$request->id}/confirm", ['down_payment' => 1])->assertForbidden();
        $this->actingAs($worker)->postJson("/api/v1/booking-requests/{$request->id}/reject", ['reason' => 'x'])->assertForbidden();

        $this->assertSame(BookingRequestStatus::Pending, $request->fresh()->status);
        $this->assertDatabaseCount('bookings', 0);
        $this->assertSame(AnimalStatus::Available, $request->animal->fresh()->status);
    }

    public function test_guest_cannot_list_requests(): void
    {
        $this->getJson('/api/v1/booking-requests')->assertUnauthorized();
    }
}
