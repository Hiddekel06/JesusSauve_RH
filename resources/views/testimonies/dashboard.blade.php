<x-app-layout title="Témoignages">
    <x-testimonies.header :department="$department" title="Témoignages">
        <x-slot name="actions">
            <a href="{{ route('testimonies.imports.index', $department) }}" class="btn-primary">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
                Importer WhatsApp
            </a>
        </x-slot>
    </x-testimonies.header>

    <div class="space-y-6">
        @if ($stats['triage_candidates'] > 0)
            <a href="{{ route('testimonies.triage.index', $department) }}" class="alert-warning items-center transition-colors hover:bg-amber-100/60">
                <span class="badge-amber">{{ $stats['triage_candidates'] }}</span>
                <span class="flex-1">
                    <span class="block font-medium">Messages suggérés en attente de tri</span>
                    <span class="block text-xs text-amber-700">Écoutez-les et décidez : créer un témoignage ou ignorer.</span>
                </span>
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
            </a>
        @endif

        {{-- Indicateurs --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
            @foreach ([
                ['label' => 'Total', 'value' => $stats['total'], 'color' => ''],
                ['label' => 'Ce mois-ci', 'value' => $stats['this_month'], 'color' => ''],
                ['label' => 'Audio', 'value' => $stats['audio'], 'color' => ''],
                ['label' => 'Écrits', 'value' => $stats['written'], 'color' => ''],
                ['label' => 'À vérifier', 'value' => $stats['to_review'], 'color' => $stats['to_review'] ? 'text-amber-600' : ''],
            ] as $kpi)
                <div class="stat">
                    <p class="stat-label">{{ $kpi['label'] }}</p>
                    <p class="stat-value {{ $kpi['color'] }}">{{ $kpi['value'] }}</p>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            {{-- Par mois --}}
            <div class="card lg:col-span-2">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Témoignages par mois</h2>
                        <p class="card-subtitle">12 derniers mois</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="h-64"><canvas id="monthsChart"></canvas></div>
                </div>
            </div>

            {{-- Par catégorie --}}
            <div class="card flex flex-col">
                <div class="card-header"><h2 class="card-title">Par catégorie</h2></div>
                <div class="card-body flex-1 space-y-4">
                    @forelse ($byCategory as $row)
                        <div>
                            <div class="mb-1.5 flex justify-between text-sm">
                                <span class="truncate text-gray-700">{{ $row['name'] }}</span>
                                <span class="font-medium text-gray-900">{{ $row['total'] }}</span>
                            </div>
                            <div class="h-1.5 overflow-hidden rounded-full bg-gray-100">
                                <div class="h-full rounded-full bg-brand-500" style="width: {{ $stats['total'] ? round($row['total'] / $stats['total'] * 100) : 0 }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">Aucun témoignage pour le moment.</p>
                    @endforelse
                </div>
                <div class="card-footer grid grid-cols-2 divide-x divide-gray-100 text-center">
                    <div>
                        <p class="text-lg font-semibold text-gray-900">{{ $stats['validated'] }}</p>
                        <p class="text-xs text-gray-500">Validés</p>
                    </div>
                    <div>
                        <p class="text-lg font-semibold text-gray-900">{{ $stats['archived'] }}</p>
                        <p class="text-xs text-gray-500">Archivés</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- En attente de validation --}}
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">En attente de validation</h2>
                    <a href="{{ route('testimonies.index', [$department, 'status' => 'to_review']) }}" class="text-sm link">Tout voir</a>
                </div>
                <ul class="divide-y divide-gray-100">
                    @forelse ($toReview as $testimony)
                        <li>
                            <a href="{{ route('testimonies.show', [$department, $testimony]) }}" class="flex items-center justify-between gap-3 px-5 py-3 transition-colors hover:bg-gray-50/70">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-gray-900">{{ $testimony->witness_name ?: 'Témoin non précisé' }}</p>
                                    <p class="text-xs text-gray-500">{{ $testimony->reference }} · {{ $testimony->received_at->format('d/m/Y') }} · {{ $testimony->audios_count ? 'Audio' : 'Écrit' }}</p>
                                </div>
                                @include('testimonies.partials.category-badge', ['category' => $testimony->category])
                            </a>
                        </li>
                    @empty
                        <li class="empty">Rien à valider pour le moment.</li>
                    @endforelse
                </ul>
            </div>

            {{-- Dernières importations --}}
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Dernières importations</h2>
                    <a href="{{ route('testimonies.imports.index', $department) }}" class="text-sm link">Historique</a>
                </div>
                <ul class="divide-y divide-gray-100">
                    @forelse ($imports as $import)
                        <li>
                            <a href="{{ route('testimonies.imports.show', [$department, $import]) }}" class="flex items-center justify-between gap-3 px-5 py-3 transition-colors hover:bg-gray-50/70">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-gray-900">{{ $import->original_name }}</p>
                                    <p class="text-xs text-gray-500">{{ $import->created_at->format('d/m/Y H:i') }} · {{ $import->user?->full_name }} · {{ $import->stat('messages_new') }} nouveaux messages</p>
                                </div>
                                @include('testimonies.imports.partials.status', ['import' => $import])
                            </a>
                        </li>
                    @empty
                        <li class="empty">Aucun import pour le moment.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        {{-- Exports --}}
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Exports</h2>
                    <p class="card-subtitle">Recueil mensuel en PDF (témoignages validés et archivés), liste complète en Excel, audios originaux en .zip.</p>
                </div>
            </div>
            <div class="card-body flex flex-wrap items-end gap-3">
                <form method="GET" action="{{ route('testimonies.exports.pdf', $department) }}" class="flex flex-wrap items-end gap-3">
                    <div>
                        <label class="label" for="export-month">Mois</label>
                        <input id="export-month" type="month" name="month" value="{{ now()->format('Y-m') }}" required class="input">
                    </div>
                    <label class="flex items-center gap-2 pb-2.5 text-sm text-gray-600">
                        <input type="checkbox" name="include_pending" value="1" class="checkbox">
                        Inclure ceux à vérifier
                    </label>
                    <button class="btn-primary">Recueil PDF</button>
                </form>
                <a href="{{ route('testimonies.exports.excel', $department) }}" class="btn-secondary">Excel (tout)</a>
                <a href="{{ route('testimonies.exports.audios', $department) }}" class="btn-secondary">Audios (.zip)</a>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const data = @json($months);
                new Chart(document.getElementById('monthsChart'), {
                    type: 'bar',
                    data: {
                        labels: data.map(m => m.label),
                        datasets: [{ label: 'Témoignages', data: data.map(m => m.count), backgroundColor: '#10b981', hoverBackgroundColor: '#059669', borderRadius: 6, maxBarThickness: 36 }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false }, tooltip: { displayColors: false } },
                        scales: {
                            x: { grid: { display: false }, border: { display: false }, ticks: { color: '#71717a', font: { family: 'Inter' } } },
                            y: { beginAtZero: true, grid: { color: '#f4f4f5' }, border: { display: false }, ticks: { precision: 0, color: '#a1a1aa', font: { family: 'Inter' } } },
                        },
                    },
                });
            });
        </script>
    @endpush
</x-app-layout>
