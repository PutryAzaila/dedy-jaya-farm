<?php

namespace App\Services\Qr;

use App\Data\Qr\AnimalQrOverview;
use App\Data\Qr\QrAssignmentResult;
use App\Data\Qr\QrTagFilters;
use App\Enums\AnimalStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Animal;
use App\Models\QrTag;
use App\Models\QrTagAssignment;
use App\Repositories\Contracts\QrScanRepository;
use App\Repositories\Contracts\QrTagRepository;
use App\Support\Qr\QrCodeSequence;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Business rules for reusable physical QR tags.
 *
 * - A new tag may only be attached to an AVAILABLE animal; it stays while the animal is booked
 *   and is released on sale/archive (BOOKINGS/ANIMALS call releaseForAnimal()).
 * - One open assignment per tag and per animal (also enforced by unique generated columns).
 * - Taking a tag from another active (available/booked) animal requires an explicit "move"
 *   confirmation; a tag still hanging on a sold/archived/deleted animal is released silently.
 * - Every change runs in a transaction with the tag, the animal and the open assignments locked.
 */
class QrTagService
{
    public const string NOT_AVAILABLE_MESSAGE = 'QR baru hanya bisa dipasang ke ternak yang masih tersedia (belum dipesan atau terjual).';

    private const string CONFLICT_MESSAGE = 'QR ini baru saja diubah dari perangkat lain. Muat ulang halaman lalu coba lagi.';

    private const int CODE_ATTEMPTS = 5;

    public function __construct(
        private readonly QrTagRepository $tags,
        private readonly QrScanRepository $scans,
    ) {}

    /**
     * @return LengthAwarePaginator<int, QrTag>
     */
    public function list(QrTagFilters $filters): LengthAwarePaginator
    {
        return $this->tags->paginate($filters);
    }

    public function forDisplay(QrTag $tag): QrTag
    {
        return $this->tags->loadForDisplay($tag);
    }

    /**
     * Available animals for the "pasang QR" picker.
     *
     * @return Collection<int, Animal>
     */
    public function animalOptions(?string $search, bool $withoutTagOnly): Collection
    {
        return $this->tags->availableAnimalOptions($search, $withoutTagOnly, 30);
    }

    /**
     * @param  list<int>|null  $ids
     * @return Collection<int, QrTag>
     */
    public function printableTags(?array $ids): Collection
    {
        return $this->tags->tagsForPrint($ids);
    }

    /**
     * Data for the animal detail "QR" tab.
     */
    public function overviewFor(Animal $animal, bool $canManage): AnimalQrOverview
    {
        $animal->loadMissing('breed');

        return new AnimalQrOverview(
            animal: $animal,
            tag: $this->tags->currentTagForAnimal($animal),
            history: $this->tags->historyForAnimal($animal),
            scans: $this->scans->summaryForAnimal($animal->id),
            canManage: $canManage,
            attachBlockedReason: $this->attachBlockedReason($animal),
            nextCode: $this->nextCode(),
        );
    }

    /**
     * Totals for the QR page header.
     *
     * @return array{total: int, assigned: int, unassigned: int, animals_without_tag: int, scans_total: int, scans_last_30_days: int, next_code: string}
     */
    public function stats(): array
    {
        $scans = $this->scans->totals();

        return [
            ...$this->tags->tagCounts(),
            'scans_total' => $scans['total'],
            'scans_last_30_days' => $scans['last_30_days'],
            'next_code' => $this->nextCode(),
        ];
    }

    public function sequence(): QrCodeSequence
    {
        return new QrCodeSequence(
            (string) config('farm.qr.code_prefix', 'Q'),
            (int) config('farm.qr.code_min_digits', 3),
        );
    }

    /**
     * The code the next automatically created tag will get (preview only).
     */
    public function nextCode(): string
    {
        return $this->sequence()->next($this->tags->codesStartingWith((string) config('farm.qr.code_prefix', 'Q')));
    }

