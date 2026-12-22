<x-app-layout title="Présences">
    <x-attendance.nav title="Présences" :subtitle="ucfirst($date->locale('fr')->isoFormat('dddd D MMMM YYYY'))">
        <x-slot name="actions">
            @can('attendance.export')
            <a href="{{ route('attendance.export', ['from' => $date->toDateString(), 'to' => $date->toDateString(), 'site_id' => $siteId, 'department_id' => $departmentId]) }}" class="btn-secondary">
                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                Exporter (Excel)
            </a>
            @endcan
        </x-slot>
    </x-attendance.nav>

    <form method="GET" class="filters">
        <div>
            <label class="label" for="f-date">Jour</label>
            <input id="f-date" type="date" name="date" value="{{ $date->toDateString() }}" max="{{ now(config('attendance.default_timezone'))->toDateString() }}" class="input">
        </div>
        @if($sites->count() > 1)
            <div>
                <label class="label" for="f-site">Site</label>
                <select id="f-site" name="site_id" class="input">
                    <option value="">Tous</option>
                    @foreach($sites as $s)
                        <option value="{{ $s->id }}" @selected($siteId == $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div>
            <label class="label" for="f-dept">Département</label>
            <select id="f-dept" name="department_id" class="input">
                <option value="">Tous</option>
                @foreach($departments as $d)
                    <option value="{{ $d->id }}" @selected($departmentId == $d->id)>{{ $d->name }}@if($sites->count() > 1) ({{ $d->site->name }})@endif</option>
                @endforeach
            </select>
        </div>
        <button class="btn-primary">Afficher</button>
    </form>

    @php
        $cards = [
            'present' => ['Présents', 'bg-brand-700'],
            'left' => ['Partis', 'bg-gray-400'],
            'late' => ['En retard', 'bg-amber-500'],
            'absent' => ['Absents', 'bg-red-500'],
            'expected' => ['Attendus', 'bg-gray-400'],
        ];
        $states = [
            'present' => ['Présent', 'badge-brand'],
            'left' => ['Parti', 'badge-gray'],
            'absent' => ['Absent', 'badge-red'],
            'expected' => ['Attendu', 'badge-blue'],
            'none' => ['Non attendu', 'badge-gray'],
        ];
    @endphp

    <div class="mb-6 grid grid-cols-2 gap-4 md:grid-cols-5">
        @foreach($cards as $key => [$label, $dot])
            @php $isActive = request('state') === $key; @endphp
            <a href="{{ request()->fullUrlWithQuery(['state' => $isActive ? null : $key]) }}"
               class="stat transition-colors {{ $isActive ? 'border-brand-500 ring-4 ring-brand-500/10' : 'hover:border-gray-300' }}">
                <p class="stat-label flex items-center gap-2"><span class="dot {{ $dot }}"></span>{{ $label }}</p>
                <p class="stat-value">{{ $counts[$key] }}</p>
            </a>
        @endforeach
    </div>

    <div class="card overflow-hidden">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Ouvrier</th>
                        <th>État</th>
                        <th>Entrée</th>
                        <th>Sortie</th>
                        <th>Durée</th>
                        <th>Remarques</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        @php
                            $worker = $row['worker'];
                            $first = $row['attendances']->first();
                            $last = $row['attendances']->last();
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('attendance.worker', [$worker, 'from' => $date->toDateString(), 'to' => $date->toDateString()]) }}" class="flex items-center gap-3">
                                    <span class="avatar avatar-sm">{{ $worker->initials() }}</span>
                                    <span class="min-w-0">
                                        <span class="block font-medium text-gray-900 hover:text-brand-700">{{ $worker->full_name }}</span>
                                        <span class="block truncate text-xs text-gray-500">{{ $worker->departments->pluck('name')->join(', ') }}</span>
                                    </span>
                                </a>
                            </td>
                            <td><span class="{{ $states[$row['state']][1] }}">{{ $states[$row['state']][0] }}</span></td>
                            <td class="font-medium text-gray-900">{{ $first ? $first->localTime($first->check_in_at) : '—' }}</td>
                            <td class="font-medium text-gray-900">{{ $last && $last->check_out_at ? $last->localTime($last->check_out_at) : '—' }}</td>
                            <td class="text-gray-500">{{ $row['attendances']->isNotEmpty() ? \App\Models\Attendance::formatMinutes($row['summary']['minutes']) : '—' }}</td>
                            <td>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($row['summary']['late'])
                                        <span class="badge-amber">Retard {{ $row['summary']['late_minutes'] }} min</span>
                                    @endif
                                    @if($row['summary']['forgotten'])
                                        <span class="badge-gray">Sortie oubliée</span>
                                    @endif
                                    @foreach($row['absences'] as $absence)
                                        <span class="text-xs text-red-600">{{ $absence['schedule']->label }} ({{ substr($absence['schedule']->start_time, 0, 5) }})</span>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Aucun ouvrier à afficher.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($rows->isNotEmpty())
        @if(auth()->user()->hasPermission('attendance.correct'))
        @include('attendance.team.partials.manual-form', ['defaultDate' => $date->toDateString(), 'workers' => $rows->pluck('worker')])
        @endif
    @endif
</x-app-layout>
