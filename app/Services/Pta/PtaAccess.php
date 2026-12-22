<?php

namespace App\Services\Pta;

use App\Models\Department;
use App\Models\PtaActivity;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Droits du module PTA.
 * - Consultation (tout le monde) : activités de l'église, de son site et de ses départements,
 *   plus tout ce que couvre le périmètre de son rôle.
 * - Modification : permission « pta.manage », sur le niveau couvert par son périmètre
 *   (église : périmètre « toute l'église » ; site : église ou son site ; département : ses départements).
 */
class PtaAccess
{
    public static function visible(User $user): Builder
    {
        $query = PtaActivity::query();
        if ($user->hasChurchScope()) {
            return $query;
        }

        $siteIds = $user->limitSites(Site::query())->pluck('sites.id')->push($user->site_id)->filter()->unique();
        $departmentIds = $user->limitDepartments(Department::query())->pluck('departments.id')->merge($user->departmentIds())->unique();

        return $query->where(fn (Builder $q) => $q
            ->where('level', 'church')
            ->orWhere(fn (Builder $s) => $s->where('level', 'site')->whereIn('site_id', $siteIds))
            ->orWhere(fn (Builder $d) => $d->where('level', 'department')->whereIn('department_id', $departmentIds)));
    }

    public static function canManage(User $user, string $level, ?int $siteId = null, ?int $departmentId = null): bool
    {
        if (! $user->hasPermission('pta.manage')) {
            return false;
        }

        return match ($level) {
            'church' => $user->hasChurchScope(),
            'site' => $siteId && in_array($user->accessScope(), ['church', 'site'], true)
                && $user->canReachSite(Site::findOrFail($siteId)),
            'department' => $departmentId && $user->canReachDepartment(Department::findOrFail($departmentId)),
            default => false,
        };
    }

    public static function canManageActivity(User $user, PtaActivity $activity): bool
    {
        return self::canManage($user, $activity->level, $activity->site_id, $activity->department_id);
    }

    /** Choix proposés dans le formulaire : niveaux, sites et départements que la personne peut gérer. */
    public static function manageableTargets(User $user): array
    {
        if (! $user->hasPermission('pta.manage')) {
            return ['levels' => [], 'sites' => collect(), 'departments' => collect()];
        }

        $sites = in_array($user->accessScope(), ['church', 'site'], true)
            ? $user->limitSites(Site::query())->orderBy('name')->get(['sites.id', 'sites.name'])
            : collect();
        $departments = $user->limitDepartments(Department::query())->with('site:id,name')->orderBy('name')->get();

        $levels = array_filter([
            'church' => $user->hasChurchScope(),
            'site' => $sites->isNotEmpty(),
            'department' => $departments->isNotEmpty(),
        ]);

        return ['levels' => array_keys($levels), 'sites' => $sites, 'departments' => $departments];
    }
}
