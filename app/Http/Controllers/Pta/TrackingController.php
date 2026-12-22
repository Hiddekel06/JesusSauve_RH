<?php

namespace App\Http\Controllers\Pta;

use App\Http\Controllers\Controller;
use App\Models\PtaCategory;
use App\Services\Pta\PtaAccess;
use App\Services\Pta\PtaCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Suivi du PTA : prévu / réalisé sur l'année, par mois et par catégorie, activités en retard. */
class TrackingController extends Controller
{
    public function __invoke(Request $request, PtaCalendar $calendar)
    {
        $user = $request->user();
        $tz = config('attendance.default_timezone');
        $today = CarbonImmutable::now($tz)->startOfDay();
        $year = (int) $request->input('year', $today->year);
        $year = max(2000, min(2100, $year));
        $from = CarbonImmutable::create($year, 1, 1);
        $to = CarbonImmutable::create($year, 12, 31);

        $activities = PtaAccess::visible($user)
            ->when($request->filled('category'), fn ($q) => $q->where('pta_category_id', $request->integer('category')))
            ->where('start_date', '<=', $to->toDateString())
            ->with(['category', 'site:id,name', 'department.site:id,name', 'responsible:id,first_name,last_name', 'occurrences'])
            ->get();

        $occurrences = $calendar->occurrences($activities, $from, $to)
            ->map(fn ($o) => $o + ['display' => CalendarController::displayStatus($o, $today)]);

        $active = $occurrences->where('status', '!=', 'cancelled');
        $due = $active->filter(fn ($o) => $o['end']->lt($today) || $o['status'] === 'done');
        $done = $active->where('status', 'done');

        $months = collect(range(1, 12))->map(function ($m) use ($active, $year) {
            $inMonth = $active->filter(fn ($o) => $o['start']->year === $year && $o['start']->month === $m);

            return [
                'label' => ucfirst(CarbonImmutable::create($year, $m, 1)->locale('fr')->isoFormat('MMM')),
                'planned' => $inMonth->count(),
                'done' => $inMonth->where('status', 'done')->count(),
            ];
        });

        $byCategory = $active->groupBy(fn ($o) => $o['activity']->pta_category_id ?? 0)
            ->map(function ($items) use ($today) {
                $first = $items->first()['activity'];
                $due = $items->filter(fn ($o) => $o['end']->lt($today) || $o['status'] === 'done');

                return [
                    'name' => $first->category?->name ?? 'Sans catégorie',
                    'color' => $first->category?->hex() ?? config('pta.colors.slate.hex'),
                    'total' => $items->count(),
                    'done' => $items->where('status', 'done')->count(),
                    'late' => $items->where('display', 'late')->count(),
                    'rate' => $due->count() ? (int) round($items->where('status', 'done')->count() / $due->count() * 100) : null,
                ];
            })->sortByDesc('total')->values();

        return view('pta.tracking', [
            'year' => $year,
            'categories' => PtaCategory::orderBy('position')->get(),
            'stats' => [
                'total' => $active->count(),
                'done' => $done->count(),
                'late' => $occurrences->where('display', 'late')->count(),
                'postponed' => $occurrences->where('status', 'postponed')->count(),
                'cancelled' => $occurrences->where('status', 'cancelled')->count(),
                'upcoming' => $active->filter(fn ($o) => $o['status'] === 'planned' && $o['end']->gte($today))->count(),
                'rate' => $due->count() ? (int) round($done->count() / $due->count() * 100) : null,
            ],
            'months' => $months,
            'byCategory' => $byCategory,
            'late' => $occurrences->where('display', 'late')->sortBy(fn ($o) => $o['start'])->take(300)
                ->map(fn ($o) => $o + ['canManage' => PtaAccess::canManageActivity($user, $o['activity'])])->values(),
        ]);
    }
}
