<div x-show="showImportModal" class="fixed inset-0 z-[100] overflow-y-auto" x-cloak>
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div x-show="showImportModal" @click="showImportModal = false" class="fixed inset-0 transition-opacity bg-black/50 backdrop-blur-sm"></div>
        <div x-show="showImportModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" class="inline-block w-full max-w-lg p-8 my-8 overflow-hidden text-left align-middle transition-all transform bg-white shadow-2xl rounded-2xl">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-bold text-gray-900">Importer des membres</h3>
                <button @click="showImportModal = false" class="text-gray-400 hover:text-gray-600"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>

            <form action="{{ route('members.import-preview') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf
                <div class="space-y-4">
                    <p class="text-sm text-gray-500">Sélectionnez un fichier Excel (.xlsx, .xls) ou CSV. Le fichier doit contenir les colonnes : <span class="font-bold">nom, prenom, telephone, site</span>.</p>
                    
                    <div class="border-2 border-dashed border-gray-200 rounded-2xl p-10 text-center hover:border-emerald-500 transition-all group">
                        <input type="file" name="file" id="import_file" class="hidden" required onchange="document.getElementById('file_name').innerText = this.files[0].name">
                        <label for="import_file" class="cursor-pointer">
                            <svg class="w-12 h-12 text-gray-400 mx-auto mb-4 group-hover:text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                            <span id="file_name" class="text-sm font-bold text-gray-700">Cliquez pour choisir un fichier</span>
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-100">
                    <button type="button" @click="showImportModal = false" class="text-sm font-bold text-gray-600">Annuler</button>
                    <button type="submit" class="px-6 py-2 bg-emerald-600 text-white rounded-xl text-sm font-bold shadow-lg hover:bg-emerald-700 transition-all">Analyser le fichier</button>
                </div>
            </form>
        </div>
    </div>
</div>