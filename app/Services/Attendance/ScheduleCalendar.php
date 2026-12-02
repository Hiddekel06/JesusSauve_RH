<?php

namespace App\Services\Attendance;

use App\Models\Attendance;
use App\Models\AttendanceSchedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Calcule les présences attendues d'un ouvrier (d'après les horaires) et en déduit
 * les absences. Rien n'est stocké : les absences se recalculent toujours.
 */
class ScheduleCalendar
{
    /** @var Collection<int, AttendanceSchedule>|null */
    private ?Collection $schedules = null;

    private function schedules(): Collection
    {
        return $this->schedules ??= AttendanceSchedule::with(['site', 'department'])->where('is_active', true)->get();
    }

    /**
     * Horaires qui concernent un ouvrier, avec la date à partir de laquelle il est attendu.
     *
     * @return Collection<int, array{schedule: AttendanceSchedule, since: ?CarbonImmutable}>
     */
    public function schedulesFor(User $worker): Collection
    {
        $departments = $worker->relationLoaded('departments') ? $worker->departments : $worker->departments()->get();

        return $this->schedules()->map(function (AttendanceSchedule $schedule) use ($departments) {
            $concerned = $schedule->department_id
                ? $departments->where('id', $schedule->department_id)
                : $departments->where('site_id', $schedule->site_id);

            if ($concerned->isEmpty()) {
                return null;
            }

            // Attendu à partir de son arrivée dans le département (et de la création de l'horaire).
            $joined = $concerned->map(fn ($d) => $d->pivot?->created_at)->filter()->min();
            $since = collect([$joined, $schedule->created_at])->filter()->max();

            return [
                'schedule' => $schedule,
                'since' => $since ? CarbonImmutable::parse($since)->timezone($schedule->site->tz())->startOfDay() : null,
            ];
        })->filter()->values();
    }

    /**
     * Occurrences attendues entre deux dates (incluses), déjà commencées (début + tolérance passés).
     *
     * @return Collection<int, array{date: string, schedule: AttendanceSchedule}>
     */
    public function occurrences(User $worker, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $occurrences = collect();

        foreach ($this->schedulesFor($worker) as ['schedule' => $schedule, 'since' => $since]) {
            $tz = $schedule->site->tz();
            $now = CarbonImmutable::now($tz);
            $day = CarbonImmutable::parse($from->toDateString(), $tz);
            $last = CarbonImmutable::parse($to->toDateString(), $tz);
            if ($since && $day->lessThan($since)) {
                $day = $since;
            }

            for (; $day->lessThanOrEqualTo($last); $day = $day->addDay()) {
                if ($day->dayOfWeek !== $schedule->weekday) {
                    continue;
                }
                if ($schedule->startsOn($day)->addMinutes($schedule->tolerance_minutes)->greaterThan($now)) {
                    break; // pas encore commencé : ni absent ni présent
                }
                $occurrences->push(['date' => $day->toDateString(), 'schedule' => $schedule]);
            }
        }

        return $occurrences->sortBy('date')->values();
    }

    /**
     * Occurrences manquées : aucun pointage ce jour-là sur le site pour cet horaire
     * (un pointage sans horaire rattaché compte comme présence).
     *
     * @param  Collection<int, Attendance>  $attendances  pointages de l'ouvrier sur la période
     */
    public function absences(User $worker, CarbonImmutable $from, CarbonImmutable $to, Collection $attendances): Collection
    {
        return $this->occurrences($worker, $from, $to)->reject(function ($occurrence) use ($attendances) {
            return $attendances->contains(fn (Attendance $a) => $a->date->toDateString() === $occurrence['date']
                && $a->site_id === $occurrence['schedule']->site_id
                && ($a->attendance_schedule_id === null || $a->attendance_schedule_id === $occurrence['schedule']->id));
        })->values();
    }
}
