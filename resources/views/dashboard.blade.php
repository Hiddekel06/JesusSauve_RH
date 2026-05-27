<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    {{ __("Bienvenue, ") }} {{ Auth::user()->first_name }} !
                    <p class="mt-4 text-sm text-gray-600">
                        Vous êtes connecté en tant que <span class="font-bold">{{ Auth::user()->role }}</span> au site <span class="font-bold">{{ Auth::user()->site->name ?? 'Non assigné' }}</span>.
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
