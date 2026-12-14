<x-app-layout title="Rapport d'import">
    <x-testimonies.header :department="$department" title="Rapport d'import" :subtitle="$import->original_name" />

    <div class="space-y-6"
        @if (in_array($import->status, ['pending', 'processing']))
            x-data x-init="const t = setInterval(async () => {
                const r = await fetch('{{ route('testimonies.imports.status', [$department, $import]) }}', { headers: { Accept: 'application/json' } });
                if ((await r.json()).done) { clearInterval(t); window.location.reload(); }
            }, 2500)"
        @endif
    >
        <div class="card flex flex-wrap items-center justify-between gap-4 p-5">
            <div class="flex flex-wrap items-center gap-3">
                @include('testimonies.imports.partials.status', ['import' => $import])
                <span class="text-sm text-gray-500">
                    Importé le {{ $import->created_at->format('d/m/Y à H:i') }} par {{ $import->user?->full_name ?? '—' }}
                    @if ($import->platform) · Export {{ $import->platform === 'ios' ? 'iPhone' : 'Android' }} @endif
                </span>
            </div>
            @if ($import->period_start)
                <span class="text-sm text-gray-700">Période : <span class="font-medium text-gray-900">{{ $import->period_start->format('d/m/Y') }} → {{ $import->period_end->format('d/m/Y') }}</span></span>
            @endif
        </div>

        @if (in_array($import->status, ['pending', 'processing']))
            <div class="alert-info">
                <svg class="mt-0.5 h-4 w-4 shrink-0 animate-spin text-gray-400" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                <div>
                    <p class="font-medium text-gray-900">Analyse en cours…</p>
                    <p class="mt-1">La page se mettra à jour automatiquement. Si rien ne bouge, vérifiez que la file d'attente tourne (<code>php artisan queue:work</code>, inclus dans <code>composer dev</code>).</p>
                </div>
            </div>
        @elseif ($import->status === 'failed')
            <div class="alert-error">
                <div>
                    <p class="font-medium">L'import a échoué</p>
                    <p class="mt-1">{{ $import->error }}</p>
                </div>
            </div>
        @else
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                @foreach ([
                    ['Messages lus', $import->stat('messages_total'), ''],
                    ['Nouveaux', $import->stat('messages_new'), ''],
                    ['Doublons ignorés', $import->stat('duplicates'), 'text-gray-400'],
                    ['Suggestions', $import->stat('candidates'), $import->stat('candidates') ? 'text-amber-600' : ''],
                    ['Annonces repérées', $import->stat('announcements'), ''],
                    ['Vocaux', $import->stat('audios'), ''],
                    ['Médias récupérés', $import->stat('media_found'), ''],
                    ['Médias manquants', $import->stat('media_missing'), $import->stat('media_missing') ? 'text-red-600' : 'text-gray-400'],
                ] as [$label, $value, $color])
                    <div class="stat">
                        <p class="stat-label">{{ $label }}</p>
                        <p class="stat-value {{ $color }}">{{ $value }}</p>
                    </div>
                @endforeach
            </div>

            @if ($import->stat('media_missing') > 0)
                <div class="alert-warning">
                    <p><strong class="font-medium">{{ $import->stat('media_missing') }} média(s) absent(s) de l'export.</strong>
                    Ils n'étaient pas téléchargés sur le téléphone, ont été supprimés, ou l'export a été fait « sans médias ».
                    Les messages restent dans le tri avec la mention « audio manquant ».</p>
                </div>
            @endif

            @if ($import->stat('messages_new') === 0)
                <div class="alert-info">
                    Aucun nouveau message : tout ce fichier avait déjà été importé.
                </div>
            @endif

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('testimonies.triage.index', $department) }}" class="btn-primary">Passer au tri</a>
                <a href="{{ route('testimonies.imports.index', $department) }}" class="btn-secondary">Retour aux imports</a>
            </div>
        @endif
    </div>
</x-app-layout>
