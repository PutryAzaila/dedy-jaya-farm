<?php

namespace App\Services\Animals;

use App\Exceptions\BusinessRuleException;
use App\Jobs\ProcessAnimalPhoto;
use App\Models\Animal;
use App\Models\AnimalPhoto;
use App\Repositories\Contracts\AnimalPhotoRepository;
use App\Services\Media\ImageService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Animal gallery: upload (original kept private, variants built by ProcessAnimalPhoto),
 * reorder, choose cover, delete. Exactly one cover while the animal has photos.
 */
class AnimalPhotoService
{
    public const int MAX_PHOTOS_PER_ANIMAL = 12;

    public function __construct(
        private readonly AnimalPhotoRepository $photos,
        private readonly ImageService $images,
    ) {}

    /**
     * @return Collection<int, AnimalPhoto>
     */
    public function list(Animal $animal): Collection
    {
        return $this->photos->forAnimal($animal);
    }

    /**
     * @param  list<UploadedFile>  $files
     * @return Collection<int, AnimalPhoto> the new photos, in upload order
     */
    public function upload(Animal $animal, array $files): Collection
    {
        $this->ensureRoomFor($animal, count($files));

        $stored = [];

        foreach ($files as $file) {
            $stored[] = $this->images->storeOriginal($file, "animal-photos/{$animal->id}");
        }

        try {
            $created = DB::transaction(function () use ($animal, $stored): Collection {
                // Re-check under the animal lock: two uploads at once must not pass 12 photos or both claim the cover.
                $this->photos->lockAnimal($animal);
                $this->ensureRoomFor($animal, count($stored));
                $created = new Collection;

                foreach ($stored as $path) {
                    $created->push($this->photos->create($animal, $path, false));
                }

                $this->photos->ensureCover($animal);

                return $created;
            });
        } catch (\Throwable $exception) {
            foreach ($stored as $path) {
                $this->images->deleteFiles($path, null);
            }

            throw $exception;
        }

        foreach ($created as $photo) {
            ProcessAnimalPhoto::dispatch($photo);
        }

        return $created->map(fn (AnimalPhoto $photo): AnimalPhoto => $photo->refresh());
    }

    public function setCover(Animal $animal, AnimalPhoto $photo): void
    {
        DB::transaction(function () use ($animal, $photo): void {
            $this->photos->lockAnimal($animal);
            $this->photos->setCover($animal, $photo);
        });
    }

    /**
     * @param  list<int>  $orderedIds
     * @return Collection<int, AnimalPhoto>
     */
    public function reorder(Animal $animal, array $orderedIds): Collection
    {
        $current = $this->photos->forAnimal($animal)->modelKeys();
        $wanted = array_map('intval', $orderedIds);

        if (count($wanted) !== count(array_unique($wanted)) || array_diff($current, $wanted) !== [] || array_diff($wanted, $current) !== []) {
            throw BusinessRuleException::withMessages(['order' => 'Urutan foto tidak cocok. Muat ulang halaman lalu coba lagi.']);
        }

        DB::transaction(function () use ($animal, $wanted): void {
            $this->photos->lockAnimal($animal);
            $this->photos->reorder($animal, $wanted);
        });

        return $this->photos->forAnimal($animal);
    }

    public function delete(Animal $animal, AnimalPhoto $photo): void
    {
        // Re-read under lock: the processing job may have saved variants after this request loaded the photo.
        $deleted = DB::transaction(function () use ($animal, $photo): ?AnimalPhoto {
            $this->photos->lockAnimal($animal);
            $current = $this->photos->findForUpdate($photo);

            if ($current === null) {
                return null;
            }

            $this->photos->delete($current);
            $this->photos->ensureCover($animal);

            return $current;
        });

        if ($deleted !== null) {
            $this->images->deleteFiles($deleted->path, $deleted->variants);
        }
    }

    /**
     * @throws BusinessRuleException when the animal has no room for $adding more photos
     */
    private function ensureRoomFor(Animal $animal, int $adding): void
    {
        $remaining = self::MAX_PHOTOS_PER_ANIMAL - $this->photos->countFor($animal);

        if ($adding > $remaining) {
            throw BusinessRuleException::withMessages([
                'photos' => sprintf('Satu ternak paling banyak %d foto. Sisa tempat: %d foto.', self::MAX_PHOTOS_PER_ANIMAL, max(0, $remaining)),
            ]);
        }
    }
}