    /**
     * Create one tag; without a code the next sequential code is used.
     */
    public function create(?string $code = null, ?string $labelNote = null): QrTag
    {
        if (filled($code)) {
            return $this->tags->create(['code' => QrCodeSequence::normalize((string) $code), 'label_note' => $labelNote]);
        }

        return $this->withFreshCodes(1, fn (array $codes): QrTag => $this->tags->create([
            'code' => $codes[0],
            'label_note' => $labelNote,
        ]));
    }

    /**
     * Create $count blank tags with consecutive codes (for pre-printing).
     *
     * @return Collection<int, QrTag>
     */
    public function createMany(int $count): Collection
    {
        return $this->withFreshCodes($count, fn (array $codes): Collection => DB::transaction(
            fn (): Collection => collect($codes)->map(fn (string $code): QrTag => $this->tags->create(['code' => $code])),
        ));
    }

    public function updateNote(QrTag $tag, ?string $labelNote): QrTag
    {
        return $this->tags->updateNote($tag, $labelNote);
    }

    /**
     * Only tags that were never attached nor scanned may be deleted (printed tags are reused instead).
     */
    public function delete(QrTag $tag): void
    {
        DB::transaction(function () use ($tag): void {
            $locked = $this->tags->lockTag($tag->id);

            if ($this->tags->hasEverBeenAssigned($locked)) {
                throw BusinessRuleException::withMessages([
                    'qr_tag' => "QR {$locked->code} sudah pernah dipasang, jadi tidak bisa dihapus. Lepas saja dari ternak, biarkan sebagai QR kosong, lalu pakai lagi.",
                ]);
            }

            if ($this->scans->existsForTag($locked->id)) {
                throw BusinessRuleException::withMessages([
                    'qr_tag' => "QR {$locked->code} sudah pernah dipindai, jadi tidak bisa dihapus. Biarkan saja sebagai QR kosong dan pakai lagi.",
                ]);
            }

            $this->tags->delete($locked);
        });
    }

    public function findAnimal(int $animalId): Animal
    {
        return $this->tags->findAnimal($animalId);
    }

    public function assign(QrTag $tag, Animal $animal, ?int $assignedBy = null, bool $move = false): QrAssignmentResult
    {
        return $this->guardConflicts(fn (): QrAssignmentResult => DB::transaction(function () use ($tag, $animal, $assignedBy, $move): QrAssignmentResult {
            $lockedTag = $this->tags->lockTag($tag->id);
            $lockedAnimal = $this->tags->lockAnimal($animal->id);
            $tagAssignment = $this->tags->lockOpenAssignmentForTag($lockedTag->id);

            if ($tagAssignment !== null && (int) $tagAssignment->animal_id === $lockedAnimal->id) {
                return new QrAssignmentResult($lockedTag, $lockedAnimal, changed: false);
            }

            $this->ensureCanReceiveTag($lockedAnimal);

            $movedFrom = null;

            if ($tagAssignment !== null) {
                $holder = $tagAssignment->animal;

                if ($this->isActiveHolder($holder)) {
                    if (! $move) {
                        throw BusinessRuleException::withMessages([
                            'move' => "QR {$lockedTag->code} masih terpasang di {$holder->display_name} ({$holder->tag_number}). Pindahkan ke ternak ini?",
                        ]);
                    }

                    $movedFrom = $holder;
                }

                $this->tags->releaseAssignment($tagAssignment);
            }

            $releasedTagCode = $this->releaseOpenAssignmentOf($lockedAnimal);

            $this->tags->createAssignment($lockedTag->id, $lockedAnimal->id, $assignedBy);

            return new QrAssignmentResult($lockedTag, $lockedAnimal, movedFrom: $movedFrom, releasedTagCode: $releasedTagCode);
        }));
    }

