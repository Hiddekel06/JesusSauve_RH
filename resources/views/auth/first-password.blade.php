<x-guest-layout>
    <x-slot name="heading">Choisissez votre mot de passe</x-slot>
    <x-slot name="intro">Bienvenue {{ Auth::user()->first_name }} ! Votre compte a été créé avec un mot de passe provisoire. Choisissez le vôtre pour continuer.</x-slot>

    @if ($errors->any())
        <div class="alert-error mb-5">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.first.update') }}" class="space-y-5">
        @csrf @method('PUT')

        <div>
            <label for="password" class="label">Nouveau mot de passe</label>
            <input id="password" type="password" name="password" required autofocus autocomplete="new-password" class="input" />
            <p class="hint">Au moins 8 caractères. Il ne doit être connu que de vous.</p>
        </div>

        <div>
            <label for="password_confirmation" class="label">Confirmez-le</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="input" />
        </div>

        <button type="submit" class="btn-primary w-full">Enregistrer et continuer</button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-6 text-center">
        @csrf
        <button type="submit" class="text-sm text-gray-500 hover:text-gray-800">Se déconnecter</button>
    </form>
</x-guest-layout>
