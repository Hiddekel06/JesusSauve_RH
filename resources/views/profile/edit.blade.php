<x-app-layout title="Mon profil">
    <div class="mx-auto max-w-3xl">
        <x-page-header title="Mon profil" subtitle="Vos informations personnelles, votre mot de passe et votre compte." />

        <div class="space-y-6">
            <div class="card p-5 sm:p-6">
                @include('profile.partials.update-profile-information-form')
            </div>

            <div class="card p-5 sm:p-6">
                @include('profile.partials.update-password-form')
            </div>

            <div class="card border-red-100 p-5 sm:p-6">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
