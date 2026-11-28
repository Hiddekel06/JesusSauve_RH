<x-app-layout>
    <div x-data="{ 
        showModal: false, 
        showEditModal: false,
        editingSite: { id: '', name: '', country_id: '', address: '', is_headquarters: false }
    }" class="space-y-8">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Gestion des Sites</h1>
                <p class="text-sm text-gray-600 mt-1">Gérez les différents lieux et campus de l'église.</p>
            </div>
            @if(auth()->user()->role === 'super_admin')
            <button @click="showModal = true" class="px-4 py-2 bg-emerald-600 text-white rounded-xl text-sm font-semibold shadow-sm hover:bg-emerald-700 transition-all flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Créer un site
            </button>
            @endif
        </div>

        @if (session('status') === 'site-created')
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl relative mb-4">
                Site créé avec succès !
            </div>
        @endif

        @if (session('status') === 'site-updated')
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" class="bg-blue-50 border border-blue-200 text-blue-700 px-4 py-3 rounded-xl relative mb-4">
                Site mis à jour avec succès !
            </div>
        @endif

        <!-- Sites Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($sites as $site)
            <div class="bg-white rounded-2xl border border-emerald-100 shadow-sm hover:shadow-md transition-all overflow-hidden group">
                <div class="p-6">
                    <div class="flex items-start justify-between">
                        <div class="w-16 h-16 bg-white border border-emerald-100 rounded-2xl flex items-center justify-center overflow-hidden shadow-sm p-0.5">
                            @if($site->logo_path)
                                <img src="{{ asset('storage/' . $site->logo_path) }}" class="w-full h-full object-contain scale-110" alt="Logo">
                            @else
                                <img src="{{ asset('images/LogoJS.png') }}" class="w-full h-full object-contain scale-110" alt="Logo par défaut">
                            @endif
                        </div>
                        <div class="flex gap-2">
                            @if($site->is_headquarters)
                                <span class="px-2 py-1 bg-amber-50 text-amber-700 text-[10px] font-bold uppercase rounded-md tracking-wider border border-amber-100">Siège National</span>
                            @endif
                            <button @click="
                                editingSite = { 
                                    id: '{{ $site->id }}', 
                                    name: '{{ addslashes($site->name) }}', 
                                    country_id: '{{ $site->country_id }}', 
                                    address: '{{ addslashes($site->address) }}', 
                                    is_headquarters: {{ $site->is_headquarters ? 'true' : 'false' }} 
                                }; 
                                showEditModal = true;
                            " class="p-1 text-gray-400 hover:text-blue-600 transition-colors">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </button>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <h3 class="text-lg font-bold text-gray-900">{{ $site->name }}</h3>
                        <p class="text-sm text-gray-500 flex items-center gap-1 mt-1">
                            <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            {{ $site->address ? $site->address . ', ' : '' }}{{ $site->country->name ?? 'Pays non défini' }}
                        </p>
                    </div>

                    <div class="mt-6 grid grid-cols-2 gap-4 pt-6 border-t border-gray-50">
                        <div class="text-center">
                            <p class="text-[10px] text-gray-400 uppercase font-bold tracking-widest">Membres</p>
                            <p class="text-xl font-bold text-gray-900">{{ $site->users_count }}</p>
                        </div>
                        <div class="text-center border-l border-gray-50">
                            <p class="text-[10px] text-gray-400 uppercase font-bold tracking-widest">Départements</p>
                            <p class="text-xl font-bold text-gray-900">{{ $site->departments_count }}</p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-gray-50 p-4 flex items-center justify-between border-t border-gray-100 group/btn hover:bg-emerald-600 transition-colors duration-300">
                    <a href="{{ route('sites.show', $site) }}" class="text-sm font-bold text-emerald-600 group-hover/btn:text-white transition-all flex items-center gap-1">
                        Gérer le site
                        <svg class="w-4 h-4 group-hover/btn:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Create Site Modal -->
        <div x-show="showModal" class="fixed inset-0 z-[100] overflow-y-auto" x-cloak>
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="showModal" @click="showModal = false" class="fixed inset-0 transition-opacity bg-black/50 backdrop-blur-sm"></div>
                <div x-show="showModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" class="inline-block w-full max-w-lg p-8 my-8 overflow-hidden text-left align-middle transition-all transform bg-white shadow-2xl rounded-2xl">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-xl font-bold text-gray-900">Créer un nouveau site</h3>
                        <button @click="showModal = false" class="text-gray-400 hover:text-gray-600"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>
                    <form action="{{ route('sites.store') }}" method="POST" class="space-y-6">
                        @csrf
                        <div class="space-y-4">
                            <div class="space-y-1"><label class="text-sm font-bold text-gray-700">Nom du site</label><input type="text" name="name" required class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none"></div>
                            <div class="space-y-1">
                                <label class="text-sm font-bold text-gray-700">Pays / Localisation</label>
                                <select name="country_id" required class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none">
                                    <option value="">Sélectionnez un pays</option>
                                    @foreach($countries as $country)
                                        <option value="{{ $country->id }}">{{ $country->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="space-y-1"><label class="text-sm font-bold text-gray-700">Adresse</label><input type="text" name="address" class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none"></div>
                            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="is_headquarters" value="1" class="rounded text-emerald-600 focus:ring-emerald-500 border-gray-300"><span class="text-sm font-medium text-gray-700">Définir comme siège national</span></label>
                        </div>
                        <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-100"><button type="button" @click="showModal = false" class="text-sm font-bold text-gray-600">Annuler</button><button type="submit" class="px-6 py-2 bg-emerald-600 text-white rounded-xl text-sm font-bold shadow-lg hover:bg-emerald-700 transition-all">Créer le site</button></div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Edit Site Modal -->
        <div x-show="showEditModal" class="fixed inset-0 z-[100] overflow-y-auto" x-cloak>
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="showEditModal" @click="showEditModal = false" class="fixed inset-0 transition-opacity bg-black/50 backdrop-blur-sm"></div>
                <div x-show="showEditModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" class="inline-block w-full max-w-lg p-8 my-8 overflow-hidden text-left align-middle transition-all transform bg-white shadow-2xl rounded-2xl">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-xl font-bold text-gray-900">Modifier le site</h3>
                        <button @click="showEditModal = false" class="text-gray-400 hover:text-gray-600"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>
                    <form :action="'/sites/' + editingSite.id" method="POST" enctype="multipart/form-data" class="space-y-6">
                        @csrf
                        @method('PUT')
                        <div class="space-y-4">
                            <div class="space-y-1">
                                <label class="text-sm font-bold text-gray-700">Logo du site</label>
                                <input type="file" name="logo" class="w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 transition-all">
                            </div>
                            <div class="space-y-1"><label class="text-sm font-bold text-gray-700">Nom du site</label><input type="text" name="name" x-model="editingSite.name" required class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none"></div>
                            <div class="space-y-1">
                                <label class="text-sm font-bold text-gray-700">Pays / Localisation</label>
                                <select name="country_id" x-model="editingSite.country_id" required class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none">
                                    @foreach($countries as $country)
                                        <option value="{{ $country->id }}">{{ $country->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="space-y-1"><label class="text-sm font-bold text-gray-700">Adresse</label><input type="text" name="address" x-model="editingSite.address" class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none"></div>
                            <label class="flex items-center gap-2 cursor-pointer"><input type="checkbox" name="is_headquarters" x-model="editingSite.is_headquarters" value="1" class="rounded text-emerald-600 focus:ring-emerald-500 border-gray-300"><span class="text-sm font-medium text-gray-700">Définir comme siège national</span></label>
                        </div>
                        <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-100"><button type="button" @click="showEditModal = false" class="text-sm font-bold text-gray-600">Annuler</button><button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-xl text-sm font-bold shadow-lg hover:bg-blue-700 transition-all">Mettre à jour</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
