<?php

namespace App\Http\Controllers\Testimonies;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Testimony;
use App\Models\WhatsappMessage;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Department $department): View
    {
        $base = Testimony::where('department_id', $department->id);

        $stats = [
            'total' => (clone $base)->count(),
            'this_month' => (clone $base)->whereYear('received_at', now()->year)->whereMonth('received_at', now()->month)->count(),
            'audio' => (clone $base)->has('audios')->count(),
            'written' => (clone $base)->doesntHave('audios')->count(),
            'to_review' => (clone $base)->where('status', Testimony::STATUS_TO_REVIEW)->count(),
            'validated' => (clone $base)->where('status', Testimony::STATUS_VALIDATED)->count(),
            'archived' => (clone $base)->where('status', Testimony::STATUS_ARCHIVED)->count(),
            'triage_candidates' => WhatsappMessage::where('department_id', $department->id)
                ->where('triage_status', 'pending')->where('is_candidate', true)->count(),
        ];

        // 12 derniers mois (calcul en PHP : indépendant du moteur SQL).
        $start = now()->startOfMonth()->subMonths(11);
        $dates = (clone $base)->where('received_at', '>=', $start)->pluck('received_at');
        $months = [];
        for ($i = 0; $i < 12; $i++) {
            $month = $start->copy()->addMonths($i);
            $months[$month->format('Y-m')] = ['label' => ucfirst($month->locale('fr')->translatedFormat('M Y')), 'count' => 0];
        }
        foreach ($dates as $date) {
            $key = Carbon::parse($date)->format('Y-m');
            if (isset($months[$key])) {
                $months[$key]['count']++;
            }
        }

        $byCategory = (clone $base)->selectRaw('testimony_category_id, count(*) as total')
            ->groupBy('testimony_category_id')->with('category')->get()
            ->map(fn ($row) => ['name' => $row->category?->name ?? 'Sans catégorie', 'total' => $row->total])
            ->sortByDesc('total')->values();

        return view('testimonies.dashboard', [
            'department' => $department,
            'stats' => $stats,
            'months' => array_values($months),
            'byCategory' => $byCategory,
            'imports' => $department->whatsappImports()->with('user')->latest()->limit(5)->get(),
            'toReview' => (clone $base)->where('status', Testimony::STATUS_TO_REVIEW)
                ->with('category')->withCount('audios')->latest('received_at')->limit(6)->get(),
        ]);
    }
}
