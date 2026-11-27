<x-app-layout>
    <div x-data="{ showModal: false, showImportModal: false }" class="space-y-8">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Liste des Membres</h1>
                <p class="text-sm text-gray-600 mt-1">Gérez l'ensemble des membres de l'église, leurs rôles et leurs sites.</p>
            </div>
            <div class="flex items-center gap-3">
                <button @click="showImportModal = true" class="px-4 py-2 bg-white border border-gray-100 text-gray-700 rounded-xl text-sm font-semibold shadow-sm hover:bg-gray-50 transition-all flex items-center gap-2">
                    <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1m-4-8l-4-4m0 0l-4 4m4-4v12"/></svg>
                    Importer
                </button>
                <a href="{{ route('members.export', request()->all()) }}" class="px-4 py-2 bg-white border border-gray-100 text-gray-700 rounded-xl text-sm font-semibold shadow-sm hover:bg-gray-50 transition-all flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Exporter
                </a>
                <button @click="showModal = true" class="px-4 py-2 bg-emerald-600 text-white rounded-xl text-sm font-semibold shadow-sm hover:bg-emerald-700 transition-all flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Ajouter un membre
                </button>
            </div>
        </div>

        @if (session('status') === 'member-created')
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl relative mb-4">
                Membre ajouté avec succès !
            </div>
        @endif

        <!-- Filters -->
        <div class="bg-white p-4 rounded-xl border border-emerald-100 shadow-sm">
            <form action="{{ route('members.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                <div class="space-y-1">
                    <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Recherche</label>
                    <div class="relative">
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Nom, email..." class="w-full pl-9 pr-4 py-2 border border-gray-100 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none text-sm transition-all bg-gray-50/50">
                        <svg class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                </div>

                @if(auth()->user()->role === 'super_admin')
                <div class="space-y-1">
                    <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Site</label>
                    <select name="site_id" class="w-full px-4 py-2 border border-gray-100 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none text-sm transition-all bg-gray-50/50">
                        <option value="">Tous les sites</option>
                        @foreach($sites as $site)
                            <option value="{{ $site->id }}" {{ request('site_id') == $site->id ? 'selected' : '' }}>{{ $site->name }}</option>
                        @endforeach
                    </select>
                </div>
                @endif

                <div class="space-y-1">
                    <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Rôle</label>
                    <select name="role" class="w-full px-4 py-2 border border-gray-100 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none text-sm transition-all bg-gray-50/50">
                        <option value="">Tous les rôles</option>
                        <option value="member" {{ request('role') === 'member' ? 'selected' : '' }}>Membre</option>
                        <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Administrateur</option>
                        <option value="deacon" {{ request('role') === 'deacon' ? 'selected' : '' }}>Diacre</option>
                        <option value="pastor" {{ request('role') === 'pastor' ? 'selected' : '' }}>Pasteur</option>
                        <option value="super_admin" {{ request('role') === 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                    </select>
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-emerald-600 text-white rounded-xl text-sm font-bold shadow-md hover:bg-emerald-700 transition-all">
                        Filtrer
                    </button>
                    @if(request()->anyFilled(['search', 'site_id', 'role']))
                    <a href="{{ route('members.index') }}" class="px-4 py-2 bg-gray-100 text-gray-600 rounded-xl text-sm font-bold hover:bg-gray-200 transition-all flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Members Table -->
        <div class="bg-white rounded-xl border border-emerald-100 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/50">
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Membre</th>
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Contact</th>
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Site & Dept</th>
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Rôle</th>
                            <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($members as $member)
                        <tr class="hover:bg-emerald-50/30 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-sm">
                                        {{ substr($member->first_name, 0, 1) }}{{ substr($member->last_name, 0, 1) }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-gray-900">{{ $member->full_name }}</p>
                                        <p class="text-xs text-gray-500">{{ $member->gender === 'M' ? 'Homme' : 'Femme' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <p class="text-sm text-gray-900">{{ $member->email }}</p>
                                <p class="text-xs text-gray-500">{{ $member->phone ?? 'Aucun téléphone' }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <p class="text-sm font-medium text-gray-900">{{ $member->site->name ?? 'N/A' }}</p>
                                <div class="flex flex-wrap gap-1 mt-1">
                                    @foreach($member->departments as $dept)
                                        <span class="px-1.5 py-0.5 rounded-md bg-indigo-50 text-[10px] font-bold text-indigo-600 uppercase">{{ $dept->name }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded bg-gray-100 text-[10px] font-bold text-gray-600 uppercase">{{ $member->role }}</span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('members.show', $member) }}" class="p-2 text-gray-400 hover:text-emerald-600 transition-colors inline-block">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-gray-500">Aucun membre trouvé.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-100">
                {{ $members->links() }}
            </div>
        </div>

        <!-- Create Member Modal -->
        @include('members.partials.create-modal')

        <!-- Import Member Modal -->
        @include('members.partials.import-modal')
    </div>
</x-app-layout>
