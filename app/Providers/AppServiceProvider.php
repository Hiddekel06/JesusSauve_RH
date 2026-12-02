<?php

namespace App\Providers;

use App\Models\Site;
use App\Models\User;
use App\Services\Attendance\AttendanceScope;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Module Pointage
        Gate::define('attendance.team', fn (User $user) => AttendanceScope::canViewTeam($user));
        Gate::define('attendance.worker', fn (User $user, User $worker) => AttendanceScope::canViewTeam($user)
            && AttendanceScope::canSeeWorker($user, $worker));
        Gate::define('attendance.sites', fn (User $user) => in_array($user->role, ['super_admin', 'admin'], true));
        Gate::define('attendance.site', fn (User $user, Site $site) => AttendanceScope::canManageSite($user, $site));
    }
}
