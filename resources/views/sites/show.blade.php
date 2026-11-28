<x-app-layout>
    <div x-data="{ showDeptModal: false }" class="space-y-8">
        <!-- Breadcrumbs / Back -->
        <a href="{{ route('sites.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-emerald-600 hover:text-emerald-700 transition-all">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7 7-7"/></svg>
            Retour aux sites
        </a>

        <!-- Site Header -->
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-4 text-left">
                <div class="w-24 h-24 bg-white border border-emerald-100 rounded-3xl flex items-center justify-center shadow-xl overflow-hidden p-1">
                    @if($site->logo_path)
                        <img src="{{ asset('storage/' . $site->logo_path) }}" class="w-full h-full object-contain scale-110" alt="Logo">
                    @else
                        <img src="{{ asset('images/LogoJS.png') }}" class="w-full h-full object-contain scale-110" alt="Logo par défaut">
                    @endif
                </div>
                <div class="text-left">
                    <h1 class="text-3xl font-bold text-gray-900">{{ $site->name }}</h1>
                    <p class="text-sm text-gray-500">{{ $site->address }}, {{ $site->country->name ?? 'Pays non défini' }}</p>
                </div>
            </div>
            @if(auth()->user()->role === 'super_admin' || auth()->user()->site_id == $site->id)
            <button @click="showDeptModal = true" class="px-4 py-2 bg-emerald-600 text-white rounded-xl text-sm font-semibold shadow-sm hover:bg-emerald-700 transition-all flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Nouveau département
            </button>
            @endif
        </div>

        @if (session('status') === 'department-created')
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl relative">
                Département ajouté avec succès !
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Departments List -->
            <div class="lg:col-span-2 space-y-6 text-left">
                <h3 class="text-xl font-bold text-gray-900">Départements opérationnels</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @forelse($site->departments as $dept)
                    <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm hover:border-emerald-200 transition-all group">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-10 h-10 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center font-bold">
                                {{ substr($dept->name, 0, 1) }}
                            </div>
                            <div class="flex flex-col items-end">
                                <span class="text-[9px] font-black text-gray-400 uppercase tracking-widest">{{ $dept->users_count }} membres</span>
                                @if($dept->type)
                                    <span class="mt-1 px-2 py-0.5 bg-indigo-50 text-indigo-600 text-[8px] font-black uppercase rounded tracking-tighter">{{ $dept->type->name }}</span>
                                @endif
                            </div>
                        </div>
                        <h4 class="font-bold text-gray-900">{{ $dept->name }}</h4>
                        <p class="text-xs text-gray-500 mt-2 line-clamp-2">{{ $dept->description ?? 'Aucune description fournie.' }}</p>
                        
                        <!-- Common & Specific Features Indicator -->
                        <div class="mt-4 pt-4 border-t border-gray-50 flex items-center justify-between">
                            <div class="flex gap-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-400" title="Suivi des membres (Commun)"></span>
                                <span class="w-2 h-2 rounded-full bg-blue-400" title="Présences (Commun)"></span>
                                @if($dept->type)
                                    @foreach($dept->type->features as $feature)
                                        <span class="w-2 h-2 rounded-full bg-indigo-400" title="Module {{ $feature }} (Spécifique)"></span>
                                    @endforeach
                                @endif
                            </div>
                            
                            @if($dept->type && $dept->type->slug === 'intercession')
                            <a href="{{ route('intercession.index', $dept) }}" class="text-[10px] font-black text-emerald-600 hover:text-emerald-700 uppercase tracking-widest flex items-center gap-1 transition-all">
                                Ouvrir le module
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                            @endif

                            @if($dept->hasFeature(config('testimonies.feature')))
                                @can('testimonies.access', $dept)
                                <a href="{{ route('testimonies.dashboard', $dept) }}" class="text-[10px] font-black text-emerald-600 hover:text-emerald-700 uppercase tracking-widest flex items-center gap-1 transition-all">
                                    Témoignages
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                                @endcan
                            @endif
                        </div>
                    </div>
                    @empty
                    <div class="col-span-2 bg-gray-50 rounded-2xl p-12 text-center border-2 border-dashed border-gray-200">
                        <p class="text-gray-500 font-medium">Aucun département pour le moment.</p>
                    </div>
                    @endforelse
                </div>
            </div>

            <!-- Site Stats Sidebar -->
            <div class="space-y-6 text-left">
                <div class="bg-white p-6 rounded-2xl border border-emerald-100 shadow-sm">
                    <h3 class="font-bold text-gray-900 mb-4">Aperçu du site</h3>
                    <div class="space-y-4">
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl">
                            <span class="text-sm text-gray-500">Total Membres</span>
                            <span class="font-bold text-gray-900">{{ $site->users_count }}</span>
                        </div>
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl">
                            <span class="text-sm text-gray-500">Départements</span>
                            <span class="font-bold text-gray-900">{{ $site->departments->count() }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create Department Modal -->
        <div x-show="showDeptModal" class="fixed inset-0 z-[100] overflow-y-auto" x-cloak>
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="showDeptModal" @click="showDeptModal = false" class="fixed inset-0 transition-opacity bg-black/50 backdrop-blur-sm"></div>

                <div x-show="showDeptModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" class="inline-block w-full max-w-lg p-8 my-8 overflow-hidden text-left align-middle transition-all transform bg-white shadow-2xl rounded-2xl">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-xl font-bold text-gray-900">Nouveau département</h3>
                        <button @click="showDeptModal = false" class="text-gray-400 hover:text-gray-600"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>

                    <form action="{{ route('departments.store') }}" method="POST" class="space-y-6 text-left">
                        @csrf
                        <input type="hidden" name="site_id" value="{{ $site->id }}">
                        
                        <div class="space-y-4">
                            <div class="space-y-1">
                                <label for="dept_name" class="text-sm font-bold text-gray-700">Nom du département</label>
                                <input type="text" name="name" id="dept_name" required placeholder="ex: Louange, Accueil..." class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none transition-all">
                            </div>

                            <div class="space-y-1">
                                <label for="dept_type" class="text-sm font-bold text-gray-700">Type de département</label>
                                <select name="department_type_id" id="dept_type" class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none transition-all">
                                    <option value="">Sélectionnez un type (optionnel)</option>
                                    @foreach($departmentTypes as $type)
                                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                                    @endforeach
                                </select>
                                <p class="text-[10px] text-gray-400 mt-1 uppercase font-bold italic">Le type active des fonctionnalités spécifiques (ex: instruments pour Louange).</p>
                            </div>

                            <div class="space-y-1">
                                <label for="description" class="text-sm font-bold text-gray-700">Description / Objectif</label>
                                <textarea name="description" id="description" rows="3" class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none transition-all"></textarea>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-100">
                            <button type="button" @click="showDeptModal = false" class="text-sm font-bold text-gray-600">Annuler</button>
                            <button type="submit" class="px-6 py-2 bg-emerald-600 text-white rounded-xl text-sm font-bold shadow-lg hover:bg-emerald-700 transition-all">Créer le département</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
