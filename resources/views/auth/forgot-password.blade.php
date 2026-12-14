<x-guest-layout>
    <x-slot name="heading">Mot de passe oublié</x-slot>
    <x-slot name="intro">Indiquez votre adresse email : nous vous enverrons un lien pour choisir un nouveau mot de passe.</x-slot>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <x-primary-button class="w-full py-2.5">Envoyer le lien</x-primary-button>

        <p class="text-center text-sm text-gray-500">
            <a class="link" href="{{ route('login') }}">Retour à la connexion</a>
        </p>
    </form>
</x-guest-layout>
