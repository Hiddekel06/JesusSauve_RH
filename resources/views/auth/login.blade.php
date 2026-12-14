<x-guest-layout>
    <x-slot name="heading">Connexion</x-slot>
    <x-slot name="intro">Connectez-vous à votre espace Jésus Sauve RH.</x-slot>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    @if ($errors->any())
        <div class="alert-error mb-5">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="label">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="nom@exemple.org" class="input" />
        </div>

        <div>
            <div class="mb-1.5 flex items-center justify-between">
                <label for="password" class="text-sm font-medium text-gray-700">Mot de passe</label>
                @if (Route::has('password.request'))
                    <a class="text-sm link" href="{{ route('password.request') }}">Mot de passe oublié ?</a>
                @endif
            </div>
            <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••" class="input" />
        </div>

        <label for="remember_me" class="inline-flex items-center gap-2 text-sm text-gray-600">
            <input id="remember_me" type="checkbox" class="checkbox" name="remember">
            <span>Se souvenir de moi</span>
        </label>

        <button type="submit" class="btn-primary w-full py-2.5">Se connecter</button>
    </form>
</x-guest-layout>
