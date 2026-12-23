<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['first_name', 'last_name', 'email', 'password', 'phone', 'gender', 'birth_date', 'site_id', 'role', 'must_change_password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class)
            ->withTimestamps();
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /** Rôle paramétrable (users.role contient son slug). */
    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    /** Messages reçus (boîte de notifications). */
    public function inbox(): HasMany
    {
        return $this->hasMany(MessageRecipient::class);
    }

    public function roleModel(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role', 'slug');
    }

    public function roleLabel(): string
    {
        return $this->roleModel?->name ?? ucfirst(str_replace('_', ' ', (string) $this->role));
    }

    public function hasPermission(string $permission): bool
    {
        return $this->isSuperAdmin() || (bool) $this->roleModel?->allows($permission);
    }

    /** Périmètre d'action : church, site, departments ou self. */
    public function accessScope(): string
    {
        return $this->isSuperAdmin() ? 'church' : ($this->roleModel?->scope ?? 'self');
    }

    public function hasChurchScope(): bool
    {
        return $this->accessScope() === 'church';
    }

    /** Identifiants des départements de la personne. */
    public function departmentIds(): \Illuminate\Support\Collection
    {
        return $this->departments()->pluck('departments.id');
    }

    /** Membres du périmètre (le super admin n'apparaît que pour un super admin). */
    public function limitUsers(Builder $query): Builder
    {
        if (! $this->isSuperAdmin()) {
            $query->where('users.role', '!=', Role::SUPER_ADMIN);
        }

        return match ($this->accessScope()) {
            'church' => $query,
            'site' => $query->where('users.site_id', $this->site_id),
            // Membres de ses départements, et nouveaux venus de son site (sans département) pour pouvoir les intégrer.
            'departments' => $query->where(fn (Builder $q) => $q
                ->whereHas('departments', fn (Builder $d) => $d->whereIn('departments.id', $this->departmentIds()))
                ->orWhere(fn (Builder $n) => $n->where('users.site_id', $this->site_id)->doesntHave('departments'))),
            default => $query->whereKey($this->id),
        };
    }

    /** Départements du périmètre. */
    public function limitDepartments(Builder $query): Builder
    {
        return match ($this->accessScope()) {
            'church' => $query,
            'site' => $query->where('departments.site_id', $this->site_id),
            default => $query->whereIn('departments.id', $this->departmentIds()),
        };
    }

    /** Sites du périmètre. */
    public function limitSites(Builder $query): Builder
    {
        return match ($this->accessScope()) {
            'church' => $query,
            'site' => $query->whereKey($this->site_id),
            default => $query->whereIn('sites.id', Department::whereIn('id', $this->departmentIds())->select('site_id')),
        };
    }

    public function canReachUser(User $other): bool
    {
        return $this->limitUsers(User::query())->whereKey($other->id)->exists();
    }

    public function canReachDepartment(Department $department): bool
    {
        return $this->limitDepartments(Department::query())->whereKey($department->id)->exists();
    }

    public function canReachSite(Site $site): bool
    {
        return $this->limitSites(Site::query())->whereKey($site->id)->exists();
    }

    /**
     * Peut agir sur la fiche de $other : dans le périmètre, et rôle de $other strictement en dessous du sien
     * (jamais sur soi-même ni sur un collègue de même niveau). Le super admin peut tout.
     */
    public function canActOn(User $other): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }
        if ($other->is($this) || $other->isSuperAdmin() || ! $this->roleModel || ! $this->canReachUser($other)) {
            return false;
        }

        // Rôle supprimé ou inconnu : la fiche reste modifiable (son rôle est conservé tel quel).
        return ! $other->roleModel || $other->roleModel->isBelow($this->roleModel);
    }

    /**
     * Rôles que cette personne peut attribuer ['slug' => 'Nom'] : aucun sans la permission,
     * sinon ceux strictement en dessous des siens (ni le sien, ni super admin ; le super admin peut tout attribuer).
     */
    public function assignableRoles(): array
    {
        if (! $this->hasPermission('members.assign_role')) {
            return [];
        }

        return Role::orderBy('name')->get()
            ->filter(fn (Role $role) => $this->isSuperAdmin() || ($this->roleModel && $role->isBelow($this->roleModel)))
            ->sortBy(fn (Role $role) => $role->slug === Role::DEFAULT ? 0 : 1)
            ->pluck('name', 'slug')
            ->all();
    }

    public function initials(): string
    {
        return mb_strtoupper(mb_substr((string) $this->first_name, 0, 1).mb_substr((string) $this->last_name, 0, 1));
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === Role::SUPER_ADMIN;
    }

    /** Un ouvrier est un membre rattaché à au moins un département. */
    public function isWorker(): bool
    {
        return $this->departments()->exists();
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }
}
