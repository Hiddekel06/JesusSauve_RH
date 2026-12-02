<?php

namespace App\Services\Attendance;

use App\Models\Attendance;
use App\Models\AttendanceAttempt;
use App\Models\AttendanceSchedule;
use App\Models\Site;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    /**
     * Enregistre un scan. L'action (entrée/sortie) est décidée par le serveur ;
     * $expected est ce que l'écran proposait, pour éviter les doubles validations.
     */
    public function scan(User $user, Site $site, ?string $expected, ?float $lat, ?float $lng, ?float $accuracy, array $client = []): ScanResult
    {
        $this->closeForgotten();

        $open = $user->attendances()->open()->with('site')->latest('check_in_at')->first();
        $action = ($open && $open->site_id === $site->id) ? 'out' : 'in';

        $refuse = function (string $reason, string $message, ?int $distance = null) use ($user, $site, $action, $lat, $lng, $accuracy, $client) {
            AttendanceAttempt::create([
                'user_id' => $user->id,
                'site_id' => $site->id,
                'action' => $action,
                'reason' => $reason,
                'latitude' => $lat,
                'longitude' => $lng,
                'accuracy' => $accuracy !== null ? (int) round($accuracy) : null,
                'distance' => $distance,
                'ip' => $client['ip'] ?? null,
                'user_agent' => isset($client['user_agent']) ? mb_substr($client['user_agent'], 0, 255) : null,
            ]);

            return ScanResult::refused($reason, $message, $distance);
        };

        if (! $site->attendance_enabled) {
            return $refuse('disabled', "Le pointage est désactivé sur le site {$site->name}.");
        }
        if (! $site->isLocated()) {
            return $refuse('site_not_located', "La position du site {$site->name} n'est pas encore configurée. Prévenez votre responsable.");
        }
        if (! $this->canScanAt($user, $site)) {
            return $refuse('not_worker', "Vous n'êtes rattaché à aucun département de {$site->name}.");
        }

        // Écran périmé (double appui, autre onglet) : on n'agit pas, on montre l'état réel.
        if ($expected && $expected !== $action) {
            return ScanResult::noop($action === 'out'
                ? 'Votre entrée est déjà enregistrée à '.$open->localTime($open->check_in_at).'.'
                : 'Votre sortie est déjà enregistrée.');
        }

        if ($lat === null || $lng === null) {
            return $refuse('no_location', "Votre position n'a pas pu être obtenue. Autorisez la localisation puis réessayez.");
        }

        $distance = (int) round(self::distance($site->latitude, $site->longitude, $lat, $lng));

        if ($accuracy !== null && $accuracy > $site->attendance_max_accuracy) {
            return $refuse('low_accuracy', 'Position trop imprécise (±'.round($accuracy).' m). Activez le GPS, approchez-vous d\'une fenêtre ou sortez puis réessayez.', $distance);
        }
        if ($distance > $site->attendance_radius) {
            return $refuse('out_of_zone', "Vous êtes à {$distance} m du site {$site->name} (maximum {$site->attendance_radius} m). Pointage refusé.", $distance);
        }

        $now = CarbonImmutable::now();
        $geo = [
            'latitude' => $lat,
            'longitude' => $lng,
            'accuracy' => $accuracy !== null ? (int) round($accuracy) : null,
            'distance' => $distance,
        ];

        if ($action === 'out') {
            $min = (int) config('attendance.min_minutes_between_scans');
            if ($open->check_in_at->greaterThan($now->subMinutes($min))) {
                return $refuse('too_soon', "Vous avez pointé votre entrée il y a moins de {$min} minutes.", $distance);
            }

            $open->update([
                'check_out_at' => $now,
                'check_out_latitude' => $geo['latitude'],
                'check_out_longitude' => $geo['longitude'],
                'check_out_accuracy' => $geo['accuracy'],
                'check_out_distance' => $geo['distance'],
                'check_out_status' => Attendance::OUT_SCANNED,
            ]);

            return ScanResult::done('out', $open->fresh('site'), 'Sortie enregistrée à '.$now->timezone($site->tz())->format('H:i').'. Merci pour votre service !');
        }

        return DB::transaction(function () use ($user, $site, $open, $now, $geo) {
            // Entrée ouverte sur un autre site : la sortie a été oubliée.
            if ($open) {
                $open->update(['check_out_status' => Attendance::OUT_FORGOTTEN]);
            }

            $attendance = $this->createCheckIn($user, $site, $now, $geo);
            $message = 'Entrée enregistrée à '.$now->timezone($site->tz())->format('H:i').'.';
            if ($attendance->isLate()) {
                $message .= " Retard de {$attendance->late_minutes} min sur « {$attendance->schedule->label} ».";
            }

            return ScanResult::done('in', $attendance, $message);
        });
    }

    public function canScanAt(User $user, Site $site): bool
    {
        $departments = $user->departments()->get(['departments.id', 'departments.site_id']);

        return $departments->isNotEmpty()
            && ($departments->contains('site_id', $site->id) || (int) $user->site_id === (int) $site->id);
    }

    public function createCheckIn(User $user, Site $site, CarbonImmutable $at, array $geo = [], array $extra = []): Attendance
    {
        $local = $at->timezone($site->tz());
        [$schedule, $late] = $this->matchSchedule($user, $site, $local);

        return Attendance::create(array_merge([
            'user_id' => $user->id,
            'site_id' => $site->id,
            'date' => $local->toDateString(),
            'attendance_schedule_id' => $schedule?->id,
            'check_in_at' => $at,
            'check_in_latitude' => $geo['latitude'] ?? null,
            'check_in_longitude' => $geo['longitude'] ?? null,
            'check_in_accuracy' => $geo['accuracy'] ?? null,
            'check_in_distance' => $geo['distance'] ?? null,
            'late_minutes' => $schedule ? $late : null,
        ], $extra))->load(['site', 'schedule']);
    }

    /**
     * Horaire correspondant à une arrivée (heure locale du site) et minutes de retard.
     *
     * @return array{0: ?AttendanceSchedule, 1: int}
     */
    public function matchSchedule(User $user, Site $site, CarbonImmutable $local): array
    {
        $departmentIds = $user->departments()->pluck('departments.id');
        $before = (int) config('attendance.window_before_minutes');
        $day = $local->startOfDay();

        $best = AttendanceSchedule::query()
            ->where('site_id', $site->id)
            ->where('is_active', true)
            ->where('weekday', $local->dayOfWeek)
            ->where(fn ($q) => $q->whereNull('department_id')->orWhereIn('department_id', $departmentIds))
            ->get()
            ->filter(fn (AttendanceSchedule $s) => $local->between($s->startsOn($day)->subMinutes($before), $s->endsOn($day)))
            ->sortBy(fn (AttendanceSchedule $s) => abs($local->diffInMinutes($s->startsOn($day), false)))
            ->first();

        if (! $best) {
            return [null, 0];
        }

        $start = $best->startsOn($day);
        $late = $local->greaterThan($start->addMinutes($best->tolerance_minutes))
            ? (int) $start->diffInMinutes($local)
            : 0;

        return [$best, $late];
    }

    /** Ferme en « sortie oubliée » les entrées restées ouvertes d'un jour précédent. */
    public function closeForgotten(): int
    {
        $closed = 0;

        Attendance::open()->with('site')->where('date', '<', now()->addDay()->toDateString())->get()
            ->each(function (Attendance $attendance) use (&$closed) {
                $today = CarbonImmutable::now($attendance->site->tz())->toDateString();
                if ($attendance->date->toDateString() < $today) {
                    $attendance->update(['check_out_status' => Attendance::OUT_FORGOTTEN]);
                    $closed++;
                }
            });

        return $closed;
    }

    /** Distance en mètres entre deux points GPS (formule de haversine). */
    public static function distance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($a)));
    }
}
