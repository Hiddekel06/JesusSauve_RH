<?php

namespace App\Http\Controllers\Pta;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\PtaActivity;
use App\Models\PtaCategory;
use App\Models\PtaOccurrence;
use App\Models\Site;
use App\Models\User;
use App\Services\Pta\PtaAccess;
use App\Services\Pta\PtaCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Calendrier du PTA : affichage, ajout, modification, déplacement et suivi des activités. */
class CalendarController extends Controller
{
    public function __construct(private PtaCalendar $calendar)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $targets = PtaAccess::manageableTargets($user);

        return view('pta.calendar', [
            'categories' => PtaCategory::orderBy('position')->orderBy('name')->get(),
            'filterSites' => $user->hasChurchScope() ? Site::orderBy('name')->get(['id', 'name']) : collect(),
            'filterDepartments' => $this->visibleDepartments($user),
            'targets' => $targets,
            'people' => $targets['levels'] ? $user->limitUsers(User::query())->orderBy('first_name')->get(['users.id', 'first_name', 'last_name']) : collect(),
        ]);
    }

    /**
     * Occurrences au format FullCalendar pour la période affichée.
     * Les informations communes à une série (lieu, responsable, formulaire…) sont envoyées une seule fois
     * dans « activities », pour garder une réponse légère même sur une année entière.
     */
    public function events(Request $request)
    {
        $request->validate(['start' => ['required', 'date'], 'end' => ['required', 'date']]);
        $user = $request->user();
        $from = CarbonImmutable::parse($request->input('start'))->startOfDay();
        $to = CarbonImmutable::parse($request->input('end'))->subDay()->startOfDay();
        if ($from->diffInDays($to) > 400) {
            $to = $from->addDays(400);
        }

        $activities = $this->filtered($request, PtaAccess::visible($user))
            ->where('start_date', '<=', $to->toDateString())
            ->where(fn ($q) => $q
                ->where(fn ($s) => $s->whereNull('recurrence')->where('end_date', '>=', $from->toDateString()))
                ->orWhere(fn ($r) => $r->whereNotNull('recurrence')->where(fn ($u) => $u
                    ->whereNull('recurrence_until')->orWhere('recurrence_until', '>=', $from->subDays(62)->toDateString()))))
            ->with(['category', 'site:id,name', 'department.site:id,name', 'responsible:id,first_name,last_name', 'occurrences', 'attachments'])
            ->get();

        $today = CarbonImmutable::now(config('attendance.default_timezone'))->startOfDay();
        $statuses = $request->filled('status') ? (array) $request->input('status') : null;
        $details = [];

        $events = $this->calendar->occurrences($activities, $from, $to)
            ->filter(fn ($o) => ! $statuses || in_array($this->displayStatus($o, $today), $statuses, true))
            ->map(function ($o) use ($user, $today, &$details) {
                $a = $o['activity'];
                $details[$a->id] ??= $this->activityDetails($a, PtaAccess::canManageActivity($user, $a));

                return $this->toEvent($o, $details[$a->id]['canManage'], $today);
            })->values();

        return response()->json(['events' => $events, 'activities' => (object) $details]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $this->authorizeTarget($request->user(), $data);

        $activity = PtaActivity::create($data + ['created_by' => $request->user()->id]);
        if ($request->boolean('notify')) {
            app(\App\Services\Communication\PtaNotifier::class)->newActivity($activity, $request->user());
        }

        return $this->done($request, 'Activité « '.$activity->title.' » ajoutée.', $activity);
    }

    public function update(Request $request, PtaActivity $activity)
    {
        abort_unless(PtaAccess::canManageActivity($request->user(), $activity), 403);
        $data = $this->validated($request, $activity);
        $this->authorizeTarget($request->user(), $data);

        $activity->update($data);

        return $this->done($request, 'Activité « '.$activity->title.' » enregistrée.', $activity);
    }

    public function destroy(Request $request, PtaActivity $activity)
    {
        abort_unless(PtaAccess::canManageActivity($request->user(), $activity), 403);
        $activity->delete();

        return $this->done($request, 'Activité supprimée.');
    }

    /** Glisser-déposer : déplace une activité ponctuelle, ou une seule date d'une série. */
    public function move(Request $request, PtaActivity $activity)
    {
        abort_unless(PtaAccess::canManageActivity($request->user(), $activity), 403);
        $data = $request->validate([
            'date' => ['required', 'date'],
            'start' => ['required', 'date'],
            'end' => ['nullable', 'date'],
            'all_day' => ['boolean'],
        ]);
        $start = CarbonImmutable::parse($data['start']);

        if ($activity->isRecurring()) {
            $occurrence = PtaOccurrence::for($activity->id, CarbonImmutable::parse($data['date'])->toDateString());
            $occurrence->new_date = $start->toDateString() === $occurrence->date?->toDateString() ? null : $start->toDateString();
            $occurrence->status ??= 'planned';
            $occurrence->save();

            return $this->done($request, 'Date déplacée (cette occurrence uniquement).');
        }

        $allDay = $request->boolean('all_day', $activity->isAllDay());
        if ($allDay) {
            // FullCalendar envoie une fin exclusive pour les journées entières.
            $end = isset($data['end']) ? CarbonImmutable::parse($data['end'])->subDay() : $start->addDays($activity->spanDays());
            $activity->update([
                'start_date' => $start->toDateString(),
                'end_date' => $end->max($start)->toDateString(),
                'start_time' => null, 'end_time' => null,
            ]);
        } else {
            $end = isset($data['end']) ? CarbonImmutable::parse($data['end']) : $start->addHour();
            $activity->update([
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'start_time' => $start->format('H:i'),
                'end_time' => $end->format('H:i'),
            ]);
        }

        return $this->done($request, 'Activité déplacée.');
    }

    /**
     * Mise à jour groupée depuis le suivi : plusieurs dates (« idActivité|AAAA-MM-JJ ») passent au même statut.
     * Les bilans déjà saisis sont conservés ; les dates hors de portée de l'utilisateur sont ignorées.
     */
    public function bulkStatus(Request $request)
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'max:500'],
            'items.*' => ['string', 'regex:/^\d+\|\d{4}-\d{2}-\d{2}$/'],
            'status' => ['required', Rule::in(['done', 'postponed', 'cancelled'])],
        ], ['items.required' => 'Cochez au moins une activité.']);

        $items = collect($data['items'])->unique()->map(fn ($item) => explode('|', $item));
        $activities = PtaActivity::whereIn('id', $items->pluck(0)->unique())->get()->keyBy('id');
        $user = $request->user();
        $done = 0;

        DB::transaction(function () use ($items, $activities, $user, $data, &$done) {
            foreach ($items as [$id, $date]) {
                $activity = $activities->get((int) $id);
                if (! $activity || ! PtaAccess::canManageActivity($user, $activity)) {
                    continue;
                }
                if ($activity->isRecurring()) {
                    PtaOccurrence::for($activity->id, $date)->fill(['status' => $data['status']])->save();
                } else {
                    $activity->update(['status' => $data['status']]);
                }
                $done++;
            }
        });

        abort_if($done === 0, 403);
        $label = mb_strtolower(config('pta.statuses.'.$data['status']));

        return $this->done($request, $done > 1 ? "$done activités marquées « $label »." : "1 activité marquée « $label ».");
    }

    /** Statut (prévue, réalisée, reportée, annulée) et bilan, pour une activité ou une date d'une série. */
    public function status(Request $request, PtaActivity $activity)
    {
        abort_unless(PtaAccess::canManageActivity($request->user(), $activity), 403);
        $data = $request->validate([
            'date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(PtaActivity::STATUSES)],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($activity->isRecurring()) {
            if (empty($data['date'])) {
                throw ValidationException::withMessages(['date' => 'La date de l\'occurrence est requise.']);
            }
            PtaOccurrence::for($activity->id, CarbonImmutable::parse($data['date'])->toDateString())
                ->fill(['status' => $data['status'], 'note' => $data['note'] ?? null])->save();
        } else {
            $activity->update(['status' => $data['status'], 'status_note' => $data['note'] ?? null]);
        }

        return $this->done($request, 'Statut mis à jour : '.config('pta.statuses.'.$data['status']).'.');
    }

    private function validated(Request $request, ?PtaActivity $activity = null): array
    {
        $user = $request->user();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'pta_category_id' => ['nullable', 'exists:pta_categories,id'],
            'level' => ['required', Rule::in(array_keys(config('pta.levels')))],
            'site_id' => ['nullable', 'required_if:level,site', 'exists:sites,id'],
            'department_id' => ['nullable', 'required_if:level,department', 'exists:departments,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'all_day' => ['boolean'],
            'start_time' => ['nullable', 'required_if:all_day,0,false', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'location' => ['nullable', 'string', 'max:150'],
            // Responsable : une personne de son périmètre (celui déjà choisi reste accepté).
            'responsible_id' => ['nullable', 'integer', function ($attribute, $value, $fail) use ($user, $activity) {
                if ((int) $value !== (int) $activity?->responsible_id && ! $user->limitUsers(User::query())->whereKey($value)->exists()) {
                    $fail('Choisissez un responsable parmi les personnes de votre périmètre.');
                }
            }],
            'status' => ['nullable', Rule::in(PtaActivity::STATUSES)],
            'status_note' => ['nullable', 'string', 'max:2000'],
            'auto_validate' => ['boolean'],
            'notify' => ['boolean'],
            'recurrence' => ['nullable', Rule::in(array_keys(config('pta.recurrences')))],
            'recurrence_interval' => ['nullable', 'integer', 'min:1', 'max:12'],
            'recurrence_days' => ['nullable', 'array'],
            'recurrence_days.*' => ['integer', 'between:0,6'],
            'recurrence_nth' => ['nullable', 'integer', Rule::in([1, 2, 3, 4, -1])],
            'recurrence_until' => ['nullable', 'date', 'after_or_equal:start_date'],
        ], [
            'title.required' => 'Donnez un titre à l\'activité.',
            'site_id.required_if' => 'Choisissez le site.',
            'department_id.required_if' => 'Choisissez le département.',
            'start_time.required_if' => 'Indiquez l\'heure de début, ou cochez « Toute la journée ».',
            'end_date.after_or_equal' => 'La date de fin doit être après la date de début.',
        ]);

        $allDay = $request->boolean('all_day', empty($data['start_time']));
        $data['end_date'] ??= $data['start_date'];
        if ($allDay) {
            $data['start_time'] = $data['end_time'] = null;
        } elseif (! empty($data['end_time']) && $data['start_date'] === $data['end_date'] && $data['end_time'] <= $data['start_time']) {
            throw ValidationException::withMessages(['end_time' => 'L\'heure de fin doit être après l\'heure de début.']);
        }
        unset($data['all_day'], $data['notify']);

        // Niveau : on ne garde que le rattachement utile (le site d'un département est déduit).
        if ($data['level'] === 'church') {
            $data['site_id'] = $data['department_id'] = null;
        } elseif ($data['level'] === 'site') {
            $data['department_id'] = null;
        } else {
            $data['site_id'] = Department::find($data['department_id'])?->site_id;
        }

        $data['status'] ??= 'planned';
        $data['auto_validate'] = $request->boolean('auto_validate');
        if (empty($data['recurrence'])) {
            $data['recurrence'] = $data['recurrence_days'] = $data['recurrence_nth'] = $data['recurrence_until'] = null;
            $data['recurrence_interval'] = 1;
        } else {
            $start = CarbonImmutable::parse($data['start_date']);
            $data['recurrence_interval'] = $data['recurrence_interval'] ?? 1;
            $data['recurrence_days'] = $data['recurrence'] === 'weekly'
                ? array_values(array_unique(array_map('intval', $data['recurrence_days'] ?: [$start->dayOfWeek])))
                : null;
            $data['recurrence_nth'] = $data['recurrence'] === 'monthly_nth'
                ? ($data['recurrence_nth'] ?? (int) ceil($start->day / 7))
                : null;
            $data['status'] = 'planned';
            $data['status_note'] = null;
        }

        return $data;
    }

    private function authorizeTarget(User $user, array $data): void
    {
        abort_unless(PtaAccess::canManage($user, $data['level'], $data['site_id'] ?? null, $data['department_id'] ?? null), 403);
    }

    private function filtered(Request $request, $query)
    {
        return $query
            ->when($request->filled('category'), fn ($q) => $q->whereIn('pta_category_id', (array) $request->input('category')))
            ->when($request->filled('site_id'), fn ($q) => $q->where(fn ($s) => $s->where('level', 'church')->orWhere('site_id', $request->integer('site_id'))))
            ->when($request->filled('department_id'), fn ($q) => $q->where('level', 'department')->where('department_id', $request->integer('department_id')))
            ->when($request->filled('level'), fn ($q) => $q->where('level', $request->input('level')));
    }

    private function visibleDepartments(User $user)
    {
        $ids = PtaAccess::visible($user)->whereNotNull('department_id')->distinct()->pluck('department_id')
            ->merge($user->limitDepartments(Department::query())->pluck('departments.id'))
            ->merge($user->departmentIds());

        return Department::with('site:id,name')->whereIn('id', $ids->unique())->orderBy('name')->get();
    }

    public static function displayStatus(array $o, CarbonImmutable $today): string
    {
        return $o['status'] === 'planned' && $o['end']->lt($today) ? 'late' : $o['status'];
    }

    private function toEvent(array $o, bool $canManage, CarbonImmutable $today): array
    {
        $a = $o['activity'];
        $status = self::displayStatus($o, $today);
        $allDay = $a->isAllDay();

        return [
            'id' => $a->id.'-'.$o['date']->format('Ymd'),
            'title' => $a->title,
            'start' => $allDay ? $o['start']->toDateString() : $o['start']->toDateString().'T'.substr($a->start_time, 0, 5),
            'end' => $allDay
                ? $o['end']->addDay()->toDateString()
                : $o['end']->toDateString().'T'.substr($a->end_time ?? $a->start_time, 0, 5),
            'allDay' => $allDay,
            'backgroundColor' => $a->category?->hex() ?? config('pta.colors.slate.hex'),
            'startEditable' => $canManage,
            'durationEditable' => $canManage && ! $a->isRecurring(),
            'classNames' => ['pta-'.$status],
            'extendedProps' => array_filter([
                'activityId' => $a->id,
                'date' => $o['date']->toDateString(),
                'status' => $status,
                'savedStatus' => ($o['auto'] ?? false) ? 'planned' : $o['status'],
                'auto' => $o['auto'] ?? false,
                'note' => $o['note'],
                'moved' => $o['moved'],
                'dateLabel' => $this->dateLabel($o['start'], $o['end']),
            ], fn ($v) => $v !== null && $v !== false),
        ];
    }

    /** Informations communes à toutes les dates d'une activité. */
    private function activityDetails(PtaActivity $a, bool $canManage): array
    {
        $allDay = $a->isAllDay();

        return [
            'canManage' => $canManage,
            'recurring' => $a->isRecurring(),
            'recurrenceLabel' => $a->recurrenceLabel(),
            'category' => $a->category?->name,
            'color' => $a->category?->hex() ?? config('pta.colors.slate.hex'),
            'level' => $a->levelLabel(),
            'location' => $a->location,
            'responsible' => $a->responsible?->full_name,
            'description' => $a->description,
            'attachments' => $a->attachments->map->toDetails()->values(),
            'time' => $allDay ? null : substr($a->start_time, 0, 5).($a->end_time ? ' – '.substr($a->end_time, 0, 5) : ''),
            'form' => $canManage ? [
                'title' => $a->title, 'description' => $a->description, 'pta_category_id' => $a->pta_category_id,
                'level' => $a->level, 'site_id' => $a->site_id, 'department_id' => $a->department_id,
                'start_date' => $a->start_date->toDateString(), 'end_date' => $a->end_date->toDateString(),
                'all_day' => $allDay, 'start_time' => $a->start_time ? substr($a->start_time, 0, 5) : '',
                'end_time' => $a->end_time ? substr($a->end_time, 0, 5) : '', 'location' => $a->location,
                'responsible_id' => $a->responsible_id, 'status' => $a->status, 'status_note' => $a->status_note,
                'auto_validate' => $a->auto_validate,
                'recurrence' => $a->recurrence ?? '', 'recurrence_interval' => $a->recurrence_interval ?: 1,
                'recurrence_days' => $a->recurrence_days ?? [], 'recurrence_nth' => $a->recurrence_nth,
                'recurrence_until' => $a->recurrence_until?->toDateString() ?? '',
            ] : null,
        ];
    }

    private function dateLabel(CarbonImmutable $start, CarbonImmutable $end): string
    {
        $fmt = fn (CarbonImmutable $d) => ucfirst($d->locale('fr')->isoFormat('dddd D MMMM YYYY'));

        return $start->equalTo($end) ? $fmt($start) : 'Du '.$start->locale('fr')->isoFormat('D MMMM').' au '.$end->locale('fr')->isoFormat('D MMMM YYYY');
    }

    private function done(Request $request, string $message, ?PtaActivity $activity = null)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'id' => $activity?->id]);
        }

        return back()->with('status', $message);
    }
}
