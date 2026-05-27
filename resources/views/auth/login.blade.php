<x-guest-layout>
    <div class="min-h-screen flex items-center justify-center bg-white p-4">
        <div class="w-full max-w-5xl mx-auto">
            <div class="bg-white rounded-2xl overflow-hidden shadow-2xl grid grid-cols-1 md:grid-cols-2 border border-emerald-100">
                <div class="hidden md:block relative min-h-[520px] bg-slate-50">
                    <img src="{{ asset('images/logoJS.png') }}" alt="Visuel" class="absolute inset-0 w-full h-full object-contain p-10" />
                    <div class="absolute inset-0 bg-gradient-to-br from-white/80 via-slate-50/70 to-emerald-50/70"></div>
                    <div class="relative z-10 h-full p-10 flex flex-col justify-between text-slate-800">
                        <div>
                            <p class="text-xs uppercase tracking-[0.28em] text-emerald-700">Système RH - Jésus Sauve</p>
                            <h2 class="mt-4 text-3xl font-bold leading-tight">Gérez les membres et départements en toute simplicité</h2>
                            <p class="mt-4 text-sm text-slate-600">Suivi des membres, gestion des sites et organisation des départements de l'église.</p>
                        </div>
                        <div class="text-xs text-slate-500">Version 1.0</div>
                    </div>
                </div>

                <div class="p-7 sm:p-10 md:p-12 flex flex-col justify-center">
                    <div class="text-center space-y-2 mb-7">
                        <h1 class="text-3xl font-bold text-slate-900">Connexion</h1>
                        <p class="text-slate-600">Connectez-vous à votre espace de gestion RH</p>
                    </div>

                    <x-auth-session-status class="mb-4" :status="session('status')" />

                    @if ($errors->any())
                        <div class="bg-rose-50 border border-rose-200 rounded-lg px-4 py-3 mb-4">
                            <p class="text-rose-700 text-sm font-medium">{{ $errors->first() }}</p>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login') }}" class="space-y-5">
                        @csrf

                        <div class="space-y-2">
                            <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="admin@jesussauve.org" class="w-full px-4 py-2.5 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent" />
                            <x-input-error :messages="$errors->get('email')" class="mt-1" />
                        </div>

                        <div class="space-y-2">
                            <label for="password" class="block text-sm font-medium text-slate-700">Mot de passe</label>
                            <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="********" class="w-full px-4 py-2.5 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent" />
                            <x-input-error :messages="$errors->get('password')" class="mt-1" />
                        </div>

                        <div class="flex items-center justify-between text-sm">
                            <label for="remember_me" class="inline-flex items-center gap-2 text-slate-600">
                                <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-emerald-600 shadow-sm focus:ring-emerald-500" name="remember">
                                <span>Se souvenir de moi</span>
                            </label>

                            @if (Route::has('password.request'))
                                <a class="text-emerald-700 hover:text-emerald-800 font-medium" href="{{ route('password.request') }}">
                                    Mot de passe oublié ?
                                </a>
                            @endif
                        </div>

                        <button type="submit" class="w-full px-4 py-2.5 bg-emerald-600 text-white font-semibold rounded-lg hover:bg-emerald-700 active:scale-[0.99] transition-all shadow-lg hover:shadow-xl">
                            Se connecter
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-guest-layout>
