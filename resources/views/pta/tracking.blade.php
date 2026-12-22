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
    @php
        $selectable = $late->where('canManage', true)->map(fn ($o) => $o['activity']->id.'|'.$o['date']->toDateString())->values();
    @endphp
    <div class="card mt-6" x-data="{ selected: [], all: @js($selectable) }">
        <div class="card-header">
            <div>
                <h2 class="card-title">À mettre à jour</h2>
                <p class="card-subtitle">Activités dont la date est passée et qui ne sont pas marquées réalisées.</p>
            </div>
            <div class="flex items-center gap-3">
                @if($selectable->isNotEmpty())
                    <button type="button" class="link text-sm" @click="selected = selected.length === all.length ? [] : [...all]"
                            x-text="selected.length === all.length ? 'Tout désélectionner' : 'Tout sélectionner'"></button>
                @endif
                <span class="badge-gray">{{ $stats['late'] }}</span>
            </div>
        </div>
        @if($late->isEmpty())
            <p class="empty">Tout est à jour. 👍</p>
        @else
            {{-- Barre d'actions groupées --}}
            <form id="bulk-form" method="POST" action="{{ route('pta.status.bulk') }}" x-show="selected.length" x-cloak x-transition.opacity
                  class="flex flex-wrap items-center gap-2 border-b border-brand-100 bg-brand-50 px-6 py-3">
                @csrf @method('PATCH')
                <template x-for="item in selected" :key="item"><input type="hidden" name="items[]" :value="item"></template>
                <span class="mr-auto text-sm font-medium text-brand-900" x-text="selected.length + (selected.length > 1 ? ' activités sélectionnées' : ' activité sélectionnée')"></span>
                <button name="status" value="done" class="btn-primary btn-sm">✓ Marquer réalisées</button>
                <button name="status" value="postponed" class="btn-secondary btn-sm">Reportées</button>
                <button name="status" value="cancelled" class="btn-secondary btn-sm">Annulées</button>
                <button type="button" class="btn-ghost btn-sm" @click="selected = []">Annuler</button>
            </form>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="w-0 pr-0">
                                @if($selectable->isNotEmpty())
                                    <input type="checkbox" class="checkbox" aria-label="Tout sélectionner"
                                           :checked="all.length && selected.length === all.length"
                                           :indeterminate="selected.length > 0 && selected.length < all.length"
                                           @change="selected = $event.target.checked ? [...all] : []">
                                @endif
                            </th>
                            <th>Activité</th><th>Date</th><th>Pour</th><th class="w-0"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($late as $o)
                            @php $key = $o['activity']->id.'|'.$o['date']->toDateString(); @endphp
                            <tr :class="selected.includes('{{ $key }}') && 'bg-brand-50/60'">
                                <td class="pr-0">
                                    @if($o['canManage'])
                                        <input type="checkbox" class="checkbox" value="{{ $key }}" x-model="selected" aria-label="Sélectionner {{ $o['activity']->title }}">
                                    @endif
                                </td>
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
            @if($stats['late'] > $late->count())
                <p class="border-t border-gray-100 px-6 py-3 text-xs text-gray-500">Les {{ $late->count() }} plus anciennes sont affichées. Validez-les pour voir les suivantes.</p>
            @endif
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
