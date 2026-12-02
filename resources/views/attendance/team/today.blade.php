<x-app-layout>
    <x-attendance.nav title="Présences" :subtitle="ucfirst($date->locale('fr')->isoFormat('dddd D MMMM YYYY'))">
        <x-slot name="actions">
            <a href="{{ route('attendance.export', ['from' => $date->toDateString(), 'to' => $date->toDateString(), 'site_id' => $siteId, 'department_id' => $departmentId]) }}"
               class="px-4 py-2 bg-white border border-gray-200 rounded-xl text-sm font-semibold hover:bg-gray-50">Exporter (Excel)</a>
        </x-slot>
    </x-attendance.nav>

    <form method="GET" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 mb-6 flex flex-wrap items-end gap-3">
        <label class="text-xs font-semibold text-gray-500">Jour
            <input type="date" name="date" value="{{ $date->toDateString() }}" max="{{ now(config('attendance.default_timezone'))->toDateString() }}" class="mt-1 block rounded-xl border-gray-200 text-sm">
        </label>
        @if($sites->count() > 1)
            <label class="text-xs font-semibold text-gray-500">Site
                <select name="site_id" class="mt-1 block rounded-xl border-gray-200 text-sm">
                    <option value="">Tous</option>
                    @foreach($sites as $s)
                        <option value="{{ $s->id }}" @selected($siteId == $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <label class="text-xs font-semibold text-gray-500">Département
            <select name="department_id" class="mt-1 block rounded-xl border-gray-200 text-sm">
                <option value="">Tous</option>
                @foreach($departments as $d)
                    <option value="{{ $d->id }}" @selected($departmentId == $d->id)>{{ $d->name }}@if($sites->count() > 1) ({{ $d->site->name }})@endif</option>
                @endforeach
            </select>
        </label>
        <button class="px-4 py-2 bg-emerald-600 text-white rounded-xl text-sm font-semibold">Afficher</button>
    </form>

    @php
        $cards = [
            'present' => ['Présents', 'text-emerald-700', 'bg-emerald-50'],
            'left' => ['Partis', 'text-gray-700', 'bg-gray-50'],
            'late' => ['En retard', 'text-amber-700', 'bg-amber-50'],
            'absent' => ['Absents', 'text-red-600', 'bg-red-50'],
            'expected' => ['Attendus', 'text-indigo-600', 'bg-indigo-50'],
        ];
        $states = [
            'present' => ['Présent', 'bg-emerald-50 text-emerald-700'],
            'left' => ['Parti', 'bg-gray-100 text-gray-600'],
            'absent' => ['Absent', 'bg-red-50 text-red-600'],
            'expected' => ['Attendu', 'bg-indigo-50 text-indigo-600'],
            'none' => ['Non attendu', 'bg-gray-50 text-gray-400'],
        ];
    @endphp

    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-6">
        @foreach($cards as $key => [$label, $color, $bg])
            <a href="{{ request()->fullUrlWithQuery(['state' => request('state') === $key ? null : $key]) }}"
               class="rounded-2xl border p-4 transition-all {{ request('state') === $key ? 'border-emerald-400 ring-2 ring-emerald-100 bg-white' : 'border-gray-100 bg-white hover:border-emerald-200' }}">
                <p class="text-[10px] font-black uppercase tracking-widest text-gray-400">{{ $label }}</p>
                <p class="text-3xl font-bold {{ $color }} mt-1">{{ $counts[$key] }}</p>
            </a>
        @endforeach
    </div>

    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-[10px] uppercase tracking-widest text-gray-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Ouvrier</th>
                        <th class="px-5 py-3 text-left">État</th>
                        <th class="px-5 py-3 text-left">Entrée</th>
                        <th class="px-5 py-3 text-left">Sortie</th>
                        <th class="px-5 py-3 text-left">Durée</th>
                        <th class="px-5 py-3 text-left">Remarques</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($rows as $row)
                        @php
                            $worker = $row['worker'];
                            $first = $row['attendances']->first();
                            $last = $row['attendances']->last();
                        @endphp
                        <tr class="hover:bg-gray-50/50">
                            <td class="px-5 py-3">
                                <a href="{{ route('attendance.worker', [$worker, 'from' => $date->toDateString(), 'to' => $date->toDateString()]) }}" class="font-semibold text-gray-900 hover:text-emerald-700">{{ $worker->full_name }}</a>
                                <p class="text-xs text-gray-400">{{ $worker->departments->pluck('name')->join(', ') }}</p>
                            </td>
                            <td class="px-5 py-3">
                                <span class="px-2 py-0.5 rounded-lg text-xs font-bold {{ $states[$row['state']][1] }}">{{ $states[$row['state']][0] }}</span>
                            </td>
                            <td class="px-5 py-3 font-semibold">{{ $first ? $first->localTime($first->check_in_at) : '—' }}</td>
                            <td class="px-5 py-3 font-semibold">{{ $last && $last->check_out_at ? $last->localTime($last->check_out_at) : '—' }}</td>
                            <td class="px-5 py-3 text-gray-500">{{ $row['attendances']->isNotEmpty() ? \App\Models\Attendance::formatMinutes($row['summary']['minutes']) : '—' }}</td>
                            <td class="px-5 py-3 space-x-1 whitespace-nowrap">
                                @if($row['summary']['late'])
                                    <span class="px-2 py-0.5 rounded-lg text-xs font-bold bg-amber-50 text-amber-700">Retard {{ $row['summary']['late_minutes'] }} min</span>
                                @endif
                                @if($row['summary']['forgotten'])
                                    <span class="px-2 py-0.5 rounded-lg text-xs font-bold bg-gray-100 text-gray-600">Sortie oubliée</span>
                                @endif
                                @foreach($row['absences'] as $absence)
                                    <span class="text-xs text-red-500">{{ $absence['schedule']->label }} ({{ substr($absence['schedule']->start_time, 0, 5) }})</span>
                                @endforeach
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-gray-400">Aucun ouvrier à afficher.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($rows->isNotEmpty())
        @include('attendance.team.partials.manual-form', ['defaultDate' => $date->toDateString(), 'workers' => $rows->pluck('worker')])
    @endif
</x-app-layout>
