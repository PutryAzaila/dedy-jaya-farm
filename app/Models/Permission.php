<?php

namespace App\Models;

use App\Enums\PermissionKey;
use Database\Factories\PermissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Seeded from App\Enums\PermissionKey (never created through the UI).
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string $group
 */
#[Fillable(['slug', 'name', 'group'])]
class Permission extends Model
{
    /** @use HasFactory<PermissionFactory> */
    use HasFactory;

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function key(): ?PermissionKey
    {
        return PermissionKey::tryFrom($this->slug);
    }
}
