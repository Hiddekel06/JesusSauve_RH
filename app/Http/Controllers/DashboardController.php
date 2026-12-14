<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use App\Services\Attendance\AttendanceReport;
use App\Services\Attendance\AttendanceScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Tableau de bord : chiffres réels, limités au périmètre de l'utilisateur. */
class DashboardController extends Controller
{
    public function __invoke(Request $request, AttendanceReport $report)
    {
        $user = $request->user()->load('departments.site', 'site');
        $tz = config('attendance.default_timezone');
        $today = CarbonImmutable::now($tz)->startOfDay();

        // Données personnelles (tout le monde).
        $mine = $report->forWorker($user, $today->startOfMonth(), $today);
        $personal = [
            'open' => $user->attendances()->open()->with('site')->first(),
            'summary' => $mine['summary'],
        ];

        if (! AttendanceScope::canViewTeam($user)) {
            return view('dashboard', ['user' => $user, 'personal' => $personal, 'manager' => false]);
        }

        $members = $this->membersQuery($user);
        $workers = AttendanceScope::workers($user);

        $months = collect(range(5, 0))->map(fn ($i) => $today->startOfMonth()->subMonths($i));
        $registrations = (clone $members)
            ->where('created_at', '>=', $months->first()->utc())
            ->get(['created_at'])
            ->groupBy(fn ($u) => $u->created_at->timezone($tz)->format('Y-m'));

        $sites = match ($user->role) {
            'super_admin' => Site::withCount('users')->orderByDesc('users_count')->get(),
            default => Site::whereKey($user->site_id)->withCount('users')->get(),
        };

        return view('dashboard', [
            'user' => $user,
            'personal' => $personal,
            'manager' => true,
            'stats' => [
                'members' => (clone $members)->count(),
                'workers' => (clone $workers)->count(),
                'present' => Attendance::whereDate('date', $today->toDateString())
                    ->whereIn('user_id', (clone $workers)->select('users.id'))
                    ->distinct('user_id')->count('user_id'),
                'departments' => $this->departmentsQuery($user)->count(),
                'sites' => $user->role === 'super_admin' ? Site::count() : 1,
                'men' => (clone $members)->where('gender', 'M')->count(),
                'women' => (clone $members)->where('gender', 'F')->count(),
                'new_this_month' => (clone $members)->where('created_at', '>=', $today->startOfMonth()->utc())->count(),
            ],
            'chart' => [
                'labels' => $months->map(fn ($m) => ucfirst($m->locale('fr')->isoFormat('MMM')))->values(),
                'values' => $months->map(fn ($m) => $registrations->get($m->format('Y-m'), collect())->count())->values(),
            ],
            'latestMembers' => (clone $members)->with('site')->latest()->take(6)->get(),
            'sites' => $sites,
        ]);
    }

    private function membersQuery(User $user): Builder
    {
        return match ($user->role) {
            'super_admin' => User::query(),
            'admin' => User::where('site_id', $user->site_id),
            default => User::where('site_id', $user->site_id)
                ->whereHas('departments', fn ($q) => $q->whereIn('departments.id', $user->departments->pluck('id'))),
        };
    }

    private function departmentsQuery(User $user): Builder
    {
        return match ($user->role) {
            'super_admin' => Department::query(),
            'admin' => Department::where('site_id', $user->site_id),
            default => Department::whereIn('id', $user->departments->pluck('id')),
        };
    }
}
