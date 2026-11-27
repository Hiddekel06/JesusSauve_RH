<div x-show="showModal" class="fixed inset-0 z-[100] overflow-y-auto" x-cloak>
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div x-show="showModal" @click="showModal = false" class="fixed inset-0 transition-opacity bg-black/50 backdrop-blur-sm"></div>
        <div x-show="showModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" class="inline-block w-full max-w-2xl p-8 my-8 overflow-hidden text-left align-middle transition-all transform bg-white shadow-2xl rounded-2xl">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-xl font-bold text-gray-900">Ajouter un nouveau membre</h3>
                <button @click="showModal = false" class="text-gray-400 hover:text-gray-600 transition-colors"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>
            <form action="{{ route('members.store') }}" method="POST" class="space-y-6">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-1"><label class="text-sm font-bold text-gray-700">Prénom</label><input type="text" name="first_name" required class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none"></div>
                    <div class="space-y-1"><label class="text-sm font-bold text-gray-700">Nom</label><input type="text" name="last_name" required class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none"></div>
                    <div class="space-y-1"><label class="text-sm font-bold text-gray-700">Email</label><input type="email" name="email" required class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none"></div>
                    <div class="space-y-1"><label class="text-sm font-bold text-gray-700">Téléphone</label><input type="text" name="phone" class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none"></div>
                    <div class="space-y-1"><label class="text-sm font-bold text-gray-700">Genre</label><select name="gender" required class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none"><option value="M">Homme</option><option value="F">Femme</option></select></div>
                    <div class="space-y-1" {{ Auth::user()->role !== 'super_admin' ? 'style=display:none' : '' }}>
                        <label class="text-sm font-bold text-gray-700">Site</label>
                        <select name="site_id" required class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none">
                            @foreach($sites as $site)
                                <option value="{{ $site->id }}" {{ Auth::user()->site_id == $site->id ? 'selected' : '' }}>{{ $site->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1"><label class="text-sm font-bold text-gray-700">Rôle</label><select name="role" required class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none"><option value="member">Membre</option><option value="responsible">Responsable</option><option value="admin">Administrateur</option>@if(Auth::user()->role === 'super_admin')<option value="super_admin">Super Admin</option>@endif<option value="deacon">Diacre</option><option value="pastor">Pasteur</option></select></div>
                    <div class="space-y-1"><label class="text-sm font-bold text-gray-700">Mot de passe par défaut</label><input type="password" name="password" required value="password" class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-emerald-500 outline-none"></div>
                </div>
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100"><button type="button" @click="showModal = false" class="px-6 py-2 text-sm font-bold text-gray-600 hover:text-gray-800 transition-all">Annuler</button><button type="submit" class="px-6 py-2 bg-emerald-600 text-white rounded-xl text-sm font-bold shadow-lg hover:bg-emerald-700 transition-all">Enregistrer le membre</button></div>
            </form>
        </div>
    </div>
</div>