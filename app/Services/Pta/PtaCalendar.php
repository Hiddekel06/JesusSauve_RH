<?php

namespace App\Services\Pta;

use App\Models\PtaActivity;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Déploie les activités (ponctuelles et récurrentes) en occurrences datées sur une période.
 * Une occurrence = ['activity', 'date' (date d'origine), 'start', 'end' (dates affichées), 'status', 'note', 'moved'].
 */
class PtaCalendar
{
    /** @param Collection<int, PtaActivity> $activities */
    public function occurrences(Collection $activities, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $from = $from->startOfDay();
        $to = $to->startOfDay();

        $today = CarbonImmutable::today();

        return $activities->flatMap(fn (PtaActivity $activity) => $activity->isRecurring()
            ? $this->recurring($activity, $from, $to)
            : $this->single($activity, $from, $to))
            ->map(fn ($o) => $this->autoValidate($o, $today))
            ->sortBy(fn ($o) => $o['start']->format('Y-m-d').($o['activity']->start_time ?? '00:00'))
            ->values();
    }

    /**
     * Validation automatique : une date passée restée « prévue » compte comme réalisée.
     * Pour la désapprouver, on la marque annulée ou reportée.
     */
    private function autoValidate(array $o, CarbonImmutable $today): array
    {
        $auto = $o['activity']->auto_validate && $o['status'] === 'planned' && $o['end']->lt($today);

        return ['status' => $auto ? 'done' : $o['status'], 'auto' => $auto] + $o;
    }

    private function single(PtaActivity $activity, CarbonImmutable $from, CarbonImmutable $to): array
    {
        if ($activity->end_date->lt($from) || $activity->start_date->gt($to)) {
            return [];
        }

        return [[
            'activity' => $activity,
            'date' => $activity->start_date,
            'start' => $activity->start_date,
            'end' => $activity->end_date,
            'status' => $activity->status,
            'note' => $activity->status_note,
            'moved' => false,
        ]];
    }

    private function recurring(PtaActivity $activity, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $span = $activity->spanDays();
        $overrides = $activity->relationLoaded('occurrences')
            ? $activity->occurrences
            : $activity->occurrences()->get();
        $overrides = $overrides->keyBy(fn ($o) => $o->date->format('Y-m-d'));

        // Fenêtre élargie : une occurrence déplacée peut venir d'un peu avant ou après la période.
        $windowStart = $from->subDays(62 + $span);
        $windowEnd = $to->addDays(62);

        $result = [];
        foreach ($this->dates($activity, $windowStart, $windowEnd) as $date) {
            $override = $overrides->get($date->format('Y-m-d'));
            $start = $override?->new_date ? CarbonImmutable::parse($override->new_date)->startOfDay() : $date;
            $end = $start->addDays($span);
            if ($end->lt($from) || $start->gt($to)) {
                continue;
            }
            $result[] = [
                'activity' => $activity,
                'date' => $date,
                'start' => $start,
                'end' => $end,
                'status' => $override?->status ?? 'planned',
                'note' => $override?->note,
                'moved' => (bool) $override?->new_date,
            ];
        }

        return $result;
    }

    /** Dates d'origine de la série comprises entre $from et $to. */
    public function dates(PtaActivity $activity, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $first = $activity->start_date;
        $last = $activity->recurrence_until && $activity->recurrence_until->lt($to) ? $activity->recurrence_until : $to;
        $cursor = $first->gt($from) ? $first : $from;
        $interval = max(1, $activity->recurrence_interval ?: 1);
        $max = config('pta.max_occurrences', 1000);
        $dates = [];

        if ($cursor->gt($last)) {
            return [];
        }

        switch ($activity->recurrence) {
            case 'weekly':
                $days = $activity->recurrence_days ?: [$first->dayOfWeek];
                $firstWeek = $first->startOfWeek(CarbonImmutable::MONDAY);
                for ($d = $cursor; $d->lte($last) && count($dates) < $max; $d = $d->addDay()) {
                    $weeks = (int) $firstWeek->diffInWeeks($d->startOfWeek(CarbonImmutable::MONDAY));
                    if (in_array($d->dayOfWeek, $days, true) && $weeks % $interval === 0) {
                        $dates[] = $d;
                    }
                }
                break;

            case 'monthly_day':
            case 'monthly_nth':
                $month = $first->startOfMonth();
                // On saute directement au mois de début de fenêtre (en respectant l'intervalle).
                $skip = max(0, (int) floor($month->diffInMonths($cursor->startOfMonth()) / $interval) - 1);
                $month = $month->addMonths($skip * $interval);
                for (; $month->lte($last) && count($dates) < $max; $month = $month->addMonths($interval)) {
                    $date = $activity->recurrence === 'monthly_day'
                        ? $this->dayOfMonth($month, $first->day)
                        : $this->nthWeekday($month, $first->dayOfWeek, $activity->recurrence_nth ?: (int) ceil($first->day / 7));
                    if ($date && $date->gte($first) && $date->gte($cursor) && $date->lte($last)) {
                        $dates[] = $date;
                    }
                }
                break;

            case 'yearly':
                for ($year = max($first->year, $cursor->year); $year <= $last->year && count($dates) < $max; $year += $interval) {
                    if (($year - $first->year) % $interval !== 0) {
                        continue;
                    }
                    $date = $this->dayOfMonth(CarbonImmutable::create($year, $first->month, 1), $first->day);
                    if ($date && $date->gte($cursor) && $date->lte($last)) {
                        $dates[] = $date;
                    }
                }
                break;
        }

        return $dates;
    }

    private function dayOfMonth(CarbonImmutable $month, int $day): ?CarbonImmutable
    {
        return $day <= $month->daysInMonth ? $month->setDay($day)->startOfDay() : null;
    }

    /** n-ième jour de la semaine du mois (n = -1 : le dernier). */
    private function nthWeekday(CarbonImmutable $month, int $weekday, int $nth): ?CarbonImmutable
    {
        if ($nth === -1) {
            $d = $month->endOfMonth()->startOfDay();
            while ($d->dayOfWeek !== $weekday) {
                $d = $d->subDay();
            }

            return $d;
        }

        $d = $month->startOfMonth();
        while ($d->dayOfWeek !== $weekday) {
            $d = $d->addDay();
        }
        $d = $d->addWeeks($nth - 1);

        return $d->month === $month->month ? $d : null;
    }
}
