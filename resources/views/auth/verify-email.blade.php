<x-guest-layout>
    <x-slot name="heading">Vérifiez votre email</x-slot>
    <x-slot name="intro">Merci pour votre inscription ! Cliquez sur le lien que nous venons de vous envoyer par email. Vous ne l'avez pas reçu ? Nous pouvons vous en renvoyer un.</x-slot>

    @if (session('status') == 'verification-link-sent')
        <div class="alert-success mb-5">Un nouveau lien de vérification a été envoyé à votre adresse email.</div>
    @endif

    <div class="flex items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button>Renvoyer l'email</x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-ghost">Se déconnecter</button>
        </form>
    </div>
</x-guest-layout>
