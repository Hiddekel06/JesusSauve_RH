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
        // Gestion des membres : super admin, admin de site, responsable.
        Gate::define('members.manage', fn (User $user) => $user->canManageMembers());

        // Module Pointage
        Gate::define('attendance.team', fn (User $user) => AttendanceScope::canViewTeam($user));
        Gate::define('attendance.worker', fn (User $user, User $worker) => AttendanceScope::canViewTeam($user)
            && AttendanceScope::canSeeWorker($user, $worker));
        Gate::define('attendance.sites', fn (User $user) => in_array($user->role, ['super_admin', 'admin'], true));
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
     * Module Témoignages : accès réservé aux membres du département (et au super admin).
     * Gestion (valider, archiver, paramétrer) : responsable ou admin membre du département, ou super admin.
     */
    private function registerTestimonyGates(): void
    {
        $feature = config('testimonies.feature');

        Gate::define('testimonies.access', function (User $user, Department $department) use ($feature) {
            if (! $department->hasFeature($feature)) {
                return false;
            }

            return $user->role === 'super_admin'
                || $user->departments()->whereKey($department->id)->exists();
        });

        Gate::define('testimonies.manage', function (User $user, Department $department) {
            if (! Gate::forUser($user)->allows('testimonies.access', $department)) {
                return false;
            }

            return in_array($user->role, ['super_admin', 'admin', 'responsible'], true);
        });
    }

    /** Départements d'intercession accessibles (lien dans la barre latérale). */
    public static function intercessionDepartmentsFor(User $user)
    {
        $query = Department::with('site')->whereHas('type', fn ($q) => $q->where('slug', 'intercession'));

        if ($user->role !== 'super_admin') {
            $query->whereHas('users', fn ($q) => $q->whereKey($user->id));
        }

        return $query->orderBy('name')->get();
    }

    public static function testimonyDepartmentsFor(User $user)
    {
        $feature = config('testimonies.feature');

        $query = Department::with('type')
            ->whereHas('type', fn ($q) => $q->whereJsonContains('features', $feature));

        if ($user->role !== 'super_admin') {
            $query->whereHas('users', fn ($q) => $q->whereKey($user->id));
        }

        return $query->orderBy('name')->get();
    }
}
