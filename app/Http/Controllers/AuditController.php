<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\Audit\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Journal d'activité : qui se connecte, d'où, les refus et les actions sensibles. */
class AuditController extends Controller
{
    public function index(Request $request)
    {
        $logs = $this->filtered($request)
            ->with('user:id,first_name,last_name,email,role')
            ->latest('created_at')->latest('id')
            ->paginate(30)
            ->withQueryString();

        $since = now()->subDay();
        $count = fn (string $event) => AuditLog::where('event', $event)->where('created_at', '>=', $since)->count();

        $stats = [
            'logins' => $count('auth.login'),
            'people' => AuditLog::where('event', 'auth.login')->where('created_at', '>=', $since)->distinct()->count('user_id'),
            'failed' => $count('auth.failed'),
            'blocked' => $count('auth.lockout') + $count('access.denied'),
        ];

        // À surveiller : adresses IP avec beaucoup de refus en 24 h, et comptes visés par plusieurs refus.
        $suspiciousIps = AuditLog::where('event', 'auth.failed')->where('created_at', '>=', $since)->whereNotNull('ip')
            ->select('ip', DB::raw('count(*) as total'), DB::raw('count(distinct email) as emails'), DB::raw('max(created_at) as last_at'))
            ->groupBy('ip')
            ->having('total', '>=', config('audit.suspicious_failures'))
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $targetedAccounts = AuditLog::where('event', 'auth.failed')->where('created_at', '>=', $since)
            ->where('properties->reason', 'password')
            ->select('email', DB::raw('count(*) as total'), DB::raw('count(distinct ip) as ips'), DB::raw('max(created_at) as last_at'))
            ->groupBy('email')
            ->having('total', '>=', 3)
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        return view('audit.index', [
            'logs' => $logs,
            'stats' => $stats,
            'suspiciousIps' => $suspiciousIps,
            'targetedAccounts' => $targetedAccounts,
            'categories' => config('audit.categories'),
            'events' => config('audit.events'),
            'tz' => config('attendance.default_timezone'),
            'filtering' => $request->hasAny(['q', 'ip', 'event', 'user', 'from', 'to']) && array_filter($request->only(['q', 'ip', 'event', 'user', 'from', 'to'])),
        ]);
    }

    public function export(Request $request)
    {
        $query = $this->filtered($request)->with('user:id,first_name,last_name,email')->latest('created_at')->latest('id');
        $tz = config('attendance.default_timezone');

        Audit::record('audit.exported', null, 'Export CSV du journal', ['filters' => array_filter($request->only(['cat', 'q', 'ip', 'event', 'user', 'from', 'to']))]);

        return response()->streamDownload(function () use ($query, $tz) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', 'Événement', 'Personne', 'Adresse saisie', 'Détail', 'Adresse IP', 'Appareil'], ';');
            $query->chunk(500, function ($logs) use ($out, $tz) {
                foreach ($logs as $log) {
                    fputcsv($out, [
                        $log->created_at->timezone($tz)->format('d/m/Y H:i:s'),
                        $log->label(),
                        $log->user?->full_name,
                        $log->email,
                        $log->description,
                        $log->ip,
                        $log->device(),
                    ], ';');
                }
            });
            fclose($out);
        }, 'journal_activite_'.now($tz)->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filtered(Request $request): Builder
    {
        $tz = config('attendance.default_timezone');
        $query = AuditLog::query();

        if (($cat = $request->input('cat')) && isset(config('audit.categories')[$cat])) {
            $query->whereIn('event', AuditLog::eventsIn($cat));
        }
        if (($event = $request->input('event')) && isset(config('audit.events')[$event])) {
            $query->where('event', $event);
        }
        if ($ip = trim((string) $request->input('ip'))) {
            $query->where('ip', $ip);
        }
        if ($userId = (int) $request->input('user')) {
            $query->where('user_id', $userId);
        }
        if ($q = trim((string) $request->input('q'))) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
            $query->where(function (Builder $w) use ($like, $q) {
                $w->where('email', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhereHas('user', fn (Builder $u) => $u->where('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('email', 'like', $like));
                // « Awa Diop » : chaque mot doit se retrouver dans le prénom ou le nom.
                $words = preg_split('/\s+/', $q);
                if (count($words) > 1) {
                    $w->orWhereHas('user', function (Builder $u) use ($words) {
                        foreach ($words as $word) {
                            $l = '%'.str_replace(['%', '_'], ['\%', '\_'], $word).'%';
                            $u->where(fn (Builder $x) => $x->where('first_name', 'like', $l)->orWhere('last_name', 'like', $l));
                        }
                    });
                }
            });
        }
        if ($from = $this->date($request->input('from'), $tz)) {
            $query->where('created_at', '>=', $from->startOfDay()->timezone(config('app.timezone')));
        }
        if ($to = $this->date($request->input('to'), $tz)) {
            $query->where('created_at', '<=', $to->endOfDay()->timezone(config('app.timezone')));
        }

        return $query;
    }

    private function date($value, string $tz): ?Carbon
    {
        try {
            return $value ? Carbon::createFromFormat('Y-m-d', $value, $tz) : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
