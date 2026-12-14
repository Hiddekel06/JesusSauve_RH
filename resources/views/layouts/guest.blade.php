<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($heading) ? strip_tags($heading).' · ' : '' }}Jésus Sauve RH</title>
        <link rel="icon" href="{{ asset('images/LogoJS.png') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans">
        <div class="flex min-h-screen">
            {{-- Panneau de présentation (écran large) --}}
            <aside class="relative hidden w-[44%] max-w-xl flex-col justify-between overflow-hidden border-r border-gray-200/80 bg-white p-10 lg:flex">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/LogoJS.png') }}" class="h-10 w-10 object-contain" alt="Jésus Sauve">
                    <div class="leading-tight">
                        <p class="text-sm font-semibold text-gray-900">Jésus Sauve</p>
                        <p class="text-xs text-gray-500">Ressources humaines</p>
                    </div>
                </div>

                <div>
                    <img src="{{ asset('images/LogoJS.png') }}" class="mb-10 h-40 w-40 object-contain opacity-90" alt="">
                    <h2 class="text-3xl font-semibold leading-tight tracking-tight text-gray-900">Membres, départements et services, au même endroit.</h2>
                    <ul class="mt-6 space-y-3 text-sm text-gray-600">
                        @foreach(['Suivi des membres et des sites', 'Pointage des ouvriers par QR code', 'Modules propres à chaque département'] as $point)
                            <li class="flex items-center gap-3">
                                <span class="flex h-5 w-5 items-center justify-center rounded-full bg-brand-50 text-brand-600">
                                    <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                </span>
                                {{ $point }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                <p class="text-xs text-gray-400">© {{ date('Y') }} Église Jésus Sauve</p>
            </aside>

            {{-- Formulaire --}}
            <main class="flex flex-1 items-center justify-center bg-gray-50 px-4 py-10 sm:px-6">
                <div class="w-full max-w-sm">
                    <div class="mb-8 flex items-center gap-3 lg:hidden">
                        <img src="{{ asset('images/LogoJS.png') }}" class="h-10 w-10 object-contain" alt="Jésus Sauve">
                        <div class="leading-tight">
                            <p class="text-sm font-semibold text-gray-900">Jésus Sauve</p>
                            <p class="text-xs text-gray-500">Ressources humaines</p>
                        </div>
                    </div>

                    @isset($heading)
                        <h1 class="text-2xl font-semibold tracking-tight text-gray-900">{{ $heading }}</h1>
                    @endisset
                    @isset($intro)
                        <p class="mt-2 text-sm text-gray-500">{{ $intro }}</p>
                    @endisset

                    <div class="mt-8">
                        {{ $slot }}
                    </div>
                </div>
            </main>
        </div>
    </body>
</html>