    /**
     * One step "Buat & pasang QR": creates the next code and attaches it to the animal.
     */
    public function createAndAssign(Animal $animal, ?int $assignedBy = null): QrTag
    {
        return $this->withFreshCodes(1, fn (array $codes): QrTag => DB::transaction(function () use ($animal, $assignedBy, $codes): QrTag {
            $lockedAnimal = $this->tags->lockAnimal($animal->id);
            $this->ensureCanReceiveTag($lockedAnimal);

            $current = $this->tags->lockOpenAssignmentForAnimal($lockedAnimal->id);

            if ($current !== null) {
                throw BusinessRuleException::withMessages([
                    'animal_id' => "Ternak ini sudah punya QR {$current->qrTag->code}.",
                ]);
            }

            $tag = $this->tags->create(['code' => $codes[0]]);
            $this->tags->createAssignment($tag->id, $lockedAnimal->id, $assignedBy);

            return $tag;
        }));
    }

    /**
     * Release a tag from whichever animal holds it. Returns that animal.
     */
    public function release(QrTag $tag): Animal
    {
        return DB::transaction(function () use ($tag): Animal {
            $lockedTag = $this->tags->lockTag($tag->id);
            $assignment = $this->tags->lockOpenAssignmentForTag($lockedTag->id);

            if ($assignment === null) {
                throw BusinessRuleException::withMessages([
                    'qr_tag' => "QR {$lockedTag->code} belum dipasang ke ternak mana pun.",
                ]);
            }

            $this->tags->releaseAssignment($assignment);

            return $assignment->animal;
        });
    }

    /**
     * Release the animal's tag (if any). Safe to call inside another module's transaction
     * (sale, archive, delete). Returns the released tag or null.
     */
    public function releaseForAnimal(Animal $animal): ?QrTag
    {
        return DB::transaction(function () use ($animal): ?QrTag {
            $assignment = $this->tags->lockOpenAssignmentForAnimal($animal->id);

            if ($assignment === null) {
                return null;
            }

            $this->tags->releaseAssignment($assignment);

            return $assignment->qrTag;
        });
    }

    /**
     * Why this animal cannot get a new tag right now, or null when it can.
     */
    public function attachBlockedReason(Animal $animal): ?string
    {
        return $animal->status === AnimalStatus::Available && ! $animal->trashed() ? null : self::NOT_AVAILABLE_MESSAGE;
    }

    private function ensureCanReceiveTag(Animal $animal): void
    {
        if ($this->attachBlockedReason($animal) !== null) {
            throw BusinessRuleException::withMessages(['animal_id' => self::NOT_AVAILABLE_MESSAGE]);
        }
    }

    private function isActiveHolder(?Animal $holder): bool
    {
        return $holder !== null
            && ! $holder->trashed()
            && in_array($holder->status, [AnimalStatus::Available, AnimalStatus::Booked], true);
    }

    private function releaseOpenAssignmentOf(Animal $animal): ?string
    {
        $assignment = $this->tags->lockOpenAssignmentForAnimal($animal->id);

        if (! $assignment instanceof QrTagAssignment) {
            return null;
        }

        $this->tags->releaseAssignment($assignment);

        return $assignment->qrTag->code;
    }

    /**
     * Run $callback with freshly computed sequential codes, retrying when another request
     * took the same code at the same moment (unique index on qr_tags.code).
     *
     * @template TResult
     *
     * @param  callable(list<string>): TResult  $callback
     * @return TResult
     */
    private function withFreshCodes(int $count, callable $callback): mixed
    {
        $prefix = (string) config('farm.qr.code_prefix', 'Q');

        for ($attempt = 1; ; $attempt++) {
            $codes = $this->sequence()->nextMany($this->tags->codesStartingWith($prefix), $count);

            try {
                return $callback($codes);
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt >= self::CODE_ATTEMPTS) {
                    throw BusinessRuleException::withMessages(['code' => self::CONFLICT_MESSAGE]);
                }
            }
        }
    }

    /**
     * @template TResult
     *
     * @param  callable(): TResult  $callback
     * @return TResult
     */
    private function guardConflicts(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (UniqueConstraintViolationException) {
            throw BusinessRuleException::withMessages(['qr_tag' => self::CONFLICT_MESSAGE]);
        }
    }
}
