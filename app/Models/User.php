<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['first_name', 'last_name', 'email', 'password', 'phone', 'gender', 'birth_date', 'site_id', 'role'])]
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

    public const ROLE_LABELS = [
        'super_admin' => 'Super admin',
        'admin' => 'Admin de site',
        'responsible' => 'Responsable',
        'pastor' => 'Pasteur',
        'deacon' => 'Diacre',
        'member' => 'Membre',
    ];

    public function roleLabel(): string
    {
        return self::ROLE_LABELS[$this->role] ?? ucfirst((string) $this->role);
    }

    /** Peut accéder à la gestion des membres (liste, fiches, import/export). */
    public function canManageMembers(): bool
    {
        return in_array($this->role, ['super_admin', 'admin', 'responsible'], true);
    }

    /**
     * Rôles que cet utilisateur peut attribuer : le super admin tous, l'admin de site tous
     * sauf super admin, le responsable aucun (ses nouveaux membres sont « Membre »).
     */
    public function assignableRoles(): array
    {
        return match ($this->role) {
            'super_admin' => self::ROLE_LABELS,
            'admin' => array_diff_key(self::ROLE_LABELS, ['super_admin' => true]),
            default => [],
        };
    }

    public function initials(): string
    {
        return mb_strtoupper(mb_substr((string) $this->first_name, 0, 1).mb_substr((string) $this->last_name, 0, 1));
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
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
        ];
    }
}
