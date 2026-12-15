<?php

namespace App\Services\Sales;

use App\Data\Sales\BookingData;
use App\Data\Sales\BuyerData;
use App\Enums\AnimalStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Animal;
use App\Models\Booking;
use App\Models\User;
use App\Repositories\Contracts\BookingRepository;
use App\Repositories\Contracts\BuyerRepository;
use App\Repositories\Contracts\SalesAnimalRepository;
use Illuminate\Support\Facades\DB;

/**
 * Booking lifecycle: book (available → booked), edit terms, cancel (booked → available).
 * Every transition locks the animal row first so two staff members cannot book or sell
 * the same animal at the same time. Bookings are never auto-cancelled when they expire.
 */
class BookingService
{
    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly BuyerRepository $buyers,
        private readonly SalesAnimalRepository $animals,
    ) {}

    public function book(Animal $animal, BuyerData $buyer, BookingData $terms, User $actor): Booking
    {
        return DB::transaction(function () use ($animal, $buyer, $terms, $actor): Booking {
            $locked = $this->lockAnimal($animal->id);
            $buyerModel = $this->buyers->upsertByWhatsapp($buyer);

            return $this->createLocked($locked, $buyerModel->id, $terms, $actor);
        });
    }

    /**
     * Create the booking for an animal that the caller already locked inside its transaction.
     */
    public function createLocked(Animal $lockedAnimal, int $buyerId, BookingData $terms, User $actor): Booking
    {
        $this->assertBookable($lockedAnimal);

        $booking = $this->bookings->create([
            'animal_id' => $lockedAnimal->id,
            'buyer_id' => $buyerId,
            'down_payment' => $terms->downPayment,
            'booked_at' => now(),
            'expires_at' => $terms->expiresAt,
            'note' => $terms->note,
            'created_by' => $actor->id,
        ]);

        $this->animals->updateStatus($lockedAnimal, AnimalStatus::Booked);

        return $booking;
    }

    /**
     * Change the down payment, deadline or note of an active booking. Only the given keys change.
     *
     * @param  array{down_payment?: int, expires_at?: ?string, note?: ?string}  $changes
     */
    public function update(Booking $booking, array $changes): Booking
    {
        return DB::transaction(function () use ($booking, $changes): Booking {
            $locked = $this->bookings->lockForUpdate($booking);

            if (! $locked->isActive()) {
                throw BusinessRuleException::withMessages([
                    'booking' => 'Booking ini sudah tidak aktif, jadi tidak bisa diubah.',
                ]);
            }

            return $this->bookings->update($locked, $changes);
        });
    }

    public function cancel(Booking $booking, string $reason): Booking
    {
        return DB::transaction(function () use ($booking, $reason): Booking {
            $animal = $this->lockAnimal($booking->animal_id, allowTrashed: true);
            $locked = $this->bookings->lockForUpdate($booking);

            if (! $locked->isActive()) {
                throw BusinessRuleException::withMessages(['booking' => 'Booking ini sudah tidak aktif.']);
            }

            $this->bookings->update($locked, ['cancelled_at' => now(), 'cancel_reason' => $reason]);

            if ($animal->status === AnimalStatus::Booked) {
                $this->animals->updateStatus($animal, AnimalStatus::Available);
            }

            return $locked;
        });
    }

    private function lockAnimal(int $animalId, bool $allowTrashed = false): Animal
    {
        $animal = $this->animals->lockForUpdate($animalId);

        if ($animal === null || (! $allowTrashed && $animal->trashed())) {
            throw BusinessRuleException::withMessages(['animal' => 'Ternak ini sudah dihapus.']);
        }

        return $animal;
    }

    private function assertBookable(Animal $animal): void
    {
        if ($animal->trashed()) {
            throw BusinessRuleException::withMessages(['animal' => 'Ternak ini sudah dihapus.']);
        }

        $message = match ($animal->status) {
            AnimalStatus::Available => null,
            AnimalStatus::Booked => 'Ternak ini sudah dipesan. Batalkan booking lama dulu jika ingin mengganti pembeli.',
            AnimalStatus::Sold => 'Ternak ini sudah terjual, jadi tidak bisa di-booking.',
            AnimalStatus::Archived => 'Ternak ini sudah diarsipkan, jadi tidak bisa di-booking.',
        };

        if ($message !== null) {
            throw BusinessRuleException::withMessages(['animal' => $message]);
        }
    }
}
