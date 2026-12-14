<x-app-layout>
    <x-testimonies.header :department="$department" title="Témoignages">
        <x-slot name="actions">
            <a href="{{ route('testimonies.imports.index', $department) }}" class="px-5 py-2.5 bg-emerald-600 text-white rounded-2xl text-xs font-black shadow-lg shadow-emerald-600/20 hover:bg-emerald-700 transition-all uppercase tracking-widest flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                Importer WhatsApp
            </a>
        </x-slot>
    </x-testimonies.header>

    <div class="space-y-8">
        @if ($stats['triage_candidates'] > 0)
            <a href="{{ route('testimonies.triage.index', $department) }}" class="flex items-center justify-between gap-4 bg-amber-50 border border-amber-200 rounded-3xl p-5 hover:bg-amber-100/70 transition-all">
                <div class="flex items-center gap-4">
                    <div class="w-10 h-10 rounded-2xl bg-amber-500 text-white flex items-center justify-center font-black">{{ $stats['triage_candidates'] }}</div>
                    <div>
                        <p class="font-bold text-amber-900 text-sm">Messages suggérés en attente de tri</p>
                        <p class="text-xs text-amber-700">Écoutez-les et décidez : créer un témoignage ou ignorer.</p>
                    </div>
                </div>
                <svg class="w-5 h-5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        @endif

        <!-- KPI -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            @foreach ([
                ['label' => 'Total', 'value' => $stats['total'], 'color' => 'text-gray-900'],
                ['label' => 'Ce mois-ci', 'value' => $stats['this_month'], 'color' => 'text-emerald-600'],
                ['label' => 'Audio', 'value' => $stats['audio'], 'color' => 'text-indigo-600'],
                ['label' => 'Écrits', 'value' => $stats['written'], 'color' => 'text-sky-600'],
                ['label' => 'À vérifier', 'value' => $stats['to_review'], 'color' => 'text-amber-600'],
            ] as $kpi)
                <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm">
                    <p class="text-[10px] font-black uppercase tracking-widest text-gray-400">{{ $kpi['label'] }}</p>
                    <p class="mt-2 text-3xl font-black {{ $kpi['color'] }}">{{ $kpi['value'] }}</p>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Par mois -->
            <div class="lg:col-span-2 bg-white border border-gray-100 rounded-3xl p-6 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-bold text-gray-900">Témoignages par mois</h2>
                    <span class="text-[10px] font-black uppercase tracking-widest text-gray-400">12 derniers mois</span>
                </div>
                <div class="h-64"><canvas id="monthsChart"></canvas></div>
            </div>

            <!-- Par catégorie -->
            <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm">
                <h2 class="font-bold text-gray-900 mb-4">Par catégorie</h2>
                <div class="space-y-3">
                    @forelse ($byCategory as $row)
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-medium text-gray-700">{{ $row['name'] }}</span>
                                <span class="font-black text-gray-900">{{ $row['total'] }}</span>
                            </div>
                            <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
                                <div class="h-full bg-emerald-500 rounded-full" style="width: {{ $stats['total'] ? round($row['total'] / $stats['total'] * 100) : 0 }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-400">Aucun témoignage pour le moment.</p>
                    @endforelse
                </div>
                <div class="mt-6 pt-4 border-t border-gray-50 grid grid-cols-2 gap-3 text-center">
                    <div class="bg-emerald-50 rounded-2xl p-3">
                        <p class="text-xl font-black text-emerald-700">{{ $stats['validated'] }}</p>
                        <p class="text-[10px] font-black uppercase tracking-widest text-emerald-600">Validés</p>
                    </div>
                    <div class="bg-slate-50 rounded-2xl p-3">
                        <p class="text-xl font-black text-slate-700">{{ $stats['archived'] }}</p>
                        <p class="text-[10px] font-black uppercase tracking-widest text-slate-500">Archivés</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- En attente de validation -->
            <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-bold text-gray-900">En attente de validation</h2>
                    <a href="{{ route('testimonies.index', [$department, 'status' => 'to_review']) }}" class="text-[10px] font-black text-emerald-600 uppercase tracking-widest bg-emerald-50 px-3 py-1.5 rounded-full">Voir tout</a>
                </div>
                <div class="divide-y divide-gray-50">
                    @forelse ($toReview as $testimony)
                        <a href="{{ route('testimonies.show', [$department, $testimony]) }}" class="flex items-center justify-between gap-3 py-3 hover:bg-emerald-50/30 -mx-2 px-2 rounded-xl transition-all">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-gray-900 truncate">{{ $testimony->witness_name ?: 'Témoin non précisé' }}</p>
                                <p class="text-[11px] text-gray-500">{{ $testimony->reference }} · {{ $testimony->received_at->format('d/m/Y') }} · {{ $testimony->audios_count ? 'Audio' : 'Écrit' }}</p>
                            </div>
                            @include('testimonies.partials.category-badge', ['category' => $testimony->category])
                        </a>
                    @empty
                        <p class="text-sm text-gray-400 py-4">Rien à valider. 🙌</p>
                    @endforelse
                </div>
            </div>

            <!-- Dernières importations -->
            <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-bold text-gray-900">Dernières importations</h2>
                    <a href="{{ route('testimonies.imports.index', $department) }}" class="text-[10px] font-black text-emerald-600 uppercase tracking-widest bg-emerald-50 px-3 py-1.5 rounded-full">Historique</a>
                </div>
                <div class="divide-y divide-gray-50">
                    @forelse ($imports as $import)
                        <a href="{{ route('testimonies.imports.show', [$department, $import]) }}" class="flex items-center justify-between gap-3 py-3 hover:bg-emerald-50/30 -mx-2 px-2 rounded-xl transition-all">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-gray-900 truncate">{{ $import->original_name }}</p>
                                <p class="text-[11px] text-gray-500">{{ $import->created_at->format('d/m/Y H:i') }} · {{ $import->user?->full_name }} · {{ $import->stat('messages_new') }} nouveaux messages</p>
                            </div>
                            @include('testimonies.imports.partials.status', ['import' => $import])
                        </a>
                    @empty
                        <p class="text-sm text-gray-400 py-4">Aucun import pour le moment.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Recueil mensuel -->
        <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm">
            <h2 class="font-bold text-gray-900 mb-1">Exports</h2>
            <p class="text-xs text-gray-500 mb-4">Recueil mensuel en PDF (témoignages validés et archivés), liste complète en Excel, audios originaux en .zip.</p>
            <div class="flex flex-wrap items-end gap-3">
                <form method="GET" action="{{ route('testimonies.exports.pdf', $department) }}" class="flex flex-wrap items-end gap-3">
                    <div>
                        <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Mois</label>
                        <input type="month" name="month" value="{{ now()->format('Y-m') }}" required class="block mt-1 px-4 py-2 border border-gray-100 rounded-2xl bg-gray-50/50 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                    <label class="flex items-center gap-2 text-xs text-gray-600 pb-2.5">
                        <input type="checkbox" name="include_pending" value="1" class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                        Inclure ceux à vérifier
                    </label>
                    <button class="px-5 py-2.5 bg-gray-900 text-white rounded-2xl text-xs font-black hover:bg-gray-800 transition-all uppercase tracking-widest">Recueil PDF</button>
                </form>
                <a href="{{ route('testimonies.exports.excel', $department) }}" class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-2xl text-xs font-black hover:bg-gray-50 transition-all uppercase tracking-widest">Excel (tout)</a>
                <a href="{{ route('testimonies.exports.audios', $department) }}" class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-2xl text-xs font-black hover:bg-gray-50 transition-all uppercase tracking-widest">Audios (.zip)</a>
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
                        datasets: [{ label: 'Témoignages', data: data.map(m => m.count), backgroundColor: '#10b981', borderRadius: 8, maxBarThickness: 36 }],
                    },
                    options: {
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f3f4f6' } }, x: { grid: { display: false } } },
                    },
                });
            });
        </script>
    @endpush
</x-app-layout>
