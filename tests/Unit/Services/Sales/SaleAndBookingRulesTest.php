<?php

namespace Tests\Unit\Services\Sales;

use App\Data\Sales\BookingData;
use App\Data\Sales\BuyerData;
use App\Data\Sales\SaleData;
use App\Enums\AnimalStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Animal;
use App\Models\Booking;
use App\Models\Buyer;
use App\Models\Sale;
use App\Models\User;
use App\Repositories\Contracts\BookingRepository;
use App\Repositories\Contracts\BuyerRepository;
use App\Repositories\Contracts\SaleCorrectionRepository;
use App\Repositories\Contracts\SaleRepository;
use App\Repositories\Contracts\SalesAnimalRepository;
use App\Services\Sales\BookingService;
use App\Services\Sales\SaleService;
use Illuminate\Support\Carbon;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Status transition rules of the sales services, with every repository mocked (no database rows).
 */
class SaleAndBookingRulesTest extends TestCase
{
    private MockInterface $bookings;

    private MockInterface $buyers;

    private MockInterface $animals;

    private MockInterface $sales;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bookings = Mockery::mock(BookingRepository::class);
        $this->buyers = Mockery::mock(BuyerRepository::class);
        $this->animals = Mockery::mock(SalesAnimalRepository::class);
        $this->sales = Mockery::mock(SaleRepository::class);
    }

    private function bookingService(): BookingService
    {
        return new BookingService($this->bookings, $this->buyers, $this->animals);
    }

    private function saleService(): SaleService
    {
        return new SaleService($this->sales, Mockery::mock(SaleCorrectionRepository::class), $this->bookings, $this->buyers, $this->animals);
    }

    private function animal(AnimalStatus $status, int $id = 1): Animal
    {
        $animal = (new Animal)->forceFill(['status' => $status]);
        $animal->id = $id;

        return $animal;
    }

    private function actor(): User
    {
        $user = new User;
        $user->id = 9;

        return $user;
    }

    /**
     * @return array<string, array{AnimalStatus, ?string}>
     */
    public static function bookableStatuses(): array
    {
        return [
            'available can be booked' => [AnimalStatus::Available, null],
            'booked cannot be booked again' => [AnimalStatus::Booked, 'sudah dipesan'],
            'sold cannot be booked' => [AnimalStatus::Sold, 'sudah terjual'],
            'archived cannot be booked' => [AnimalStatus::Archived, 'diarsipkan'],
        ];
    }

    #[DataProvider('bookableStatuses')]
    public function test_booking_is_only_allowed_for_available_animals(AnimalStatus $status, ?string $errorFragment): void
    {
        $animal = $this->animal($status);

        if ($errorFragment === null) {
            $this->bookings->shouldReceive('create')->once()->andReturn(new Booking);
            $this->animals->shouldReceive('updateStatus')->once()->with($animal, AnimalStatus::Booked);
        } else {
            $this->bookings->shouldNotReceive('create');
            $this->animals->shouldNotReceive('updateStatus');
            $this->expectException(BusinessRuleException::class);
            $this->expectExceptionMessage($errorFragment);
        }

        $this->bookingService()->createLocked($animal, 3, new BookingData(500_000, null), $this->actor());
    }

    public function test_cancelling_a_booking_frees_a_booked_animal(): void
    {
        $booking = (new Booking)->forceFill(['animal_id' => 1, 'cancelled_at' => null])->setRelation('sale', null);
        $animal = $this->animal(AnimalStatus::Booked);

        $this->animals->shouldReceive('lockForUpdate')->with(1)->andReturn($animal);
        $this->bookings->shouldReceive('lockForUpdate')->andReturn($booking);
        $this->bookings->shouldReceive('update')->once()->andReturn($booking);
        $this->animals->shouldReceive('updateStatus')->once()->with($animal, AnimalStatus::Available);

        $this->assertSame($booking, $this->bookingService()->cancel($booking, 'Batal'));
    }

    public function test_cancelling_an_inactive_booking_is_refused(): void
    {
        $booking = (new Booking)->forceFill(['animal_id' => 1, 'cancelled_at' => '2026-01-01 00:00:00'])->setRelation('sale', null);

        $this->animals->shouldReceive('lockForUpdate')->andReturn($this->animal(AnimalStatus::Available));
        $this->bookings->shouldReceive('lockForUpdate')->andReturn($booking);
        $this->bookings->shouldNotReceive('update');
        $this->expectException(BusinessRuleException::class);

        $this->bookingService()->cancel($booking, 'Batal');
    }

    public function test_editing_an_inactive_booking_is_refused(): void
    {
        $booking = (new Booking)->forceFill(['cancelled_at' => '2026-01-01 00:00:00'])->setRelation('sale', null);

        $this->bookings->shouldReceive('lockForUpdate')->andReturn($booking);
        $this->bookings->shouldNotReceive('update');
        $this->expectException(BusinessRuleException::class);

        $this->bookingService()->update($booking, ['down_payment' => 1]);
    }

    /**
     * @return array<string, array{AnimalStatus, bool}>
     */
    public static function sellableStatuses(): array
    {
        return [
            'available' => [AnimalStatus::Available, true],
            'booked' => [AnimalStatus::Booked, true],
            'sold' => [AnimalStatus::Sold, false],
            'archived' => [AnimalStatus::Archived, false],
        ];
    }

    #[DataProvider('sellableStatuses')]
    public function test_selling_is_only_allowed_from_available_or_booked(AnimalStatus $status, bool $allowed): void
    {
        $animal = $this->animal($status);
        $this->animals->shouldReceive('lockForUpdate')->andReturn($animal);
        $buyer = (new Buyer)->forceFill(['name' => 'X']);
        $buyer->id = 4;

        if ($allowed) {
            $this->bookings->shouldReceive('lockActiveForAnimal')->andReturn(null);
            $this->buyers->shouldReceive('upsertByWhatsapp')->andReturn($buyer);
            $this->sales->shouldReceive('create')->once()->andReturn(new Sale);
            $this->animals->shouldReceive('updateStatus')->once()->with($animal, AnimalStatus::Sold);
            $this->animals->shouldReceive('releaseQrTag')->once()->andReturn('Q001');
        } else {
            $this->sales->shouldNotReceive('create');
            $this->expectException(BusinessRuleException::class);
        }

        $result = $this->saleService()->sell($animal, new SaleData(1_000_000, Carbon::parse('2026-01-01'), new BuyerData('X', '6281')), $this->actor());

        $this->assertSame('Q001', $result->releasedQrCode);
    }

    public function test_selling_without_buyer_or_booking_requires_a_buyer_name(): void
    {
        $this->animals->shouldReceive('lockForUpdate')->andReturn($this->animal(AnimalStatus::Available));
        $this->bookings->shouldReceive('lockActiveForAnimal')->andReturn(null);
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Nama pembeli wajib diisi');

        $this->saleService()->sell($this->animal(AnimalStatus::Available), new SaleData(1_000_000, Carbon::parse('2026-01-01')), $this->actor());
    }

    public function test_sale_amount_below_the_booking_down_payment_is_refused(): void
    {
        $booking = (new Booking)->forceFill(['buyer_id' => 4, 'down_payment' => 2_000_000]);
        $this->animals->shouldReceive('lockForUpdate')->andReturn($this->animal(AnimalStatus::Booked));
        $this->bookings->shouldReceive('lockActiveForAnimal')->andReturn($booking);
        $this->sales->shouldNotReceive('create');
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Rp 2.000.000');

        $this->saleService()->sell($this->animal(AnimalStatus::Booked), new SaleData(1_000_000, Carbon::parse('2026-01-01')), $this->actor());
    }

    public function test_selling_to_a_different_buyer_cancels_the_active_booking(): void
    {
        $booking = (new Booking)->forceFill(['buyer_id' => 4, 'down_payment' => 500_000]);
        $other = (new Buyer)->forceFill(['name' => 'Lain']);
        $other->id = 5;
        $animal = $this->animal(AnimalStatus::Booked);

        $this->animals->shouldReceive('lockForUpdate')->andReturn($animal);
        $this->bookings->shouldReceive('lockActiveForAnimal')->andReturn($booking);
        $this->buyers->shouldReceive('upsertByWhatsapp')->andReturn($other);
        $this->bookings->shouldReceive('update')->once()->withArgs(
            fn (Booking $given, array $attributes): bool => $attributes['cancel_reason'] === SaleService::SOLD_TO_OTHER_BUYER_REASON,
        )->andReturn($booking);
        $this->sales->shouldReceive('create')->once()
            ->withArgs(fn (array $attributes): bool => $attributes['booking_id'] === null && $attributes['buyer_id'] === 5)
            ->andReturn(new Sale);
        $this->animals->shouldReceive('updateStatus')->once();
        $this->animals->shouldReceive('releaseQrTag')->once()->andReturn(null);

        $result = $this->saleService()->sell($animal, new SaleData(100, Carbon::parse('2026-01-01'), new BuyerData('Lain', '6282')), $this->actor());

        $this->assertNull($result->releasedQrCode);
    }
}
