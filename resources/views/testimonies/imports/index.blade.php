<x-app-layout title="Imports WhatsApp">
    <x-testimonies.header :department="$department" title="Imports WhatsApp" />

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Formulaire --}}
        <div class="card h-fit" x-data="{ name: '', sending: false }">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Nouvel import</h2>
                    <p class="card-subtitle">Importez l'export complet de la discussion : seuls les nouveaux messages seront ajoutés, les doublons sont ignorés automatiquement.</p>
                </div>
            </div>

            <div class="card-body space-y-4">
                <form method="POST" action="{{ route('testimonies.imports.store', $department) }}" enctype="multipart/form-data" class="space-y-4" @submit="sending = true">
                    @csrf
                    <label class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-gray-300 bg-gray-50/60 p-8 text-center transition-colors hover:border-brand-300 hover:bg-brand-50/30">
                        <svg class="h-8 w-8 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0l3 3m-3-3l-3 3M6.75 19.5a4.5 4.5 0 01-1.41-8.775 5.25 5.25 0 0110.233-2.33 3 3 0 013.758 3.848A3.752 3.752 0 0118 19.5H6.75z"/></svg>
                        <span class="text-sm font-medium text-gray-900" x-text="name || 'Choisir le fichier .zip'"></span>
                        <span class="text-xs text-gray-500">.zip avec médias (ou .txt sans médias) · {{ $maxUploadMb }} Mo max</span>
                        <input type="file" name="archive" accept=".zip,.txt" required class="hidden" @change="name = $event.target.files[0]?.name">
                    </label>
                    <button type="submit" :disabled="sending" class="btn-primary w-full">
                        <span x-show="!sending">Importer</span>
                        <span x-show="sending" x-cloak>Envoi en cours…</span>
                    </button>
                </form>

                <details class="rounded-lg bg-gray-50 p-4 text-sm text-gray-600">
                    <summary class="cursor-pointer font-medium text-gray-800">Comment exporter la discussion ?</summary>
                    <ol class="mt-3 list-inside list-decimal space-y-1.5">
                        <li>Toujours depuis <strong class="font-medium text-gray-900">le même téléphone</strong> (les noms affichés viennent de ses contacts).</li>
                        <li>Ouvrir le groupe → <strong class="font-medium text-gray-900">⋮ / nom du groupe</strong> → <strong class="font-medium text-gray-900">Plus</strong> → <strong class="font-medium text-gray-900">Exporter la discussion</strong>.</li>
                        <li>Choisir <strong class="font-medium text-gray-900">« Inclure les médias »</strong> pour récupérer les vocaux.</li>
                        <li>Envoyer le .zip sur l'ordinateur (Drive, e-mail, câble) puis l'importer ici.</li>
                    </ol>
                    <p class="mt-3 text-xs text-gray-500">Un vocal non téléchargé ou supprimé du téléphone n'est pas dans l'export : il sera signalé « audio manquant ». Fichier trop lourd ? <code class="rounded bg-white px-1">php artisan temoignages:import</code></p>
                </details>
            </div>
        </div>

        {{-- Historique --}}
        <div class="card overflow-hidden lg:col-span-2">
            <div class="card-header"><h2 class="card-title">Historique</h2></div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Fichier</th>
                            <th>Période</th>
                            <th class="text-right">Nouveaux</th>
                            <th class="text-right">Doublons</th>
                            <th class="text-right">Suggestions</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($imports as $import)
                            <tr class="cursor-pointer" onclick="window.location='{{ route('testimonies.imports.show', [$department, $import]) }}'">
                                <td>
                                    <a href="{{ route('testimonies.imports.show', [$department, $import]) }}" class="block max-w-[220px] truncate font-medium text-gray-900 hover:text-brand-700">{{ $import->original_name }}</a>
                                    <p class="text-xs text-gray-500">{{ $import->created_at->format('d/m/Y H:i') }} · {{ $import->user?->full_name }}</p>
                                </td>
                                <td class="whitespace-nowrap text-xs text-gray-600">
                                    @if ($import->period_start)
                                        {{ $import->period_start->format('d/m/Y') }} → {{ $import->period_end->format('d/m/Y') }}
                                    @else — @endif
                                </td>
                                <td class="text-right font-medium text-gray-900">{{ $import->stat('messages_new') }}</td>
                                <td class="text-right text-gray-500">{{ $import->stat('duplicates') }}</td>
                                <td class="text-right font-medium {{ $import->stat('candidates') ? 'text-amber-600' : 'text-gray-400' }}">{{ $import->stat('candidates') }}</td>
                                <td>@include('testimonies.imports.partials.status', ['import' => $import])</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty">Aucun import pour le moment.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($imports->hasPages())
                <div class="card-footer">{{ $imports->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
