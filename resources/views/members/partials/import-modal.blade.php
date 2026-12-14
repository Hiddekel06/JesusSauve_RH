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
                    <p class="text-sm text-gray-600">Choisissez un fichier Excel (.xlsx, .xls) ou CSV contenant les colonnes : <span class="font-medium text-gray-900">nom, prenom, telephone, site</span>.</p>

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
