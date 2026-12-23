<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Role extends Model
{
    public const SUPER_ADMIN = 'super_admin';
    public const DEFAULT = 'member';

    protected $fillable = ['slug', 'name', 'description', 'scope', 'permissions', 'is_system'];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'is_system' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role', 'slug');
    }

    public function isSuperAdmin(): bool
    {
        return $this->slug === self::SUPER_ADMIN;
    }

    /** Toutes les permissions du catalogue : ['members.view' => 'Voir…', …]. */
    public static function catalog(): array
    {
        return collect(config('permissions.groups'))
            ->flatMap(fn ($group) => $group['permissions'])
            ->all();
    }

    public static function scopes(): array
    {
        return config('permissions.scopes');
    }

    public function scopeRank(): int
    {
        return self::scopes()[$this->scope]['rank'] ?? 0;
    }

    public function scopeLabel(): string
    {
        return $this->isSuperAdmin() ? "Toute l'église" : (self::scopes()[$this->scope]['label'] ?? $this->scope);
    }

    /** Permissions effectives (le super admin a tout le catalogue). */
    public function grantedPermissions(): Collection
    {
        if ($this->isSuperAdmin()) {
            return collect(array_keys(self::catalog()));
        }

        return collect($this->permissions ?? [])->intersect(array_keys(self::catalog()))->values();
    }

    public function allows(string $permission): bool
    {
        return $this->isSuperAdmin() || in_array($permission, $this->permissions ?? [], true);
    }

    /** Rôle « au-dessus » d'aucun autre : ses droits sont inclus dans ceux de $other, périmètre compris. */
    /** Strictement en dessous : compris dans $other sans lui être équivalent (un « collègue » n'est pas en dessous). */
    public function isBelow(Role $other): bool
    {
        return $this->isWithin($other) && ! $other->isWithin($this);
    }

    public function isWithin(Role $other): bool
    {
        if ($other->isSuperAdmin()) {
            return true;
        }
        if ($this->isSuperAdmin()) {
            return false;
        }

        return $this->scopeRank() <= $other->scopeRank()
            && $this->grantedPermissions()->diff($other->grantedPermissions())->isEmpty();
    }
}
