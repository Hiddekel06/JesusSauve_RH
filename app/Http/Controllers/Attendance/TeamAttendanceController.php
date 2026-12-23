<?php

namespace App\Http\Controllers\Attendance;

use App\Exports\AttendanceExport;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceAttempt;
use App\Models\Site;
use App\Models\User;
use App\Services\Attendance\AttendanceReport;
use App\Services\Attendance\AttendanceScope;
use App\Services\Attendance\AttendanceService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

/** Vue des responsables : présences du jour, historique, refus, corrections. */
class TeamAttendanceController extends Controller
{
    use ResolvesPeriod;

    public function __construct(private AttendanceReport $report, private AttendanceService $service) {}

    private function filters(Request $request): array
    {
        $viewer = $request->user();
        $siteId = $request->integer('site_id') ?: null;
        $departmentId = $request->integer('department_id') ?: null;

        return [
            'siteId' => $siteId,
            'departmentId' => $departmentId,
            'sites' => AttendanceScope::sites($viewer),
            'departments' => AttendanceScope::departments($viewer, $siteId),
            'workersQuery' => AttendanceScope::workers($viewer, $siteId, $departmentId),
        ];
    }

    public function today(Request $request)
    {
        Gate::authorize('attendance.team');
        $this->service->closeForgotten();

        $tz = config('attendance.default_timezone');
        try {
            $date = CarbonImmutable::parse($request->input('date', now($tz)->toDateString()), $tz)->startOfDay();
        } catch (\Throwable) {
            $date = CarbonImmutable::now($tz)->startOfDay();
        }

        $filters = $this->filters($request);
        $all = $this->report->day($filters['workersQuery'], $date);
        $rows = match ($state = $request->input('state')) {
            null, '' => $all,
            'late' => $all->filter(fn ($r) => $r['summary']['late'] > 0)->values(),
            default => $all->where('state', $state)->values(),
        };

        $counts = [
            'present' => $all->where('state', 'present')->count(),
            'left' => $all->where('state', 'left')->count(),
            'late' => $all->filter(fn ($r) => $r['summary']['late'] > 0)->count(),
            'absent' => $all->where('state', 'absent')->count(),
            'expected' => $all->where('state', 'expected')->count(),
            'total' => $all->count(),
        ];

        return view('attendance.team.today', compact('date', 'rows', 'counts') + $filters);
    }

    public function history(Request $request)
    {
        Gate::authorize('attendance.team');
        $this->service->closeForgotten();
        [$from, $to] = $this->period($request);
        $filters = $this->filters($request);

        $rows = $this->report->team($filters['workersQuery'], $from, $to);
        $totals = [
            'minutes' => $rows->sum('summary.minutes'),
            'late' => $rows->sum('summary.late'),
            'absences' => $rows->sum('summary.absences'),
            'forgotten' => $rows->sum('summary.forgotten'),
        ];

        return view('attendance.team.history', compact('from', 'to', 'rows', 'totals') + $filters);
    }

    public function worker(Request $request, User $worker)
    {
        Gate::authorize('attendance.worker', $worker);
        [$from, $to] = $this->period($request);
        $worker->load('departments.site');

        return view('attendance.team.worker', [
            'from' => $from,
            'to' => $to,
            'sites' => $this->workerSites($worker),
        ] + $this->report->forWorker($worker, $from, $to));
    }

    public function attempts(Request $request)
    {
        Gate::authorize('attendance.team');
        $viewer = $request->user();
        $filters = $this->filters($request);

        $attempts = AttendanceAttempt::with(['user', 'site'])
            ->where(function ($q) use ($viewer, $filters) {
                $q->whereIn('user_id', $filters['workersQuery']->select('users.id'));
                $q->orWhereIn('site_id', AttendanceScope::attemptSites($viewer)->pluck('id'));
            })
            ->when($filters['siteId'], fn ($q, $siteId) => $q->where('site_id', $siteId))
            ->when($request->filled('reason'),fn ($q) => $q->where('reason', $request->input('reason')))
            ->latest('created_at')
            ->paginate(30)
            ->withQueryString();

        return view('attendance.team.attempts', compact('attempts') + $filters);
    }

