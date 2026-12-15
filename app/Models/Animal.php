<?php

namespace App\Models;

use App\Enums\AnimalStatus;
use App\Enums\Gender;
use App\Enums\Species;
use App\Policies\AnimalPolicy;
use Database\Factories\AnimalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Supertype of every farm animal. Species-specific data lives in Cow / Goat (1:1).
 *
 * Derived attributes (never stored): current_weight_kg, age_in_months, age_label,
 * is_qurban_eligible, price_range_label, display_name, public_url.
 *
 * @property int $id
 * @property Species $species
 * @property string $tag_number
 * @property string $slug
 * @property ?string $name
 * @property ?int $breed_id
 * @property Gender $gender
 * @property ?Carbon $birth_date
 * @property bool $birth_date_is_estimate
 * @property Carbon $arrived_at
 * @property ?string $coat_color
 * @property ?int $price_min
 * @property ?int $price_max
 * @property ?string $description
 * @property AnimalStatus $status
 * @property bool $is_published
 * @property ?bool $qurban_override
 * @property-read ?float $current_weight_kg
 * @property-read ?int $age_in_months
 * @property-read ?string $age_label
 * @property-read bool $is_qurban_eligible
 * @property-read string $price_range_label
 * @property-read string $display_name
 * @property-read string $public_url
 */
#[Fillable([
    'species', 'tag_number', 'name', 'breed_id', 'gender', 'birth_date', 'birth_date_is_estimate',
    'arrived_at', 'coat_color', 'price_min', 'price_max', 'description', 'status', 'is_published',
    'qurban_override',
])]
#[UsePolicy(AnimalPolicy::class)]
class Animal extends Model
{
    /** @use HasFactory<AnimalFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'species' => Species::class,
            'gender' => Gender::class,
            'status' => AnimalStatus::class,
            'birth_date' => 'date',
            'arrived_at' => 'date',
            'birth_date_is_estimate' => 'boolean',
            'price_min' => 'integer',
            'price_max' => 'integer',
            'is_published' => 'boolean',
            'qurban_override' => 'boolean',
        ];
    }

    /**
     * Generate the permanent slug on create and keep it immutable afterwards
     * (printed QR codes and shared links depend on it).
     */
    protected static function booted(): void
    {
        static::creating(function (Animal $animal): void {
            if (blank($animal->slug)) {
                $animal->slug = static::uniqueSlugFor($animal);
            }
        });

        static::updating(function (Animal $animal): void {
            if ($animal->isDirty('slug')) {
                $animal->slug = $animal->getOriginal('slug');
            }
        });
    }

