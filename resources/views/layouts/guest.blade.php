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
            <aside class="sidebar-bg relative hidden w-[44%] max-w-xl flex-col justify-between overflow-hidden p-10 text-white lg:flex">
                <div class="pointer-events-none absolute -bottom-32 -right-32 h-96 w-96 rounded-full bg-brand-400/10 blur-3xl"></div>
                <img src="{{ asset('images/LogoJS.png') }}" alt="" aria-hidden="true"
                     class="pointer-events-none absolute -right-16 top-1/3 h-80 w-80 rotate-12 object-contain opacity-[0.05] brightness-0 invert">

                <div class="relative flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white shadow-sm"><img src="{{ asset('images/LogoJS.png') }}" class="h-9 w-9 object-contain" alt="Jésus Sauve"></span>
                    <div class="leading-tight">
                        <p class="text-sm font-semibold">Jésus Sauve</p>
                        <p class="text-xs text-white/50">Ressources humaines</p>
                    </div>
                </div>

                <div class="relative">
                    <span class="mb-8 flex h-28 w-28 items-center justify-center rounded-3xl bg-white p-3 shadow-2xl shadow-black/20">
                        <img src="{{ asset('images/LogoJS.png') }}" class="h-full w-full object-contain" alt="">
                    </span>
                    <h2 class="text-3xl font-semibold leading-tight tracking-tight">Membres, départements et services, au même endroit.</h2>
                    <ul class="mt-8 space-y-4 text-sm text-white/75">
                        @foreach(['Suivi des membres et des sites', 'Pointage des ouvriers par QR code', 'Modules propres à chaque département'] as $point)
                            <li class="flex items-center gap-3">
                                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-400/15 text-brand-300 ring-1 ring-inset ring-brand-300/30">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                </span>
                                {{ $point }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                <p class="relative text-xs text-white/40">© {{ date('Y') }} Église Jésus Sauve</p>
            </aside>
            {{-- Formulaire --}}
            <main class="flex flex-1 items-center justify-center bg-canvas px-4 py-10 sm:px-6">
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
