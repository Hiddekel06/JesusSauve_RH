<div x-show="showImportModal" class="fixed inset-0 z-[100] overflow-y-auto" x-cloak>
    <div class="flex min-h-screen items-end justify-center px-4 pb-6 pt-10 sm:items-center">
        <div x-show="showImportModal" x-transition.opacity @click="showImportModal = false" class="fixed inset-0 bg-gray-900/40 backdrop-blur-[2px]"></div>
        <div x-show="showImportModal"
             x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             class="relative w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200/80 bg-white text-left shadow-pop">
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                <h3 class="text-base font-semibold text-gray-900">Importer des membres</h3>
                <button type="button" @click="showImportModal = false" class="btn-ghost btn-icon" aria-label="Fermer">
                    <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('members.import-preview') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="space-y-4 px-6 py-5">
                    <a href="{{ route('members.import-template') }}" class="flex items-center gap-4 rounded-xl border border-gray-200 bg-gray-50/70 p-4 transition-colors hover:border-gray-300 hover:bg-gray-50">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-800 text-white">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 01-1.125-1.125M3.375 19.5h7.5c.621 0 1.125-.504 1.125-1.125m-9.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m18.375 2.625V5.625m0 12.75c0 .621-.504 1.125-1.125 1.125m1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125m0 3.75h-7.5A1.125 1.125 0 0112 18.375m9.75-12.75c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125m19.5 0v1.5c0 .621-.504 1.125-1.125 1.125M2.25 5.625v1.5c0 .621.504 1.125 1.125 1.125m0 0h17.25m-17.25 0h7.5c.621 0 1.125.504 1.125 1.125M3.375 8.25c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125m17.25-3.75h-7.5c-.621 0-1.125.504-1.125 1.125m8.625-1.125c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125m-17.25 0h7.5m-7.5 0c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125M12 10.875v-1.5m0 1.5c0 .621-.504 1.125-1.125 1.125M12 10.875c0 .621.504 1.125 1.125 1.125m-2.25 0c.621 0 1.125.504 1.125 1.125M13.125 12h7.5m-7.5 0c-.621 0-1.125.504-1.125 1.125M20.625 12c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125m-17.25 0h7.5M12 14.625v-1.5m0 1.5c0 .621-.504 1.125-1.125 1.125M12 14.625c0 .621.504 1.125 1.125 1.125m-2.25 0c.621 0 1.125.504 1.125 1.125m0 1.5v-1.5m0 0c0-.621.504-1.125 1.125-1.125m0 0h7.5"/></svg>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-medium text-gray-900">Télécharger le modèle Excel</span>
                            <span class="block text-xs text-gray-500">Colonnes prêtes, listes déroulantes des sites et mode d'emploi.</span>
                        </span>
                        <svg class="h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                    </a>

                    <p class="text-sm text-gray-600">Puis choisissez le fichier rempli (.xlsx, .xls ou .csv). Colonnes lues : <span class="font-medium text-gray-900">prénom, nom, email, téléphone, genre, site</span>.</p>

                    <label for="import_file" class="group block cursor-pointer rounded-xl border-2 border-dashed border-gray-200 p-8 text-center transition-colors hover:border-brand-400 hover:bg-gray-50/60">
                        <input type="file" name="file" id="import_file" class="hidden" required onchange="document.getElementById('file_name').innerText = this.files[0].name">
                        <svg class="mx-auto mb-3 h-10 w-10 text-gray-300 transition-colors group-hover:text-brand-500" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
                        <span id="file_name" class="text-sm font-medium text-gray-700">Cliquez pour choisir un fichier</span>
                        <span class="mt-1 block text-xs text-gray-400">Rien n'est enregistré avant votre confirmation.</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-gray-100 bg-gray-50/60 px-6 py-4">
                    <button type="button" @click="showImportModal = false" class="btn-ghost">Annuler</button>
                    <button type="submit" class="btn-primary">Analyser le fichier</button>
                </div>
            </form>
        </div>
    </div>
</div>
