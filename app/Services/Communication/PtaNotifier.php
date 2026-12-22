<?php

namespace App\Services\Communication;

use App\Models\Message;
use App\Models\PtaActivity;
use App\Models\User;
use App\Services\Pta\PtaCalendar;
use Carbon\CarbonImmutable;

/** Notifications automatiques liées au calendrier : nouvelle activité et rappel la veille. */
class PtaNotifier
{
    public function __construct(
        private Messenger $messenger,
        private CommunicationSettings $settings,
        private PtaCalendar $calendar,
    ) {}

    public function newActivityEnabled(): bool
    {
        return $this->settings->flag('auto.pta_new', true);
    }

    public function newActivity(PtaActivity $activity, ?User $author): ?Message
    {
        if (! $this->newActivityEnabled()) {
            return null;
        }
        $activity->loadMissing('site', 'department');

        return $this->messenger->send(
            $author,
            'Nouvelle activité : '.$activity->title,
            $this->details($activity, CarbonImmutable::parse($activity->start_date), $activity->isRecurring() ? $activity->recurrenceLabel() : null),
            route('pta.calendar', [], false),
            $this->audience($activity),
            $this->settings->automaticChannels(),
            'pta_new',
            'pta-new:'.$activity->id,
            limitToSender: false,
        );
    }

    /** Rappels des activités du lendemain. Renvoie le nombre de messages créés. */
    public function remindTomorrow(?CarbonImmutable $today = null): int
    {
        if (! $this->settings->flag('auto.pta_reminder', true)) {
            return 0;
        }
        $tomorrow = ($today ?? CarbonImmutable::now(config('attendance.default_timezone')))->startOfDay()->addDay();

        $activities = PtaActivity::with(['category', 'occurrences', 'site', 'department'])
            ->whereDate('start_date', '<=', $tomorrow)
            ->where(fn ($q) => $q
                ->where(fn ($s) => $s->whereNull('recurrence')->whereDate('end_date', '>=', $tomorrow))
                ->orWhere(fn ($r) => $r->whereNotNull('recurrence')->where(fn ($u) => $u
                    ->whereNull('recurrence_until')->orWhereDate('recurrence_until', '>=', $tomorrow))))
            ->get();

        $sent = 0;
        foreach ($this->calendar->occurrences($activities, $tomorrow, $tomorrow) as $o) {
            // Seulement les activités qui commencent demain (pas le 3e jour d'une convention), et pas annulées.
            if (! $o['start']->equalTo($tomorrow) || in_array($o['status'], ['cancelled', 'postponed'], true)) {
                continue;
            }
            $activity = $o['activity'];
            $message = $this->messenger->send(
                null,
                'Rappel : '.$activity->title,
                'Demain'.$this->details($activity, $o['start'], null, false),
                route('pta.calendar', [], false),
                $this->audience($activity),
                $this->settings->automaticChannels(),
                'pta_reminder',
                'pta-reminder:'.$activity->id.':'.$o['date']->toDateString(),
                limitToSender: false,
            );
            $sent += $message ? 1 : 0;
        }

        return $sent;
    }

    private function audience(PtaActivity $activity): array
    {
        return match ($activity->level) {
            'site' => ['type' => 'sites', 'ids' => [$activity->site_id]],
            'department' => ['type' => 'departments', 'ids' => [$activity->department_id]],
            default => ['type' => 'all', 'ids' => [], 'label' => 'Toute l\'église'],
        };
    }

    private function details(PtaActivity $activity, CarbonImmutable $date, ?string $recurrence, bool $withDate = true): string
    {
        $parts = [];
        if ($withDate) {
            $parts[] = $recurrence ?: ucfirst($date->locale('fr')->isoFormat('dddd D MMMM'));
        }
        if (! $activity->isAllDay()) {
            $parts[] = substr($activity->start_time, 0, 5).($activity->end_time ? ' – '.substr($activity->end_time, 0, 5) : '');
        }
        if ($activity->location) {
            $parts[] = $activity->location;
        }
        $parts[] = $activity->levelLabel();

        return ($withDate ? '' : ' · ').implode(' · ', $parts);
    }
}
