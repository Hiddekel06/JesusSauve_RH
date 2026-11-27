<x-app-layout>
    <div class="max-w-5xl mx-auto space-y-8">
        <!-- Breadcrumbs -->
        <a href="{{ route('members.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-amber-600 hover:text-amber-700 transition-all">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7 7-7"/></svg>
            Retour à la liste
        </a>

        @if (session('status') === 'member-updated')
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" class="bg-amber-50 border border-amber-200 text-amber-700 px-4 py-3 rounded-2xl relative mb-4 text-sm font-medium">
                Profil mis à jour avec succès.
            </div>
        @endif

        <!-- Member Header Card -->
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="h-32 bg-gradient-to-r from-yellow-400/10 to-transparent"></div>
            <div class="px-8 pb-8">
                <div class="relative flex items-end gap-6 -mt-12">
                    <div class="w-32 h-32 rounded-3xl bg-white border-4 border-white shadow-xl flex items-center justify-center text-4xl font-black text-amber-500 overflow-hidden">
                        {{ substr($member->first_name, 0, 1) }}{{ substr($member->last_name, 0, 1) }}
                    </div>
                    <div class="pb-2 flex-1">
                        <div class="flex items-center gap-3">
                            <h1 class="text-3xl font-black text-gray-900">{{ $member->full_name }}</h1>
                            <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest {{ $member->role !== 'member' ? 'bg-yellow-100 text-yellow-800 border border-yellow-200' : 'bg-gray-100 text-gray-600 border border-gray-200' }}">
                                {{ $member->role === 'member' ? 'Fidèle' : str_replace('_', ' ', $member->role) }}
                            </span>
                        </div>
                        <p class="text-gray-500 font-medium mt-1">{{ $member->email }} • {{ $member->site->name ?? 'Sans site' }}</p>
                    </div>
                </div>
            </div>
        </div>

        <form action="{{ route('members.update', $member) }}" method="POST" class="grid grid-cols-1 lg:grid-cols-3 gap-8 pb-20">
            @csrf
            @method('PUT')

            <!-- Left Column: Primary Info -->
            <div class="lg:col-span-2 space-y-8">
                <!-- Identity Card -->
                <div class="bg-white p-8 rounded-3xl border border-gray-100 shadow-sm space-y-6">
                    <h3 class="text-lg font-black text-gray-900 flex items-center gap-2">
                        <svg class="w-5 h-5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        Identité & Contact
                    </h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-1">
                            <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Prénom</label>
                            <input type="text" name="first_name" value="{{ old('first_name', $member->first_name) }}" required class="w-full px-4 py-2.5 border border-gray-100 rounded-xl focus:ring-2 focus:ring-yellow-400 outline-none transition-all bg-gray-50/30">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Nom</label>
                            <input type="text" name="last_name" value="{{ old('last_name', $member->last_name) }}" required class="w-full px-4 py-2.5 border border-gray-100 rounded-xl focus:ring-2 focus:ring-yellow-400 outline-none transition-all bg-gray-50/30">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Email</label>
                            <input type="email" name="email" value="{{ old('email', $member->email) }}" required class="w-full px-4 py-2.5 border border-gray-100 rounded-xl focus:ring-2 focus:ring-yellow-400 outline-none transition-all bg-gray-50/30">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Téléphone</label>
                            <input type="text" name="phone" value="{{ old('phone', $member->phone) }}" class="w-full px-4 py-2.5 border border-gray-100 rounded-xl focus:ring-2 focus:ring-yellow-400 outline-none transition-all bg-gray-50/30">
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Genre</label>
                            <select name="gender" required class="w-full px-4 py-2.5 border border-gray-100 rounded-xl focus:ring-2 focus:ring-yellow-400 outline-none transition-all bg-gray-50/30 font-medium">
                                <option value="M" {{ $member->gender === 'M' ? 'selected' : '' }}>Homme</option>
                                <option value="F" {{ $member->gender === 'F' ? 'selected' : '' }}>Femme</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Engagement Card -->
                <div class="bg-white p-8 rounded-3xl border border-gray-100 shadow-sm space-y-6">
                    <h3 class="text-lg font-black text-gray-900 flex items-center gap-2">
                        <svg class="w-5 h-5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                        Service & Départements
                    </h3>
                    
                    <p class="text-sm text-gray-500 font-medium">Sélectionnez les départements auxquels ce membre participe activement dans son site actuel.</p>
                    
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @forelse($departments as $dept)
                        <label class="relative flex items-center gap-3 p-4 border border-gray-100 rounded-2xl cursor-pointer hover:bg-gray-50 transition-all has-[:checked]:bg-yellow-50/50 has-[:checked]:border-yellow-200 group">
                            <input type="checkbox" name="departments[]" value="{{ $dept->id }}" 
                                {{ $member->departments->contains($dept->id) ? 'checked' : '' }}
                                class="w-5 h-5 rounded border-gray-300 text-amber-500 focus:ring-yellow-400 transition-all">
                            <span class="text-sm font-bold text-gray-700 group-hover:text-amber-700">{{ $dept->name }}</span>
                        </label>
                        @empty
                        <div class="col-span-full py-4 text-center text-gray-400 text-sm font-medium border-2 border-dashed border-gray-100 rounded-2xl">
                            Aucun département disponible pour ce site.
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Right Column: Admin & Status -->
            <div class="space-y-8">
                <!-- Administrative Card -->
                <div class="bg-white p-8 rounded-3xl border border-gray-100 shadow-sm space-y-6">
                    <h3 class="text-lg font-black text-gray-900">Administration</h3>
                    
                    <div class="space-y-4">
                        <div class="space-y-1">
                            <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Rôle Système</label>
                            <select name="role" required class="w-full px-4 py-2.5 border border-gray-100 rounded-xl focus:ring-2 focus:ring-yellow-400 outline-none transition-all bg-gray-50/30 font-bold">
                                <option value="member" {{ $member->role === 'member' ? 'selected' : '' }}>Fidèle</option>
                                <option value="responsible" {{ $member->role === 'responsible' ? 'selected' : '' }}>Responsable</option>
                                <option value="admin" {{ $member->role === 'admin' ? 'selected' : '' }}>Administrateur</option>
                                @if(Auth::user()->role === 'super_admin')
                                    <option value="super_admin" {{ $member->role === 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                                @endif
                                <option value="deacon" {{ $member->role === 'deacon' ? 'selected' : '' }}>Diacre</option>
                                <option value="pastor" {{ $member->role === 'pastor' ? 'selected' : '' }}>Pasteur</option>
                            </select>
                        </div>

                        <div class="space-y-1" {{ Auth::user()->role !== 'super_admin' ? 'style=display:none' : '' }}>
                            <label class="text-[10px] font-black uppercase text-gray-400 tracking-widest ml-1">Site de rattachement</label>
                            <select name="site_id" required class="w-full px-4 py-2.5 border border-gray-100 rounded-xl focus:ring-2 focus:ring-yellow-400 outline-none transition-all bg-gray-50/30 font-bold">
                                @foreach($sites as $site)
                                    <option value="{{ $site->id }}" {{ $member->site_id == $site->id ? 'selected' : '' }}>{{ $site->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="pt-6">
                        <button type="submit" class="w-full py-4 bg-yellow-400 text-black rounded-2xl text-sm font-black shadow-lg shadow-yellow-100 hover:bg-yellow-500 transition-all uppercase tracking-widest">
                            Enregistrer
                        </button>
                    </div>
                </div>

                <!-- Info Card -->
                <div class="bg-gray-900 p-8 rounded-3xl text-white space-y-4">
                    <h3 class="text-sm font-black uppercase tracking-widest text-yellow-400">Statut du compte</h3>
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-gray-400 font-medium">Inscrit le</span>
                        <span class="text-xs font-bold">{{ $member->created_at->format('d/m/Y') }}</span>
                    </div>
                    <div class="flex items-center justify-between border-t border-white/10 pt-4">
                        <span class="text-xs text-gray-400 font-medium">Email vérifié</span>
                        <span class="text-xs font-bold text-yellow-400">{{ $member->email_verified_at ? 'OUI' : 'NON' }}</span>
                    </div>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
