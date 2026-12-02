<x-app-layout>
    <x-attendance.nav title="Historique des présences"
        :subtitle="'Du '.$from->locale('fr')->isoFormat('D MMMM YYYY').' au '.$to->locale('fr')->isoFormat('D MMMM YYYY')">
        <x-slot name="actions">
            <a href="{{ route('attendance.export', request()->only(['from', 'to', 'site_id', 'department_id']) + ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
               class="px-4 py-2 bg-emerald-600 text-white rounded-xl text-sm font-semibold shadow-sm hover:bg-emerald-700">Exporter (Excel)</a>
        </x-slot>
    </x-attendance.nav>

    @include('attendance.partials.period-filter')

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
        @foreach([
            ['Heures de service', \App\Models\Attendance::formatMinutes($totals['minutes']), 'text-gray-900'],
            ['Retards', $totals['late'], 'text-amber-600'],
            ['Absences', $totals['absences'], 'text-red-600'],
            ['Sorties oubliées', $totals['forgotten'], 'text-gray-500'],
        ] as [$label, $value, $color])
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4">
                <p class="text-[10px] font-black uppercase tracking-widest text-gray-400">{{ $label }}</p>
                <p class="text-2xl font-bold {{ $color }} mt-1">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-[10px] uppercase tracking-widest text-gray-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Ouvrier</th>
                        <th class="px-5 py-3 text-right">Jours présents</th>
                        <th class="px-5 py-3 text-right">Heures</th>
                        <th class="px-5 py-3 text-right">Retards</th>
                        <th class="px-5 py-3 text-right">Absences</th>
                        <th class="px-5 py-3 text-right">Sorties oubliées</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($rows as $row)
                        @php $s = $row['summary']; $worker = $row['worker']; @endphp
                        <tr class="hover:bg-gray-50/50">
                            <td class="px-5 py-3">
                                <p class="font-semibold text-gray-900">{{ $worker->full_name }}</p>
                                <p class="text-xs text-gray-400">{{ $worker->departments->pluck('name')->join(', ') }}</p>
                            </td>
                            <td class="px-5 py-3 text-right font-semibold">{{ $s['days'] }}</td>
                            <td class="px-5 py-3 text-right">{{ \App\Models\Attendance::formatMinutes($s['minutes']) }}</td>
                            <td class="px-5 py-3 text-right {{ $s['late'] ? 'text-amber-600 font-bold' : 'text-gray-400' }}">{{ $s['late'] }}@if($s['late']) <span class="text-xs font-normal">({{ $s['late_minutes'] }} min)</span>@endif</td>
                            <td class="px-5 py-3 text-right {{ $s['absences'] ? 'text-red-600 font-bold' : 'text-gray-400' }}">{{ $s['absences'] }}</td>
                            <td class="px-5 py-3 text-right {{ $s['forgotten'] ? 'text-gray-700 font-bold' : 'text-gray-400' }}">{{ $s['forgotten'] }}</td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('attendance.worker', [$worker, 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-700 uppercase tracking-widest">Détail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-10 text-center text-gray-400">Aucun ouvrier à afficher.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
