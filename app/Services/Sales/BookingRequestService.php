<?php

namespace App\Services\Sales;

use App\Data\Sales\BookingData;
use App\Data\Sales\BuyerData;
use App\Enums\AnimalStatus;
use App\Enums\BookingRequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Animal;
use App\Models\Booking;
use App\Models\BookingRequest;
use App\Models\User;
use App\Repositories\Contracts\BookingRequestRepository;
use App\Repositories\Contracts\BuyerRepository;
use App\Repositories\Contracts\SalesAnimalRepository;
use Illuminate\Support\Facades\DB;

/**
 * Public "Ajukan booking" requests: a visitor submits (animal stays available), staff confirm
 * (creates a real booking) or reject with a reason.
 */
class BookingRequestService
{
    public function __construct(
        private readonly BookingRequestRepository $requests,
        private readonly BuyerRepository $buyers,
        private readonly SalesAnimalRepository $animals,
        private readonly BookingService $bookingService,
    ) {}

    /**
     * Idempotent per animal + buyer WhatsApp: the animal row is locked, so simultaneous submits
     * of the same buyer end up with the one pending request (wasRecentlyCreated is false for a repeat).
     */
    public function submit(string $animalSlug, BuyerData $buyer, ?string $message): BookingRequest
    {
        $animal = $this->animals->findBySlug($animalSlug);

        $this->ensureAcceptingRequests($animal);

        return DB::transaction(function () use ($animal, $buyer, $message): BookingRequest {
            $locked = $this->animals->lockForUpdate($animal->id);
            $this->ensureAcceptingRequests($locked);

            $buyerModel = $this->buyers->upsertByWhatsapp($buyer, refreshDetails: false);
            $existing = $this->requests->findPending($locked->id, $buyerModel->id);

            if ($existing !== null) {
                return $existing->setRelation('animal', $locked);
            }

            $request = $this->requests->create([
                'animal_id' => $locked->id,
                'buyer_id' => $buyerModel->id,
                'message' => $message,
                'status' => BookingRequestStatus::Pending,
            ]);

            return $request->setRelation('animal', $locked);
        });
    }

    private function ensureAcceptingRequests(?Animal $animal): void
    {
        if ($animal === null || $animal->trashed() || ! $animal->is_published || ! in_array($animal->status, [AnimalStatus::Available, AnimalStatus::Booked], true)) {
            throw BusinessRuleException::withMessages(['animal_slug' => 'Ternak ini sudah tidak tersedia.']);
        }

        if ($animal->status === AnimalStatus::Booked) {
            throw BusinessRuleException::withMessages(['animal_slug' => 'Maaf, ternak ini baru saja dipesan pembeli lain.']);
        }
    }

    public function confirm(BookingRequest $request, BookingData $terms, User $actor): Booking
    {
        return DB::transaction(function () use ($request, $terms, $actor): Booking {
            $animal = $this->animals->lockForUpdate($request->animal_id);
            $locked = $this->lockPending($request);

            if ($animal === null) {
                throw BusinessRuleException::withMessages(['animal' => 'Ternak ini sudah dihapus.']);
            }

            $booking = $this->bookingService->createLocked(
                $animal,
                $locked->buyer_id,
                new BookingData($terms->downPayment, $terms->expiresAt, $terms->note ?? $locked->message),
                $actor,
            );

            $this->requests->update($locked, [
                'status' => BookingRequestStatus::Confirmed,
                'booking_id' => $booking->id,
                'handled_by' => $actor->id,
                'handled_at' => now(),
            ]);

            return $booking;
        });
    }

    public function reject(BookingRequest $request, string $reason, User $actor): BookingRequest
    {
        return DB::transaction(function () use ($request, $reason, $actor): BookingRequest {
            $locked = $this->lockPending($request);

            return $this->requests->update($locked, [
                'status' => BookingRequestStatus::Rejected,
                'rejection_reason' => $reason,
                'handled_by' => $actor->id,
                'handled_at' => now(),
            ]);
        });
    }

    private function lockPending(BookingRequest $request): BookingRequest
    {
        $locked = $this->requests->lockForUpdate($request);

        if ($locked->status !== BookingRequestStatus::Pending) {
            throw BusinessRuleException::withMessages(['booking_request' => 'Permintaan ini sudah diproses sebelumnya.']);
        }

        return $locked;
    }
}
