<?php

namespace App\Services\Communication;

use App\Models\Department;
use App\Models\Role;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Destinataires d'un message : tout le monde, des sites, des départements, des rôles ou des personnes,
 * toujours limités à la portée de l'expéditeur (sauf messages automatiques).
 * Forme : ['type' => 'all|sites|departments|roles|users', 'ids' => [...]].
 */
class Audience
{
    public const TYPES = ['all', 'sites', 'departments', 'roles', 'users'];

    public static function query(array $audience, ?User $sender = null): Builder
    {
        $query = User::query();
        if ($sender) {
            $sender->limitUsers($query);
        }
        $ids = array_values(array_filter((array) ($audience['ids'] ?? []), fn ($v) => $v !== null && $v !== ''));

        return match ($audience['type'] ?? 'all') {
            'sites' => $query->whereIn('users.site_id', $ids),
            'departments' => $query->whereHas('departments', fn (Builder $d) => $d->whereIn('departments.id', $ids)),
            'roles' => $query->whereIn('users.role', $ids),
            'users' => $query->whereIn('users.id', $ids),
            default => $query,
        };
    }

    /** Libellé lisible, enregistré avec le message. */
    public static function label(array $audience): string
    {
        $ids = (array) ($audience['ids'] ?? []);
        $names = fn ($items) => $items->take(3)->implode(', ').($items->count() > 3 ? ' +'.($items->count() - 3) : '');

        return match ($audience['type'] ?? 'all') {
            'sites' => 'Site'.(count($ids) > 1 ? 's' : '').' : '.$names(Site::whereIn('id', $ids)->orderBy('name')->pluck('name')),
            'departments' => 'Département'.(count($ids) > 1 ? 's' : '').' : '.$names(Department::whereIn('id', $ids)->orderBy('name')->pluck('name')),
            'roles' => 'Rôle'.(count($ids) > 1 ? 's' : '').' : '.$names(Role::whereIn('slug', $ids)->orderBy('name')->pluck('name')),
            'users' => count($ids) === 1
                ? (User::find($ids[0])?->full_name ?? '1 personne')
                : count($ids).' personnes',
            default => $audience['label'] ?? 'Tout le monde',
        };
    }
}
