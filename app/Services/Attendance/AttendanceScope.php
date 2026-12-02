<?php

namespace App\Services\Attendance;

use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Qui voit qui dans le module Pointage :
 * - super admin : tous les ouvriers ;
 * - admin de site : les ouvriers des départements de son site ;
 * - responsable : les ouvriers de ses départements ;
 * - les autres : uniquement eux-mêmes (« Mon pointage »).
 */
class AttendanceScope
{
    public const TEAM_ROLES = ['super_admin', 'admin', 'responsible'];

    public static function canViewTeam(User $viewer): bool
    {
        return in_array($viewer->role, self::TEAM_ROLES, true);
    }

    public static function canManageSite(User $viewer, Site $site): bool
    {
        return $viewer->role === 'super_admin'
            || ($viewer->role === 'admin' && (int) $viewer->site_id === (int) $site->id);
    }

    /** Ouvriers visibles (membres d'au moins un département), filtrables par site et département. */
    public static function workers(User $viewer, ?int $siteId = null, ?int $departmentId = null): Builder
    {
        $query = User::query();

        $query->whereHas('departments', function (Builder $q) use ($viewer) {
            match ($viewer->role) {
                'super_admin' => null,
                'admin' => $q->where('departments.site_id', $viewer->site_id),
                'responsible' => $q->whereIn('departments.id', $viewer->departments()->pluck('departments.id')),
                default => $q->whereRaw('1 = 0'),
            };
        });

        if ($siteId) {
            $query->whereHas('departments', fn (Builder $q) => $q->where('departments.site_id', $siteId));
        }
        if ($departmentId) {
            $query->whereHas('departments', fn (Builder $q) => $q->where('departments.id', $departmentId));
        }

        return $query;
    }

    public static function canSeeWorker(User $viewer, User $worker): bool
    {
        return $viewer->is($worker) || self::workers($viewer)->whereKey($worker->id)->exists();
    }

    public static function sites(User $viewer)
    {
        return match ($viewer->role) {
            'super_admin' => Site::orderByDesc('is_headquarters')->orderBy('name')->get(),
            'admin' => Site::whereKey($viewer->site_id)->get(),
            default => Site::whereIn('id', $viewer->departments()->pluck('departments.site_id'))->orderBy('name')->get(),
        };
    }

    public static function departments(User $viewer, ?int $siteId = null)
    {
        $query = Department::query()->with('site')->orderBy('name');

        match ($viewer->role) {
            'super_admin' => null,
            'admin' => $query->where('site_id', $viewer->site_id),
            default => $query->whereIn('id', $viewer->departments()->pluck('departments.id')),
        };

        if ($siteId) {
            $query->where('site_id', $siteId);
        }

        return $query->get();
    }
}
