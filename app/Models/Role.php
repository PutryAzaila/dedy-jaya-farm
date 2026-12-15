<?php

namespace App\Models;

use App\Policies\RolePolicy;
use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property ?string $description
 * @property bool $is_system
 * @property bool $is_owner
 */
#[Fillable(['slug', 'name', 'description', 'is_system', 'is_owner'])]
#[UsePolicy(RolePolicy::class)]
class Role extends Model
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    public const string OWNER_SLUG = 'pemilik';

    public const string WORKER_SLUG = 'pekerja';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_owner' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<Permission, $this>
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /**
     * System roles (Pemilik, Pekerja) can be edited but never deleted.
     */
    public function isDeletable(): bool
    {
        return ! $this->is_system;
    }
}
