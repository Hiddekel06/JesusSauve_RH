<?php

namespace App\Services\Attendance;

use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Qui voit qui dans le module Pointage : il faut la permission « attendance.team »,
 * puis le périmètre du rôle décide des ouvriers visibles :
 * - toute l'église : tous les ouvriers ;
 * - son site : les ouvriers des départements de son site ;
 * - ses départements : les ouvriers de ses départements ;
 * - lui-même : personne d'autre (« Mon pointage » reste accessible à tous).
 */
class AttendanceScope
{
    public static function canViewTeam(User $viewer): bool
    {
        return $viewer->hasPermission('attendance.team');
    }

    /** Configurer le pointage d'un site : permission + site dans le périmètre (église ou son site). */
    public static function canManageSite(User $viewer, Site $site): bool
    {
        return $viewer->hasPermission('attendance.configure')
            && in_array($viewer->accessScope(), ['church', 'site'], true)
            && $viewer->canReachSite($site);
    }

    /** Ouvriers visibles (membres d'au moins un département), filtrables par site et département. */
    public static function workers(User $viewer, ?int $siteId = null, ?int $departmentId = null): Builder
    {
        $query = User::query();

        $query->whereHas('departments', function (Builder $q) use ($viewer) {
            match ($viewer->accessScope()) {
                'church' => null,
                'site' => $q->where('departments.site_id', $viewer->site_id),
                'departments' => $q->whereIn('departments.id', $viewer->departmentIds()),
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
        return $viewer->limitSites(Site::query())->orderByDesc('is_headquarters')->orderBy('name')->get();
    }

    public static function departments(User $viewer, ?int $siteId = null)
    {
        $query = $viewer->limitDepartments(Department::query())->with('site')->orderBy('name');

        if ($siteId) {
            $query->where('site_id', $siteId);
        }

        return $query->get();
    }

    /** Sites dont on voit aussi les refus de pointage d'inconnus (configurateurs du site). */
    public static function attemptSites(User $viewer)
    {
        return self::canViewTeam($viewer) && in_array($viewer->accessScope(), ['church', 'site'], true)
            ? self::sites($viewer)
            : collect();
    }
}
