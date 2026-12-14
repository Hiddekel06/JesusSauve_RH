<x-app-layout>
    <x-testimonies.header :department="$department" title="Rapport d'import" :subtitle="$import->original_name" />

    <div class="space-y-6"
        @if (in_array($import->status, ['pending', 'processing']))
            x-data x-init="const t = setInterval(async () => {
                const r = await fetch('{{ route('testimonies.imports.status', [$department, $import]) }}', { headers: { Accept: 'application/json' } });
                if ((await r.json()).done) { clearInterval(t); window.location.reload(); }
            }, 2500)"
        @endif
    >
        <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                @include('testimonies.imports.partials.status', ['import' => $import])
                <span class="text-xs text-gray-500">
                    Importé le {{ $import->created_at->format('d/m/Y à H:i') }} par {{ $import->user?->full_name ?? '—' }}
                    @if ($import->platform) · Export {{ $import->platform === 'ios' ? 'iPhone' : 'Android' }} @endif
                </span>
            </div>
            @if ($import->period_start)
                <span class="text-xs font-bold text-gray-700">Période : {{ $import->period_start->format('d/m/Y') }} → {{ $import->period_end->format('d/m/Y') }}</span>
            @endif
        </div>

        @if (in_array($import->status, ['pending', 'processing']))
            <div class="bg-sky-50 border border-sky-200 text-sky-800 rounded-3xl p-6 text-sm">
                <p class="font-bold">Analyse en cours…</p>
                <p class="mt-1 text-sky-700">La page se mettra à jour automatiquement. Si rien ne bouge, vérifiez que la file d'attente tourne (<code>php artisan queue:work</code>, inclus dans <code>composer dev</code>).</p>
            </div>
        @elseif ($import->status === 'failed')
            <div class="bg-red-50 border border-red-200 text-red-800 rounded-3xl p-6 text-sm">
                <p class="font-bold">L'import a échoué</p>
                <p class="mt-1">{{ $import->error }}</p>
            </div>
        @else
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                @foreach ([
                    ['Messages lus', $import->stat('messages_total'), 'text-gray-900'],
                    ['Nouveaux', $import->stat('messages_new'), 'text-emerald-600'],
                    ['Doublons ignorés', $import->stat('duplicates'), 'text-gray-400'],
                    ['Suggestions', $import->stat('candidates'), 'text-amber-600'],
                    ['Annonces repérées', $import->stat('announcements'), 'text-indigo-600'],
                    ['Vocaux', $import->stat('audios'), 'text-sky-600'],
                    ['Médias récupérés', $import->stat('media_found'), 'text-emerald-600'],
                    ['Médias manquants', $import->stat('media_missing'), $import->stat('media_missing') ? 'text-red-600' : 'text-gray-400'],
                ] as [$label, $value, $color])
                    <div class="bg-white border border-gray-100 rounded-3xl p-5 shadow-sm">
                        <p class="text-[10px] font-black uppercase tracking-widest text-gray-400">{{ $label }}</p>
                        <p class="mt-1 text-2xl font-black {{ $color }}">{{ $value }}</p>
                    </div>
                @endforeach
            </div>

            @if ($import->stat('media_missing') > 0)
                <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-3xl p-5 text-sm">
                    <strong>{{ $import->stat('media_missing') }} média(s) absent(s) de l'export.</strong>
                    Ils n'étaient pas téléchargés sur le téléphone, ont été supprimés, ou l'export a été fait « sans médias ».
                    Les messages restent dans le tri avec la mention « audio manquant ».
                </div>
            @endif

            @if ($import->stat('messages_new') === 0)
                <div class="bg-gray-50 border border-gray-200 text-gray-700 rounded-3xl p-5 text-sm">
                    Aucun nouveau message : tout ce fichier avait déjà été importé.
                </div>
            @endif

            <div class="flex flex-wrap gap-3">
                <a href="{{ route('testimonies.triage.index', $department) }}" class="px-6 py-3 bg-emerald-600 text-white rounded-2xl text-xs font-black shadow-lg shadow-emerald-600/20 hover:bg-emerald-700 transition-all uppercase tracking-widest">Passer au tri</a>
                <a href="{{ route('testimonies.imports.index', $department) }}" class="px-6 py-3 bg-white border border-gray-200 text-gray-700 rounded-2xl text-xs font-black hover:bg-gray-50 transition-all uppercase tracking-widest">Retour aux imports</a>
            </div>
        @endif
    </div>
</x-app-layout>
