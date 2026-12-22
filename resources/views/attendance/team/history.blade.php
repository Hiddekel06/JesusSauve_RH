<x-app-layout title="Historique des présences">
    <x-attendance.nav title="Historique des présences"
        :subtitle="'Du '.$from->locale('fr')->isoFormat('D MMMM YYYY').' au '.$to->locale('fr')->isoFormat('D MMMM YYYY')">
        <x-slot name="actions">
            @can('attendance.export')
            <a href="{{ route('attendance.export', request()->only(['from', 'to', 'site_id', 'department_id']) + ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn-primary">
                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                Exporter (Excel)
            </a>
            @endcan
        </x-slot>
    </x-attendance.nav>

    @include('attendance.partials.period-filter')

    <div class="mb-6 grid grid-cols-2 gap-4 md:grid-cols-4">
        @foreach([
            ['Heures de service', \App\Models\Attendance::formatMinutes($totals['minutes']), ''],
            ['Retards', $totals['late'], $totals['late'] ? 'text-amber-600' : ''],
            ['Absences', $totals['absences'], $totals['absences'] ? 'text-red-600' : ''],
            ['Sorties oubliées', $totals['forgotten'], ''],
        ] as [$label, $value, $color])
            <div class="stat">
                <p class="stat-label">{{ $label }}</p>
                <p class="stat-value {{ $color }}">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div class="card overflow-hidden">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Ouvrier</th>
                        <th class="!text-right">Jours présents</th>
                        <th class="!text-right">Heures</th>
                        <th class="!text-right">Retards</th>
                        <th class="!text-right">Absences</th>
                        <th class="!text-right">Sorties oubliées</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        @php $s = $row['summary']; $worker = $row['worker']; @endphp
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="avatar avatar-sm">{{ $worker->initials() }}</span>
                                    <span class="min-w-0">
                                        <span class="block font-medium text-gray-900">{{ $worker->full_name }}</span>
                                        <span class="block truncate text-xs text-gray-500">{{ $worker->departments->pluck('name')->join(', ') }}</span>
                                    </span>
                                </div>
                            </td>
                            <td class="text-right font-medium text-gray-900">{{ $s['days'] }}</td>
                            <td class="text-right">{{ \App\Models\Attendance::formatMinutes($s['minutes']) }}</td>
                            <td class="text-right {{ $s['late'] ? 'font-medium text-amber-600' : 'text-gray-400' }}">{{ $s['late'] }}@if($s['late']) <span class="text-xs font-normal">({{ $s['late_minutes'] }} min)</span>@endif</td>
                            <td class="text-right {{ $s['absences'] ? 'font-medium text-red-600' : 'text-gray-400' }}">{{ $s['absences'] }}</td>
                            <td class="text-right {{ $s['forgotten'] ? 'font-medium text-gray-900' : 'text-gray-400' }}">{{ $s['forgotten'] }}</td>
                            <td class="text-right">
                                <a href="{{ route('attendance.worker', [$worker, 'from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn-ghost btn-sm">Détail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">Aucun ouvrier à afficher.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
