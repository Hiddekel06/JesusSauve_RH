<x-guest-layout>
    <x-slot name="heading">Confirmation</x-slot>
    <x-slot name="intro">Cette zone est protégée. Confirmez votre mot de passe pour continuer.</x-slot>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="password" value="Mot de passe" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <x-primary-button class="w-full py-2.5">Confirmer</x-primary-button>
    </form>
</x-guest-layout>
