<?php

namespace App\Services\Attendance;

use App\Models\Attendance;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Assemble pointages + absences calculées pour les écrans et les exports. */
class AttendanceReport
{
    public function __construct(private ScheduleCalendar $calendar) {}

    /** Historique d'un ouvrier sur une période. */
    public function forWorker(User $worker, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $attendances = $worker->attendances()
            ->with(['site', 'schedule', 'corrector'])
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->orderBy('check_in_at')
            ->get();

        $absences = $this->calendar->absences($worker, $from, $to, $attendances);

        return [
            'worker' => $worker,
            'attendances' => $attendances,
            'absences' => $absences,
            'summary' => $this->summary($attendances, $absences),
        ];
    }

    /** Une ligne par ouvrier sur une période. */
    public function team(Builder $workers, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return $workers->with('departments.site')->orderBy('last_name')->orderBy('first_name')->get()
            ->map(fn (User $worker) => $this->forWorker($worker, $from, $to));
    }

    /** Tableau d'un jour : qui est présent, parti, en retard, absent, attendu. */
    public function day(Builder $workers, CarbonImmutable $date): Collection
    {
        return $workers->with('departments.site')->orderBy('last_name')->orderBy('first_name')->get()
            ->map(function (User $worker) use ($date) {
                $row = $this->forWorker($worker, $date, $date);

                $stillExpected = $this->calendar->schedulesFor($worker)->contains(function ($item) use ($date) {
                    $s = $item['schedule'];
                    $day = CarbonImmutable::parse($date->toDateString(), $s->site->tz());

                    return $s->weekday === $day->dayOfWeek
                        && (! $item['since'] || $item['since']->lessThanOrEqualTo($day))
                        && $s->startsOn($day)->addMinutes($s->tolerance_minutes)->greaterThan(CarbonImmutable::now($s->site->tz()));
                });

                $row['state'] = match (true) {
                    $row['attendances']->contains(fn (Attendance $a) => $a->isOpen()) => 'present',
                    $row['attendances']->isNotEmpty() => 'left',
                    $row['absences']->isNotEmpty() => 'absent',
                    $stillExpected => 'expected',
                    default => 'none',
                };

                return $row;
            });
    }

    public function summary(Collection $attendances, Collection $absences): array
    {
        return [
            'days' => $attendances->map(fn ($a) => $a->date->toDateString())->unique()->count(),
            'minutes' => $attendances->sum(fn (Attendance $a) => $a->durationMinutes() ?? 0),
            'late' => $attendances->filter->isLate()->count(),
            'late_minutes' => $attendances->sum(fn (Attendance $a) => (int) $a->late_minutes),
            'forgotten' => $attendances->where('check_out_status', Attendance::OUT_FORGOTTEN)->count(),
            'absences' => $absences->count(),
        ];
    }
}
