<div x-show="showModal" class="fixed inset-0 z-[100] overflow-y-auto" x-cloak>
    <div class="flex min-h-screen items-end justify-center px-4 pb-6 pt-10 sm:items-center">
        <div x-show="showModal" x-transition.opacity @click="showModal = false" class="fixed inset-0 bg-gray-900/40 backdrop-blur-[2px]"></div>
        <div x-show="showModal"
             x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             class="relative w-full max-w-2xl overflow-hidden rounded-2xl border border-gray-200/80 bg-white text-left shadow-pop">
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">Ajouter un membre</h3>
                    <p class="mt-0.5 text-sm text-gray-500">Le membre pourra se connecter avec son email et le mot de passe indiqué.</p>
                </div>
                <button type="button" @click="showModal = false" class="btn-ghost btn-icon" aria-label="Fermer">
                    <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form action="{{ route('members.store') }}" method="POST">
                @csrf
                <div class="grid grid-cols-1 gap-5 px-6 py-5 md:grid-cols-2">
                    <div><label class="label">Prénom</label><input type="text" name="first_name" required class="input"></div>
                    <div><label class="label">Nom</label><input type="text" name="last_name" required class="input"></div>
                    <div><label class="label">Email</label><input type="email" name="email" required class="input"></div>
                    <div><label class="label">Téléphone</label><input type="text" name="phone" class="input"></div>
                    <div><label class="label">Genre</label><select name="gender" required class="input"><option value="M">Homme</option><option value="F">Femme</option></select></div>
                    @if(Auth::user()->hasChurchScope())
                    <div>
                        <label class="label">Site</label>
                        <select name="site_id" required class="input">
                            @foreach($sites as $site)
                                <option value="{{ $site->id }}" {{ Auth::user()->site_id == $site->id ? 'selected' : '' }}>{{ $site->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    <div>
                        <label class="label">Rôle</label>
                        @if(Auth::user()->assignableRoles())
                            <select name="role" required class="input">
                                @foreach(Auth::user()->assignableRoles() as $value => $label)
                                    <option value="{{ $value }}" @selected($value === 'member')>{{ $label }}</option>
                                @endforeach
                            </select>
                        @else
                            <p class="input bg-gray-50 text-gray-600">Membre</p>
                        @endif
                    </div>
                    <div>
                        <label class="label">Mot de passe provisoire</label>
                        <input type="text" name="password" required minlength="8" autocomplete="off" class="input" placeholder="Au moins 8 caractères">
                        <p class="hint">Communiquez-le au membre : il devra choisir le sien à sa première connexion.</p>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-gray-100 bg-gray-50/60 px-6 py-4">
                    <button type="button" @click="showModal = false" class="btn-ghost">Annuler</button>
                    <button type="submit" class="btn-primary">Enregistrer le membre</button>
                </div>
            </form>
        </div>
    </div>
</div>
