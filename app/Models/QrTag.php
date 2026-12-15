<?php

namespace App\Models;

use App\Policies\QrTagPolicy;
use Database\Factories\QrTagFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

/**
 * Reusable physical QR tag; resolves by code (/q/{code}) to its current animal.
 * The current animal is derived from the open qr_tag_assignments row (released_at null);
 * assign by creating an assignment row, release by setting its released_at.
 *
 * @property int $id
 * @property string $code
 * @property ?string $label_note
 */
#[Fillable(['code', 'label_note'])]
#[UsePolicy(QrTagPolicy::class)]
class QrTag extends Model
{
    /** @use HasFactory<QrTagFactory> */
    use HasFactory;

    /**
     * The animal currently holding this tag (null when the tag is free).
     *
     * @return HasOneThrough<Animal, QrTagAssignment, $this>
     */
    public function animal(): HasOneThrough
    {
        return $this->hasOneThrough(Animal::class, QrTagAssignment::class, 'qr_tag_id', 'id', 'id', 'animal_id')
            ->whereNull('qr_tag_assignments.released_at');
    }

    /**
     * @return HasMany<QrTagAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(QrTagAssignment::class);
    }

    /**
     * @return HasOne<QrTagAssignment, $this>
     */
    public function openAssignment(): HasOne
    {
        return $this->hasOne(QrTagAssignment::class)->ofMany(
            ['assigned_at' => 'max', 'id' => 'max'],
            fn (Builder $query) => $query->whereNull('released_at'),
        );
    }

    /**
     * @return HasMany<QrScan, $this>
     */
    public function scans(): HasMany
    {
        return $this->hasMany(QrScan::class);
    }

    public function isAssigned(): bool
    {
        return $this->relationLoaded('openAssignment')
            ? $this->openAssignment !== null
            : $this->assignments()->whereNull('released_at')->exists();
    }

    #[Scope]
    protected function assigned(Builder $query): void
    {
        $query->whereHas('assignments', fn (Builder $assignments) => $assignments->whereNull('released_at'));
    }

    #[Scope]
    protected function unassigned(Builder $query): void
    {
        $query->whereDoesntHave('assignments', fn (Builder $assignments) => $assignments->whereNull('released_at'));
    }
}