    public static function uniqueSlugFor(Animal $animal): string
    {
        $base = Str::slug(($animal->name ?: $animal->species->label()).'-'.$animal->tag_number);
        $slug = $base;
        $suffix = 2;

        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /**
     * @return BelongsTo<Breed, $this>
     */
    public function breed(): BelongsTo
    {
        return $this->belongsTo(Breed::class);
    }

    /**
     * @return HasOne<Cow, $this>
     */
    public function cow(): HasOne
    {
        return $this->hasOne(Cow::class);
    }

    /**
     * @return HasOne<Goat, $this>
     */
    public function goat(): HasOne
    {
        return $this->hasOne(Goat::class);
    }

    /**
     * The species subtype row (Cow or Goat) for this animal.
     */
    public function details(): Cow|Goat|null
    {
        $relation = match ($this->species) {
            Species::Cow => 'cow',
            Species::Goat => 'goat',
        };

        return $this->loadMissing($relation)->getRelation($relation);
    }

    /**
     * @return HasMany<AnimalPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(AnimalPhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasOne<AnimalPhoto, $this>
     */
    public function coverPhoto(): HasOne
    {
        return $this->hasOne(AnimalPhoto::class)->ofMany(
            ['is_cover' => 'max', 'id' => 'min'],
        );
    }

    /**
     * @return HasMany<WeightRecord, $this>
     */
    public function weightRecords(): HasMany
    {
        return $this->hasMany(WeightRecord::class);
    }

    /**
     * @return HasOne<WeightRecord, $this>
     */
    public function latestWeightRecord(): HasOne
    {
        return $this->hasOne(WeightRecord::class)->latestOfMany('weighed_at');
    }

    /**
     * @return HasMany<HealthRecord, $this>
     */
    public function healthRecords(): HasMany
    {
        return $this->hasMany(HealthRecord::class);
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * @return HasOne<Booking, $this>
     */
    public function activeBooking(): HasOne
    {
        return $this->hasOne(Booking::class)->ofMany(
            ['booked_at' => 'max', 'id' => 'max'],
            fn (Builder $query) => $query->whereNull('cancelled_at')->whereDoesntHave('sale'),
        );
    }

    /**
     * @return HasMany<BookingRequest, $this>
     */
    public function bookingRequests(): HasMany
    {
        return $this->hasMany(BookingRequest::class);
    }

    /**
     * @return HasOne<Sale, $this>
     */
    public function sale(): HasOne
    {
        return $this->hasOne(Sale::class);
    }

    /**
     * @return HasMany<SaleCorrection, $this>
     */
    public function saleCorrections(): HasMany
    {
        return $this->hasMany(SaleCorrection::class);
    }

    /**
     * @return HasMany<AnimalArchive, $this>
     */
    public function archives(): HasMany
    {
        return $this->hasMany(AnimalArchive::class);
    }

    /**
     * The open archive entry (not yet restored), if the animal is archived.
     *
     * @return HasOne<AnimalArchive, $this>
     */
    public function currentArchive(): HasOne
    {
        return $this->hasOne(AnimalArchive::class)->ofMany(
            ['archived_at' => 'max', 'id' => 'max'],
            fn (Builder $query) => $query->whereNull('restored_at'),
        );
    }

    /**
     * The tag currently hanging on this animal (via the open qr_tag_assignments row).
     *
     * @return HasOneThrough<QrTag, QrTagAssignment, $this>
     */
    public function qrTag(): HasOneThrough
    {
        return $this->hasOneThrough(QrTag::class, QrTagAssignment::class, 'animal_id', 'id', 'id', 'qr_tag_id')
            ->whereNull('qr_tag_assignments.released_at');
    }

    /**
     * @return HasMany<QrTagAssignment, $this>
     */
    public function qrTagAssignments(): HasMany
    {
        return $this->hasMany(QrTagAssignment::class);
    }

    /**
     * @return HasMany<QrScan, $this>
     */
    public function qrScans(): HasMany
    {
        return $this->hasMany(QrScan::class);
    }

    /**
     * Published, not archived (soft-deleted rows are excluded by SoftDeletes).
     * Sold animals stay visible as an archive page.
     */
    #[Scope]
    protected function publiclyVisible(Builder $query): void
    {
        $query->where('is_published', true)
            ->where('status', '!=', AnimalStatus::Archived->value);
    }

    /**
     * Animals listed in the default public catalog (available + booked).
     */
    #[Scope]
    protected function listedInCatalog(Builder $query): void
    {
        $query->where('is_published', true)
            ->whereIn('status', array_map(
                fn (AnimalStatus $status): string => $status->value,
                AnimalStatus::catalogStatuses(),
            ));
    }

    #[Scope]
    protected function ofSpecies(Builder $query, Species|string $species): void
    {
        $query->where('species', $species instanceof Species ? $species->value : $species);
    }

    #[Scope]
    protected function withStatus(Builder $query, AnimalStatus|string ...$statuses): void
    {
        $query->whereIn('status', array_map(
            fn (AnimalStatus|string $status): string => $status instanceof AnimalStatus ? $status->value : $status,
            $statuses,
        ));
    }

    /**
     * Available first, then booked, then everything else; newest arrivals first within a status.
     */
    #[Scope]
    protected function catalogOrder(Builder $query): void
    {
        $query->orderByRaw(
            'case when status = ? then 0 when status = ? then 1 else 2 end',
            [AnimalStatus::Available->value, AnimalStatus::Booked->value],
        )->orderByDesc('arrived_at')->orderByDesc('id');
    }

    /**
     * @return Attribute<?float, never>
     */
    protected function currentWeightKg(): Attribute
    {
        return Attribute::get(function (): ?float {
            if (! $this->exists && ! $this->relationLoaded('latestWeightRecord')) {
                return null;
            }

            $record = $this->loadMissing('latestWeightRecord')->getRelation('latestWeightRecord');

            return $record === null ? null : (float) $record->weight_kg;
        });
    }

    /**
     * @return Attribute<?int, never>
     */
    protected function ageInMonths(): Attribute
    {
        return Attribute::get(function (): ?int {
            if ($this->birth_date === null) {
                return null;
            }

            return max(0, (int) floor($this->birth_date->diffInMonths(now())));
        });
    }

    /**
     * @return Attribute<?string, never>
     */
    protected function ageLabel(): Attribute
    {
        return Attribute::get(function (): ?string {
            $months = $this->age_in_months;

            if ($months === null) {
                return null;
            }

            if ($months === 0) {
                return 'Kurang dari 1 bulan';
            }

            $parts = [];
            $years = intdiv($months, 12);
            $remainder = $months % 12;

            if ($years > 0) {
                $parts[] = $years.' tahun';
            }

            if ($remainder > 0) {
                $parts[] = $remainder.' bulan';
            }

            return implode(' ', $parts);
        });
    }

    /**
     * Manual override (true/false) wins; otherwise eligible from the species minimum age.
     *
     * @return Attribute<bool, never>
     */
    protected function isQurbanEligible(): Attribute
    {
        return Attribute::get(function (): bool {
            if ($this->qurban_override !== null) {
                return $this->qurban_override;
            }

            $months = $this->age_in_months;

            return $months !== null && $months >= $this->species->qurbanMinAgeMonths();
        });
    }

    /**
     * @return Attribute<string, never>
     */
    protected function priceRangeLabel(): Attribute
    {
        return Attribute::get(function (): string {
            $min = $this->price_min;
            $max = $this->price_max;

            if ($min === null && $max === null) {
                return 'Hubungi kami';
            }

            $format = fn (int $amount): string => number_format($amount, 0, ',', '.');

            if ($min === null || $max === null || $min === $max) {
                return 'Rp '.$format($min ?? $max);
            }

            return 'Rp '.$format($min).' – '.$format($max);
        });
    }

    /**
     * @return Attribute<string, never>
     */
    protected function displayName(): Attribute
    {
        return Attribute::get(fn (): string => $this->name ?: $this->species->label().' '.$this->tag_number);
    }

    /**
     * @return Attribute<string, never>
     */
    protected function publicUrl(): Attribute
    {
        return Attribute::get(fn (): string => url($this->species->urlPrefix().'/'.$this->slug));
    }
}
