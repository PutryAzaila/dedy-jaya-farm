<?php

namespace App\Models;

use App\Enums\HealthCategory;
use App\Enums\HealthTaskStatus;
use App\Policies\HealthRecordPolicy;
use Carbon\CarbonInterface;
use Database\Factories\HealthRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A health history entry and/or a scheduled task. `cost` is private and hidden from
 * serialization; the task status is derived from the dates.
 *
 * @property int $id
 * @property int $animal_id
 * @property HealthCategory $category
 * @property string $title
 * @property ?string $description
 * @property ?Carbon $scheduled_for
 * @property ?Carbon $performed_at
 * @property ?Carbon $skipped_at
 * @property ?string $skip_reason
 * @property ?string $product_or_dose
 * @property ?string $vet_name
 * @property ?int $cost
 * @property bool $is_public
 * @property ?string $youtube_url
 * @property ?int $created_by
 * @property-read HealthTaskStatus $task_status
 */
#[Fillable([
    'animal_id', 'category', 'title', 'description', 'scheduled_for', 'performed_at', 'skipped_at',
    'skip_reason', 'product_or_dose', 'vet_name', 'cost', 'is_public', 'youtube_url', 'created_by',
])]
#[Hidden(['cost'])]
#[UsePolicy(HealthRecordPolicy::class)]
class HealthRecord extends Model
{
    /** @use HasFactory<HealthRecordFactory> */
    use HasFactory, Prunable, SoftDeletes;

    /** Days a soft-deleted record is kept before `model:prune` removes it for good. */
    public const int PRUNE_AFTER_DAYS = 30;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => HealthCategory::class,
            'scheduled_for' => 'date',
            'performed_at' => 'date',
            'skipped_at' => 'datetime',
            'cost' => 'integer',
            'is_public' => 'boolean',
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

    /**
     * @return Attribute<HealthTaskStatus, never>
     */
    protected function taskStatus(): Attribute
    {
        return Attribute::get(fn (): HealthTaskStatus => HealthTaskStatus::derive(
            $this->scheduled_for,
            $this->performed_at,
            $this->skipped_at,
            now(),
        ))->withoutObjectCaching();
    }

    /**
     * Scheduled tasks not yet performed or skipped.
     */
    #[Scope]
    protected function openTasks(Builder $query): void
    {
        $query->whereNotNull('scheduled_for')
            ->whereNull('performed_at')
            ->whereNull('skipped_at');
    }

    /**
     * Open tasks scheduled on or before the given date (includes overdue ones).
     */
    #[Scope]
    protected function dueBy(Builder $query, CarbonInterface $date): void
    {
        $query->whereNotNull('scheduled_for')
            ->whereNull('performed_at')
            ->whereNull('skipped_at')
            ->whereDate('scheduled_for', '<=', $date->toDateString());
    }

    #[Scope]
    protected function publiclyVisible(Builder $query): void
    {
        $query->where('is_public', true);
    }
}
