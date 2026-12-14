<x-app-layout>
    <x-testimonies.header :department="$department" title="Imports WhatsApp" />

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Formulaire -->
        <div class="bg-white border border-gray-100 rounded-3xl p-6 shadow-sm space-y-5" x-data="{ name: '', sending: false }">
            <div>
                <h2 class="font-bold text-gray-900">Nouvel import</h2>
                <p class="text-xs text-gray-500 mt-1">Importez l'export complet de la discussion : seuls les nouveaux messages seront ajoutés, les doublons sont ignorés automatiquement.</p>
            </div>

            <form method="POST" action="{{ route('testimonies.imports.store', $department) }}" enctype="multipart/form-data" class="space-y-4" @submit="sending = true">
                @csrf
                <label class="flex flex-col items-center justify-center gap-2 p-8 border-2 border-dashed border-emerald-200 rounded-3xl bg-emerald-50/40 cursor-pointer hover:bg-emerald-50 transition-all text-center">
                    <svg class="w-10 h-10 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                    <span class="text-sm font-bold text-emerald-800" x-text="name || 'Choisir le fichier .zip'"></span>
                    <span class="text-[11px] text-emerald-700/70">.zip avec médias (ou .txt sans médias) · {{ $maxUploadMb }} Mo max</span>
                    <input type="file" name="archive" accept=".zip,.txt" required class="hidden" @change="name = $event.target.files[0]?.name">
                </label>
                <button type="submit" :disabled="sending" class="w-full px-6 py-3 bg-gray-900 text-white rounded-2xl text-xs font-black shadow-xl hover:bg-gray-800 transition-all uppercase tracking-widest disabled:opacity-50">
                    <span x-show="!sending">Importer</span>
                    <span x-show="sending" x-cloak>Envoi en cours…</span>
                </button>
            </form>

            <details class="text-xs text-gray-600 bg-gray-50 rounded-2xl p-4">
                <summary class="font-bold text-gray-800 cursor-pointer">Comment exporter la discussion ?</summary>
                <ol class="list-decimal list-inside space-y-1.5 mt-3">
                    <li>Toujours depuis <strong>le même téléphone</strong> (les noms affichés viennent de ses contacts).</li>
                    <li>Ouvrir le groupe → <strong>⋮ / nom du groupe</strong> → <strong>Plus</strong> → <strong>Exporter la discussion</strong>.</li>
                    <li>Choisir <strong>« Inclure les médias »</strong> pour récupérer les vocaux.</li>
                    <li>Envoyer le .zip sur l'ordinateur (Drive, e-mail, câble) puis l'importer ici.</li>
                </ol>
                <p class="mt-3 text-gray-500">Un vocal non téléchargé ou supprimé du téléphone n'est pas dans l'export : il sera signalé « audio manquant ». Fichier trop lourd ? <code class="bg-white px-1 rounded">php artisan temoignages:import</code></p>
            </details>
        </div>

        <!-- Historique -->
        <div class="lg:col-span-2 bg-white border border-gray-100 rounded-3xl shadow-sm overflow-hidden">
            <div class="p-6 border-b border-gray-50"><h2 class="font-bold text-gray-900">Historique</h2></div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-[10px] font-black uppercase tracking-widest text-gray-400 border-b border-gray-50">
                            <th class="px-6 py-3">Fichier</th>
                            <th class="px-6 py-3">Période</th>
                            <th class="px-6 py-3 text-right">Nouveaux</th>
                            <th class="px-6 py-3 text-right">Doublons</th>
                            <th class="px-6 py-3 text-right">Suggestions</th>
                            <th class="px-6 py-3">Statut</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse ($imports as $import)
                            <tr class="hover:bg-emerald-50/30 cursor-pointer" onclick="window.location='{{ route('testimonies.imports.show', [$department, $import]) }}'">
                                <td class="px-6 py-4">
                                    <p class="font-bold text-gray-900 truncate max-w-[220px]">{{ $import->original_name }}</p>
                                    <p class="text-[11px] text-gray-500">{{ $import->created_at->format('d/m/Y H:i') }} · {{ $import->user?->full_name }}</p>
                                </td>
                                <td class="px-6 py-4 text-xs text-gray-600 whitespace-nowrap">
                                    @if ($import->period_start)
                                        {{ $import->period_start->format('d/m/Y') }} → {{ $import->period_end->format('d/m/Y') }}
                                    @else — @endif
                                </td>
                                <td class="px-6 py-4 text-right font-bold text-gray-900">{{ $import->stat('messages_new') }}</td>
                                <td class="px-6 py-4 text-right text-gray-500">{{ $import->stat('duplicates') }}</td>
                                <td class="px-6 py-4 text-right font-bold text-amber-600">{{ $import->stat('candidates') }}</td>
                                <td class="px-6 py-4">@include('testimonies.imports.partials.status', ['import' => $import])</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-16 text-center text-gray-400">Aucun import pour le moment.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $imports->links() }}</div>
        </div>
    </div>
</x-app-layout>
