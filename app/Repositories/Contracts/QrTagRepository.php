<?php

namespace App\Repositories\Contracts;

use App\Data\Qr\QrTagFilters;
use App\Models\Animal;
use App\Models\QrTag;
use App\Models\QrTagAssignment;
use App\Repositories\Eloquent\EloquentQrTagRepository;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Querying and persistence of QR tags and their assignment history.
 */
#[Bind(EloquentQrTagRepository::class)]
interface QrTagRepository
{
    /**
     * Tags with the current animal, scan counts and last scan, newest first.
     *
     * @return LengthAwarePaginator<int, QrTag>
     */
    public function paginate(QrTagFilters $filters): LengthAwarePaginator;

    /**
     * Load everything the API shows for one tag (current animal, counts, history).
     */
    public function loadForDisplay(QrTag $tag): QrTag;

    /**
     * Tag by (normalized) code with its open assignment and that animal, trashed animals included.
     */
    public function findByCode(string $code): ?QrTag;

    /**
     * @return list<string>
     */
    public function codesStartingWith(string $prefix): array;

    public function codeExists(string $code): bool;

    /**
     * @param  array{code: string, label_note?: ?string}  $attributes
     */
    public function create(array $attributes): QrTag;

    public function updateNote(QrTag $tag, ?string $note): QrTag;

    public function delete(QrTag $tag): void;

    public function hasEverBeenAssigned(QrTag $tag): bool;

    public function findAnimal(int $animalId): Animal;

    /**
     * Tags by id for a bulk action, keyed by id.
     *
     * @param  list<int>  $ids
     * @return Collection<int, QrTag>
     */
    public function findManyForBulk(array $ids): Collection;

    /**
     * Ids of the tags currently attached to the given animals, in the animals' order.
     *
     * @param  list<int>  $animalIds
     * @return array<int, int> animal id => tag id (animals without a tag are left out)
     */
    public function openTagIdsForAnimals(array $animalIds): array;

    public function lockTag(int $tagId): QrTag;

    public function lockAnimal(int $animalId): Animal;

    public function lockOpenAssignmentForTag(int $tagId): ?QrTagAssignment;

    public function lockOpenAssignmentForAnimal(int $animalId): ?QrTagAssignment;

    public function createAssignment(int $tagId, int $animalId, ?int $assignedBy): QrTagAssignment;

    public function releaseAssignment(QrTagAssignment $assignment): void;

    /**
     * The tag currently on the animal, with display data, or null.
     */
    public function currentTagForAnimal(Animal $animal): ?QrTag;

    /**
     * Assignment history of an animal (newest first) with the tag of each row.
     *
     * @return Collection<int, QrTagAssignment>
     */
    public function historyForAnimal(Animal $animal): Collection;

    /**
     * Available animals for the "pasang QR" picker, with their current tag code.
     *
     * @return Collection<int, Animal>
     */
    public function availableAnimalOptions(?string $search, bool $withoutTagOnly, int $limit): Collection;

    /**
     * Tags to print: the given ids (kept in the given order), or every attached tag when null.
     *
     * @param  list<int>|null  $ids
     * @return Collection<int, QrTag>
     */
    public function tagsForPrint(?array $ids): Collection;

    /**
     * @return array{total: int, assigned: int, unassigned: int, animals_without_tag: int}
     */
    public function tagCounts(): array;
}
