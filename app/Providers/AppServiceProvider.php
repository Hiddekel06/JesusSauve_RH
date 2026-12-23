<?php

namespace App\Providers;

use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use App\Services\Attendance\AttendanceScope;
use App\Services\Testimonies\Transcription\Transcriber;
use App\Services\Testimonies\Transcription\WhisperLocalTranscriber;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(Transcriber::class, WhisperLocalTranscriber::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Les paramètres d'envoi sont gardés en mémoire le temps d'une requête : un worker de file d'attente
        // (qui tourne longtemps) doit relire les valeurs modifiées entre-temps dans l'application.
        \Illuminate\Support\Facades\Queue::before(fn () => \App\Models\AppSetting::flushCache());

        // Rôles et permissions : réservé au super admin.
        Gate::define('roles.manage', fn (User $user) => $user->isSuperAdmin());

        // Journal d'activité : il couvre toute l'église, donc réservé aux rôles « toute l'église ».
        Gate::define('audit.view', fn (User $user) => $user->hasPermission('audit.view') && $user->hasChurchScope());
        \Illuminate\Support\Facades\Event::subscribe(\App\Services\Audit\AuthAuditSubscriber::class);

        // Module Pointage (permission du rôle + périmètre)
        Gate::define('attendance.team', fn (User $user) => AttendanceScope::canViewTeam($user));
        Gate::define('attendance.worker', fn (User $user, User $worker) => AttendanceScope::canViewTeam($user)
            && AttendanceScope::canSeeWorker($user, $worker));
        // On ne corrige jamais ses propres pointages (sauf le super admin).
        Gate::define('attendance.correct', fn (User $user, User $worker) => $user->hasPermission('attendance.correct')
            && ($user->isSuperAdmin() || ! $user->is($worker))
            && AttendanceScope::canSeeWorker($user, $worker));
        Gate::define('attendance.export', fn (User $user) => $user->hasPermission('attendance.export'));
        Gate::define('attendance.sites', fn (User $user) => $user->hasPermission('attendance.configure'));
        Gate::define('attendance.site', fn (User $user, Site $site) => AttendanceScope::canManageSite($user, $site));

        $this->registerTestimonyGates();

        // Lien "Témoignages" dans la sidebar pour ceux qui ont accès au module.
        View::composer('layouts.app', function ($view) {
            $user = Auth::user();
            $view->with('testimonyDepartments', $user ? self::testimonyDepartmentsFor($user) : collect());
            $view->with('intercessionDepartments', $user ? self::intercessionDepartmentsFor($user) : collect());
        });
    }

    /**
     * Module Témoignages : accès aux membres du département, ou aux rôles ayant
     * « testimonies.view_all » pour les départements de leur périmètre.
     * Gestion (valider, archiver, paramétrer) : permission « testimonies.manage » en plus de l'accès.
     */
    private function registerTestimonyGates(): void
    {
        $feature = config('testimonies.feature');

        Gate::define('testimonies.access', function (User $user, Department $department) use ($feature) {
            if (! $department->hasFeature($feature)) {
                return false;
            }

            return $user->departmentIds()->contains($department->id)
                || ($user->hasPermission('testimonies.view_all') && $user->canReachDepartment($department));
        });

        Gate::define('testimonies.manage', fn (User $user, Department $department) => $user->hasPermission('testimonies.manage')
            && Gate::forUser($user)->allows('testimonies.access', $department));
    }

    /** Départements accessibles d'un module : ceux dont on est membre, plus le périmètre si « view_all ». */
    private static function moduleDepartments(User $user, $query, string $permission)
    {
        $query->where(function ($q) use ($user, $permission) {
            $q->whereIn('departments.id', $user->departmentIds());
            if ($user->hasPermission($permission)) {
                $q->orWhereIn('departments.id', $user->limitDepartments(Department::query())->select('departments.id'));
            }
        });

        return $query->orderBy('name')->get();
    }

    public static function canAccessIntercession(User $user, Department $department): bool
    {
        return $user->departmentIds()->contains($department->id)
            || ($user->hasPermission('intercession.view_all') && $user->canReachDepartment($department));
    }

    /** Départements d'intercession accessibles (lien dans la barre latérale). */
    public static function intercessionDepartmentsFor(User $user)
    {
        return self::moduleDepartments($user,
            Department::with('site')->whereHas('type', fn ($q) => $q->where('slug', 'intercession')),
            'intercession.view_all');
    }

    public static function testimonyDepartmentsFor(User $user)
    {
        return self::moduleDepartments($user,
            Department::with('type')->whereHas('type', fn ($q) => $q->whereJsonContains('features', config('testimonies.feature'))),
            'testimonies.view_all');
    }
}