    public function export(Request $request)
    {
        Gate::authorize('attendance.team');
        Gate::authorize('attendance.export');
        $this->service->closeForgotten();
        [$from, $to] = $this->period($request);
        $filters = $this->filters($request);

        $rows = $this->report->team($filters['workersQuery'], $from, $to);
        $name = 'pointage_'.$from->format('Y-m-d').'_'.$to->format('Y-m-d').'.xlsx';

        return Excel::download(new AttendanceExport($rows, $from, $to), $name);
    }

    /** Correction d'un pointage (heure d'entrée ou de sortie) par un responsable. */
    public function update(Request $request, Attendance $attendance)
    {
        Gate::authorize('attendance.correct', $attendance->user);

        $data = $request->validate([
            'check_in' => ['required', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i'],
            'check_out_date' => ['nullable', 'date'],
            'note' => ['required', 'string', 'max:255'],
        ]);

        $site = $attendance->site;
        $date = $attendance->date->toDateString();
        $in = CarbonImmutable::parse("$date {$data['check_in']}", $site->tz());
        $out = $data['check_out']
            ? CarbonImmutable::parse(($data['check_out_date'] ?? $date)." {$data['check_out']}", $site->tz())
            : null;

        if ($out && $out->lessThanOrEqualTo($in)) {
            throw ValidationException::withMessages(['check_out' => "L'heure de sortie doit être après l'entrée."]);
        }

        [$schedule, $late] = $this->service->matchSchedule($attendance->user, $site, $in);

        $attendance->update([
            'check_in_at' => $in->utc(),
            'check_out_at' => $out?->utc(),
            'check_out_status' => $out ? Attendance::OUT_CORRECTED : $this->statusWithoutCheckout($attendance, $site),
            'attendance_schedule_id' => $schedule?->id,
            'late_minutes' => $schedule ? $late : null,
            'corrected_by' => $request->user()->id,
            'corrected_at' => now(),
            'correction_note' => $data['note'],
        ]);

        return back()->with('status', 'Pointage corrigé.');
    }

    /** Pointage ajouté à la main (téléphone déchargé, oubli…). */
    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'site_id' => ['required', 'exists:sites,id'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'check_in' => ['required', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i', 'after:check_in'],
            'note' => ['required', 'string', 'max:255'],
        ]);

        $worker = User::findOrFail($data['user_id']);
        Gate::authorize('attendance.correct', $worker);

        $site = Site::findOrFail($data['site_id']);
        if (! $this->workerSites($worker)->contains('id', $site->id) || ! $request->user()->canReachSite($site)) {
            throw ValidationException::withMessages(['site_id' => "Cet ouvrier n'est pas rattaché à ce site, ou ce site n'est pas dans votre périmètre."]);
        }

        $in = CarbonImmutable::parse("{$data['date']} {$data['check_in']}", $site->tz());
        $out = $data['check_out'] ? CarbonImmutable::parse("{$data['date']} {$data['check_out']}", $site->tz()) : null;

        $attendance = $this->service->createCheckIn($worker, $site, $in->utc(), [], [
            'check_out_at' => $out?->utc(),
            'corrected_by' => $request->user()->id,
            'corrected_at' => now(),
            'correction_note' => $data['note'],
        ]);
        $attendance->update([
            'check_out_status' => $out ? Attendance::OUT_CORRECTED : $this->statusWithoutCheckout($attendance, $site),
        ]);

        return back()->with('status', 'Pointage ajouté.');
    }

    /** Sans heure de sortie : encore présent si c'est aujourd'hui, sinon sortie oubliée. */
    private function statusWithoutCheckout(Attendance $attendance, Site $site): ?string
    {
        return $attendance->date->toDateString() < now($site->tz())->toDateString()
            ? Attendance::OUT_FORGOTTEN
            : null;
    }

    private function workerSites(User $worker)
    {
        return Site::whereIn('id', $worker->departments->pluck('site_id')->push($worker->site_id)->filter())->orderBy('name')->get();
    }
}
