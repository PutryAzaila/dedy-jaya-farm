<?php

namespace Tests\Feature\Services\Sales;

use App\Data\Sales\BookingData;
use App\Data\Sales\BuyerData;
use App\Data\Sales\SaleData;
use App\Enums\AnimalStatus;
use App\Enums\BookingRequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Animal;
use App\Models\Booking;
use App\Models\BookingRequest;
use App\Models\QrTag;
use App\Models\Sale;
use App\Models\User;
use App\Services\Sales\AnimalCommerceService;
use App\Services\Sales\BookingRequestService;
use App\Services\Sales\BookingService;
use App\Services\Sales\SaleService;
use App\Services\SettingsService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * BookingService, SaleService, BookingRequestService and AnimalCommerceService against a real database:
 * double transitions, animals trashed in between and the effects on the other rows.
 */
class SalesServicesTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-10 09:00:00');
        $this->actor = User::factory()->owner()->create();
    }

    private function buyer(string $name = 'Pak Darto', string $whatsapp = '081234567890'): BuyerData
    {
        return new BuyerData($name, $whatsapp);
    }

    private function sale(int $amount = 25_000_000, ?BuyerData $buyer = null): SaleData
    {
        return new SaleData($amount, now(), $buyer ?? $this->buyer());
    }

    private function assertRuleBroken(callable $callback, string $fragment): void
    {
        try {
            $callback();
            $this->fail('Expected a BusinessRuleException.');
        } catch (BusinessRuleException $exception) {
            $this->assertStringContainsString($fragment, collect($exception->errors())->flatten()->implode(' '));
        }
    }

    public function test_booking_the_same_animal_twice_keeps_only_the_first_booking(): void
    {
        $animal = Animal::factory()->cow()->create();
        $service = app(BookingService::class);

        $first = $service->book($animal, $this->buyer(), new BookingData(1_000_000, '2026-06-17'), $this->actor);

        $this->assertRuleBroken(
            fn () => $service->book($animal, $this->buyer('Bu Ani', '081311112222'), new BookingData(2_000_000, null), $this->actor),
            'sudah dipesan',
        );

        $this->assertSame([$first->id], Booking::query()->pluck('id')->all());
        $this->assertSame(AnimalStatus::Booked, $animal->fresh()->status);
    }

    public function test_booking_an_animal_trashed_in_between_is_refused(): void
    {
        $animal = Animal::factory()->cow()->create();
        $stale = Animal::query()->find($animal->id);
        $animal->delete();

        $this->assertRuleBroken(
            fn () => app(BookingService::class)->book($stale, $this->buyer(), new BookingData(1_000_000, null), $this->actor),
            'sudah dihapus',
        );

        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseCount('buyers', 0);
    }

    public function test_booking_reuses_the_buyer_by_whatsapp_number(): void
    {
        $service = app(BookingService::class);
        $service->book(Animal::factory()->cow()->create(), $this->buyer('Pak Darto', '081234567890'), new BookingData(1_000_000, null), $this->actor);
        $service->book(Animal::factory()->cow()->create(), $this->buyer('Darto', '+62 812-3456-7890'), new BookingData(1_000_000, null), $this->actor);

        $this->assertDatabaseCount('buyers', 1);
        $this->assertSame(1, Booking::query()->distinct()->count('buyer_id'));
    }

    public function test_cancelling_a_booking_of_a_trashed_animal_still_closes_it(): void
    {
        $animal = Animal::factory()->cow()->booked()->create();
        $booking = $animal->activeBooking;
        $animal->delete();

        app(BookingService::class)->cancel($booking, 'Salah input');

        $this->assertNotNull($booking->fresh()->cancelled_at);
        $this->assertSame('Salah input', $booking->fresh()->cancel_reason);
        $this->assertSame(AnimalStatus::Available, Animal::withTrashed()->find($animal->id)->status);
    }

    public function test_updating_a_cancelled_booking_is_refused_and_nothing_changes(): void
    {
        $animal = Animal::factory()->cow()->booked()->create();
        $booking = $animal->activeBooking;
        $service = app(BookingService::class);
        $service->cancel($booking, 'Batal');

        $this->assertRuleBroken(fn () => $service->update($booking->fresh(), ['down_payment' => 9]), 'sudah tidak aktif');
        $this->assertNotSame(9, $booking->fresh()->down_payment);
    }

    public function test_selling_the_same_animal_twice_records_one_sale(): void
    {
        $animal = Animal::factory()->goat()->create();
        $service = app(SaleService::class);

        $service->sell($animal, $this->sale(), $this->actor);

        $this->assertRuleBroken(fn () => $service->sell($animal, $this->sale(30_000_000), $this->actor), 'sudah tercatat terjual');

        $this->assertDatabaseCount('sales', 1);
        $this->assertSame(25_000_000, Sale::query()->sole()->sale_amount);
    }

    public function test_selling_an_animal_trashed_in_between_is_refused(): void
    {
        $animal = Animal::factory()->goat()->create();
        $stale = Animal::query()->find($animal->id);
        $animal->delete();

        $this->assertRuleBroken(fn () => app(SaleService::class)->sell($stale, $this->sale(), $this->actor), 'sudah dihapus');
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_selling_releases_the_qr_tag_and_converts_the_booking(): void
    {
        $animal = Animal::factory()->cow()->booked()->withTag('Q050')->create();
        $booking = $animal->activeBooking;

        $result = app(SaleService::class)->sell($animal, new SaleData(30_000_000, now()), $this->actor);

        $this->assertSame($booking->id, $result->sale->booking_id);
        $this->assertTrue($booking->fresh()->isConverted());
        $this->assertSame('Q050', $result->releasedQrCode);
        $this->assertFalse(QrTag::query()->where('code', 'Q050')->sole()->isAssigned());
    }

    public function test_correcting_twice_is_refused(): void
    {
        $animal = Animal::factory()->goat()->create();
        $service = app(SaleService::class);
        $sale = $service->sell($animal, $this->sale(), $this->actor)->sale;

        $service->correct($sale, 'Salah pilih', $this->actor);

        try {
            $service->correct($sale, 'Lagi', $this->actor);
            $this->fail('A corrected sale must not be corrected again.');
        } catch (ModelNotFoundException) {
            $this->assertDatabaseCount('sale_corrections', 1);
        }
        $this->assertSame(AnimalStatus::Available, $animal->fresh()->status);
    }

    public function test_confirming_a_request_when_an_open_booking_exists_is_refused(): void
    {
        $request = BookingRequest::factory()->create();
        app(BookingService::class)->book($request->animal, $this->buyer('Bu Ani', '081311112222'), new BookingData(1_000_000, null), $this->actor);

        $this->assertRuleBroken(
            fn () => app(BookingRequestService::class)->confirm($request, new BookingData(500_000, null), $this->actor),
            'sudah dipesan',
        );

        $this->assertSame(BookingRequestStatus::Pending, $request->fresh()->status);
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_pending_requests_can_still_be_confirmed_after_the_feature_is_switched_off(): void
    {
        $request = BookingRequest::factory()->create();
        app(SettingsService::class)->set(['booking_requests_enabled' => false]);

        $booking = app(BookingRequestService::class)->confirm($request, new BookingData(500_000, '2026-06-17'), $this->actor);

        $this->assertSame(BookingRequestStatus::Confirmed, $request->fresh()->status);
        $this->assertSame($booking->id, $request->fresh()->booking_id);
        $this->assertSame($request->message, $booking->note);
    }

    public function test_confirming_a_request_of_a_trashed_animal_is_refused(): void
    {
        $request = BookingRequest::factory()->create();
        $request->animal->delete();

        $this->assertRuleBroken(
            fn () => app(BookingRequestService::class)->confirm($request, new BookingData(500_000, null), $this->actor),
            'sudah dihapus',
        );
        $this->assertSame(BookingRequestStatus::Pending, $request->fresh()->status);
    }

    public function test_submitting_a_request_for_a_booked_animal_is_refused(): void
    {
        $animal = Animal::factory()->cow()->booked()->create(['is_published' => true]);

        $this->assertRuleBroken(
            fn () => app(BookingRequestService::class)->submit($animal->slug, $this->buyer(), null),
            'baru saja dipesan',
        );
        $this->assertDatabaseCount('booking_requests', 0);
    }

    public function test_commerce_summary_reflects_the_animal_state(): void
    {
        $service = app(AnimalCommerceService::class);
        $available = Animal::factory()->cow()->create();
        $booked = Animal::factory()->cow()->booked()->create();
        $soldAnimal = Animal::factory()->goat()->create();
        $sale = app(SaleService::class)->sell($soldAnimal, $this->sale(), $this->actor)->sale;

        $this->assertNull($service->summary($available)->activeBooking);
        $this->assertNull($service->summary($available)->sale);
        $this->assertSame($booked->activeBooking->id, $service->summary($booked)->activeBooking?->id);
        $this->assertCount(1, $service->summary($booked)->bookings);
        $this->assertSame($sale->id, $service->summary($soldAnimal->fresh())->sale?->id);
    }
}
