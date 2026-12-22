<x-app-layout title="Suivi du PTA">
    <x-pta.nav title="Suivi du PTA {{ $year }}" subtitle="Ce qui était prévu, ce qui a été réalisé.">
        <x-slot name="actions">
            <form method="GET" class="flex items-center gap-2">
                <select name="category" class="input w-56" onchange="this.form.submit()">
                    <option value="">Toutes les catégories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <div class="flex items-center">
                    <a href="{{ route('pta.tracking', ['year' => $year - 1] + request()->only('category')) }}" class="btn-secondary btn-icon rounded-r-none" aria-label="Année précédente">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
                    </a>
                    <span class="flex h-[38px] items-center border-y border-gray-200 bg-white px-4 text-sm font-semibold text-gray-900">{{ $year }}</span>
                    <a href="{{ route('pta.tracking', ['year' => $year + 1] + request()->only('category')) }}" class="btn-secondary btn-icon rounded-l-none" aria-label="Année suivante">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                    </a>
                </div>
            </form>
        </x-slot>
    </x-pta.nav>

    {{-- Indicateurs --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <div class="stat col-span-2 lg:col-span-1">
            <p class="stat-label">Taux de réalisation</p>
            <p class="stat-value mt-2">{{ $stats['rate'] !== null ? $stats['rate'].' %' : '—' }}</p>
            <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-gray-100">
                <div class="h-full rounded-full bg-brand-700" style="width: {{ $stats['rate'] ?? 0 }}%"></div>
            </div>
            <p class="stat-hint">Des activités échues</p>
        </div>
        <div class="stat">
            <p class="stat-label">Prévues sur l'année</p>
            <p class="stat-value mt-2">{{ $stats['total'] }}</p>
            <p class="stat-hint">{{ $stats['upcoming'] }} à venir</p>
        </div>
        <div class="stat">
            <p class="stat-label">Réalisées</p>
            <p class="stat-value mt-2">{{ $stats['done'] }}</p>
        </div>
        <div class="stat">
            <p class="stat-label">En retard</p>
            <p class="stat-value mt-2 {{ $stats['late'] ? 'text-red-700' : '' }}">{{ $stats['late'] }}</p>
            <p class="stat-hint">Date passée, non marquées réalisées</p>
        </div>
        <div class="stat">
            <p class="stat-label">Reportées / annulées</p>
            <p class="stat-value mt-2">{{ $stats['postponed'] }} <span class="text-base font-normal text-gray-400">/ {{ $stats['cancelled'] }}</span></p>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Par mois --}}
        <div class="card lg:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Mois par mois</h2>
                    <p class="card-subtitle">Activités prévues et réalisées (hors annulées).</p>
                </div>
                <div class="flex items-center gap-4 text-xs text-gray-500">
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-gray-300"></span>Prévues</span>
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-brand-800"></span>Réalisées</span>
                </div>
            </div>
            <div class="card-body">
                <div class="h-64"><canvas id="ptaMonths"></canvas></div>
            </div>
        </div>

        {{-- Par catégorie --}}
        <div class="card">
            <div class="card-header"><h2 class="card-title">Par catégorie</h2></div>
            <div class="divide-y divide-gray-100">
                @forelse($byCategory as $cat)
                    <div class="px-6 py-3">
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="flex min-w-0 items-center gap-2">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $cat['color'] }}"></span>
                                <span class="truncate text-gray-800">{{ $cat['name'] }}</span>
                            </span>
                            <span class="shrink-0 text-xs text-gray-500">{{ $cat['done'] }} / {{ $cat['total'] }}
                                @if($cat['late']) · <span class="text-red-700">{{ $cat['late'] }} en retard</span>@endif
                            </span>
                        </div>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-gray-100">
                            <div class="h-full rounded-full bg-brand-700" style="width: {{ $cat['rate'] ?? 0 }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="empty">Aucune activité cette année.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- En retard --}}
    <div class="card mt-6">
        <div class="card-header">
            <div>
                <h2 class="card-title">À mettre à jour</h2>
                <p class="card-subtitle">Activités dont la date est passée et qui ne sont pas marquées réalisées.</p>
            </div>
            <span class="badge-gray">{{ $late->count() }}</span>
        </div>
        @if($late->isEmpty())
            <p class="empty">Tout est à jour. 👍</p>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Activité</th><th>Date</th><th>Pour</th><th class="w-0"></th></tr></thead>
                    <tbody>
                        @foreach($late as $o)
                            <tr>
                                <td>
                                    <span class="flex items-center gap-2">
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $o['activity']->category?->hex() ?? config('pta.colors.slate.hex') }}"></span>
                                        <span class="font-medium text-gray-900">{{ $o['activity']->title }}</span>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap">{{ ucfirst($o['start']->locale('fr')->isoFormat('ddd D MMM')) }}</td>
                                <td class="text-gray-500">{{ $o['activity']->levelLabel() }}</td>
                                <td class="whitespace-nowrap text-right">
                                    @if($o['canManage'])
                                        <form method="POST" action="{{ route('pta.status', $o['activity']) }}" class="inline-flex gap-1">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="date" value="{{ $o['date']->toDateString() }}">
                                            <button name="status" value="done" class="btn-secondary btn-sm">✓ Réalisée</button>
                                            <button name="status" value="postponed" class="btn-ghost btn-sm">Reportée</button>
                                            <button name="status" value="cancelled" class="btn-ghost btn-sm">Annulée</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const months = @json($months);
            new Chart(document.getElementById('ptaMonths'), {
                type: 'bar',
                data: {
                    labels: months.map((m) => m.label),
                    datasets: [
                        { label: 'Prévues', data: months.map((m) => m.planned), backgroundColor: '#d4d4d8', borderRadius: 4, maxBarThickness: 22 },
                        { label: 'Réalisées', data: months.map((m) => m.done), backgroundColor: '#1a3d2e', borderRadius: 4, maxBarThickness: 22 },
                    ],
                },
                options: {
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { grid: { display: false }, border: { display: false }, ticks: { color: '#71717a', font: { family: 'Inter' } } },
                        y: { beginAtZero: true, grid: { color: '#f4f4f5' }, border: { display: false }, ticks: { precision: 0, color: '#a1a1aa', font: { family: 'Inter' } } },
                    },
                },
            });
        });
    </script>
</x-app-layout>
