<?php

namespace App\Models;

use App\Policies\WeightRecordPolicy;
use App\Services\Records\WeightPhotoStorage;
use Database\Factories\WeightRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $animal_id
 * @property Carbon $weighed_at
 * @property string $weight_kg
 * @property ?string $note
 * @property ?string $photo_path
 * @property ?string $youtube_url
 * @property ?int $created_by
 */
#[Fillable(['animal_id', 'weighed_at', 'weight_kg', 'note', 'photo_path', 'youtube_url', 'created_by'])]
#[UsePolicy(WeightRecordPolicy::class)]
class WeightRecord extends Model
{
    /** @use HasFactory<WeightRecordFactory> */
    use HasFactory, Prunable, SoftDeletes;

    /** Days a soft-deleted record is kept before `model:prune` removes it for good. */
    public const int PRUNE_AFTER_DAYS = 30;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weighed_at' => 'date',
            'weight_kg' => 'decimal:2',
        ];
    }

    /**
     * Soft-deleted rows older than the retention window are removed by `model:prune`.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('deleted_at', '<=', now()->subDays(self::PRUNE_AFTER_DAYS));
    }

    /**
     * The photo was kept while the record sat in the trash (for undo); remove it with the record.
     */
    protected function pruning(): void
    {
        app(WeightPhotoStorage::class)->delete($this->photo_path);
    }

    /**
     * @return BelongsTo<Animal, $this>
     */
    public function animal(): BelongsTo
    {
        return $this->belongsTo(Animal::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
