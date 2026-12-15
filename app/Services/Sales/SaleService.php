<?php

namespace App\Services\Sales;

use App\Data\Sales\SaleData;
use App\Data\Sales\SaleResult;
use App\Enums\AnimalStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Animal;
use App\Models\Sale;
use App\Models\SaleCorrection;
use App\Models\User;
use App\Repositories\Contracts\BookingRepository;
use App\Repositories\Contracts\BuyerRepository;
use App\Repositories\Contracts\SaleCorrectionRepository;
use App\Repositories\Contracts\SaleRepository;
use App\Repositories\Contracts\SalesAnimalRepository;
use Illuminate\Support\Facades\DB;

/**
 * Sale lifecycle: mark sold (available|booked → sold, converts the active booking, releases the QR tag;
 * selling a booked animal to a different buyer cancels that booking instead of converting it)
 * and the owner-only correction (deletes the sale, keeps a snapshot, restores the previous status).
 */
class SaleService
{
    /**
     * Cancel reason stored on an active booking when the animal is sold to someone else.
     */
    public const string SOLD_TO_OTHER_BUYER_REASON = 'Dijual ke pembeli lain.';

    public function __construct(
        private readonly SaleRepository $sales,
        private readonly SaleCorrectionRepository $corrections,
        private readonly BookingRepository $bookings,
        private readonly BuyerRepository $buyers,
        private readonly SalesAnimalRepository $animals,
    ) {}

    public function sell(Animal $animal, SaleData $data, User $actor): SaleResult
    {
        return DB::transaction(function () use ($animal, $data, $actor): SaleResult {
            $locked = $this->animals->lockForUpdate($animal->id);

            if ($locked === null || $locked->trashed()) {
                throw BusinessRuleException::withMessages(['animal' => 'Ternak ini sudah dihapus.']);
            }

            $this->assertSellable($locked);

            $booking = $this->bookings->lockActiveForAnimal($locked);

            $buyerId = match (true) {
                $data->buyer !== null => $this->buyers->upsertByWhatsapp($data->buyer)->id,
                $booking !== null => $booking->buyer_id,
                default => throw BusinessRuleException::withMessages(['buyer_name' => 'Nama pembeli wajib diisi.']),
            };

            if ($booking !== null && $booking->buyer_id !== $buyerId) {
                $this->bookings->update($booking, [
                    'cancelled_at' => now(),
                    'cancel_reason' => self::SOLD_TO_OTHER_BUYER_REASON,
                ]);
                $booking = null;
            }

            if ($booking !== null && $data->saleAmount < $booking->down_payment) {
                throw BusinessRuleException::withMessages([
                    'sale_amount' => 'Harga jual tidak boleh lebih kecil dari DP yang sudah dibayar (Rp '
                        .number_format($booking->down_payment, 0, ',', '.').').',
                ]);
            }

            $sale = $this->sales->create([
                'animal_id' => $locked->id,
                'booking_id' => $booking?->id,
                'buyer_id' => $buyerId,
                'sale_amount' => $data->saleAmount,
                'sold_at' => $data->soldAt,
                'note' => $data->note,
                'created_by' => $actor->id,
            ]);

            $this->animals->updateStatus($locked, AnimalStatus::Sold);
            $releasedCode = $this->animals->releaseQrTag($locked);

            return new SaleResult($sale, $releasedCode);
        });
    }

    public function correct(Sale $sale, string $reason, User $actor): SaleCorrection
    {
        return DB::transaction(function () use ($sale, $reason, $actor): SaleCorrection {
            $animal = $this->animals->lockForUpdate($sale->animal_id);
            $locked = $this->sales->lockForUpdate($sale);

            if ($animal === null || $animal->trashed()) {
                throw BusinessRuleException::withMessages(['sale' => 'Ternak ini ada di Sampah. Pulihkan ternaknya dulu.']);
            }

            if ($animal->status !== AnimalStatus::Sold) {
                throw BusinessRuleException::withMessages(['sale' => 'Status ternak sudah berubah, penjualan ini tidak bisa dikoreksi.']);
            }

            $locked->loadMissing('booking');
            $restoredStatus = $locked->booking !== null && $locked->booking->cancelled_at === null
                ? AnimalStatus::Booked
                : AnimalStatus::Available;

            $correction = $this->corrections->create([
                'sale_id' => $locked->id,
                'animal_id' => $locked->animal_id,
                'buyer_id' => $locked->buyer_id,
                'booking_id' => $locked->booking_id,
                'sale_amount' => $locked->sale_amount,
                'sold_at' => $locked->sold_at,
                'sale_note' => $locked->note,
                'reason' => $reason,
                'previous_status' => $restoredStatus,
                'corrected_by' => $actor->id,
                'corrected_at' => now(),
            ]);

            $this->sales->delete($locked);
            $this->animals->updateStatus($animal, $restoredStatus);

            return $correction;
        });
    }

    private function assertSellable(Animal $animal): void
    {
        $message = match ($animal->status) {
            AnimalStatus::Available, AnimalStatus::Booked => null,
            AnimalStatus::Sold => 'Ternak ini sudah tercatat terjual.',
            AnimalStatus::Archived => 'Ternak yang diarsipkan tidak bisa dijual. Pulihkan dari arsip dulu.',
        };

        if ($message !== null) {
            throw BusinessRuleException::withMessages(['animal' => $message]);
        }
    }
}
