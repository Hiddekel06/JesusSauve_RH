<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0f241b">

        <title>{{ isset($title) ? $title.' · ' : '' }}Jésus Sauve RH</title>
        @include('partials.favicons')

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        {{-- Applique l'état replié de la barre latérale avant l'affichage (pas de clignotement). --}}
        <script>
            if (localStorage.getItem('sidebarCollapsed') === 'true') document.documentElement.classList.add('sidebar-collapsed');
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    </head>
    <body class="font-sans">
        @php
            $authUser = Auth::user();
            $canSeeMembers = $authUser->hasPermission('members.view');
            $icons = [
                'home' => 'M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25',
                'users' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
                'building' => 'M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21',
                'qr' => 'M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z M6.75 6.75h.75v.75h-.75v-.75zM6.75 16.5h.75v.75h-.75v-.75zM16.5 6.75h.75v.75h-.75v-.75zM13.5 13.5h.75v.75h-.75v-.75zM13.5 19.5h.75v.75h-.75v-.75zM19.5 13.5h.75v.75h-.75v-.75zM19.5 19.5h.75v.75h-.75v-.75zM16.5 16.5h.75v.75h-.75v-.75z',
                'mic' => 'M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z',
                'calendar' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5m-9-6h.008v.008H12v-.008zM12 15h.008v.008H12V15zm0 2.25h.008v.008H12v-.008zM9.75 15h.008v.008H9.75V15zm0 2.25h.008v.008H9.75v-.008zM7.5 15h.008v.008H7.5V15zm0 2.25h.008v.008H7.5v-.008zm6.75-4.5h.008v.008h-.008v-.008zm0 2.25h.008v.008h-.008V15zm0 2.25h.008v.008h-.008v-.008zm2.25-4.5h.008v.008H16.5v-.008zm0 2.25h.008v.008H16.5V15z',
                'shield' => 'M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z',
                'sparkles' => 'M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456z',
            ];

            $sections = [
                'Général' => array_values(array_filter([
                    ['Tableau de bord', route('dashboard'), 'home', request()->routeIs('dashboard')],
                    $canSeeMembers ? ['Membres', route('members.index'), 'users', request()->routeIs('members.*')] : null,
                    $authUser->hasPermission('sites.view') ? ['Sites', route('sites.index'), 'building', request()->routeIs('sites.*')] : null,
                ])),
                'Modules' => [
                    ['Calendrier', route('pta.calendar'), 'calendar', request()->routeIs('pta.*')],
                    ['Pointage', route(Gate::allows('attendance.team') ? 'attendance.team' : 'attendance.mine'), 'qr', request()->routeIs('attendance.*')],
                ],
            ];
            if (Gate::allows('roles.manage')) {
                $sections['Administration'] = [
                    ['Rôles et permissions', route('roles.index'), 'shield', request()->routeIs('roles.*')],
                ];
            }
            foreach ($testimonyDepartments ?? [] as $dept) {
                $sections['Modules'][] = [
                    'Témoignages'.(count($testimonyDepartments) > 1 ? ' · '.$dept->name : ''),
                    route('testimonies.dashboard', $dept), 'mic',
                    request()->routeIs('testimonies.*') && (int) request()->route('department')?->id === $dept->id,
                ];
            }
            foreach ($intercessionDepartments ?? [] as $dept) {
                $sections['Modules'][] = [
                    'Intercession'.(count($intercessionDepartments) > 1 ? ' · '.$dept->name : ''),
                    route('intercession.index', $dept), 'sparkles',
                    request()->routeIs('intercession.*') && (int) request()->route('department')?->id === $dept->id,
                ];
            }
        @endphp

        <div x-data="{
                mobileOpen: false,
                toggleCollapsed() {
                    const collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
                    localStorage.setItem('sidebarCollapsed', collapsed);
                },
            }"
             @keydown.escape.window="mobileOpen = false"
             class="min-h-screen">

            {{-- Fond sombre derrière le menu mobile --}}
            <div x-show="mobileOpen" x-cloak x-transition.opacity @click="mobileOpen = false"
                 class="fixed inset-0 z-40 bg-gray-900/30 backdrop-blur-[2px] lg:hidden"></div>

            {{-- Barre latérale --}}
            <aside id="sidebar"
                   :class="mobileOpen ? 'translate-x-0' : '-translate-x-full'"
                   class="sidebar-bg fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col shadow-xl shadow-black/10 transition-[transform,width] duration-200 ease-out lg:w-64 lg:translate-x-0 lg:shadow-none">
                <div class="flex h-[4.5rem] shrink-0 items-center gap-3 px-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white shadow-sm"><img src="{{ asset('images/LogoJS.png') }}" class="h-8 w-8 object-contain" alt="Jésus Sauve"></span>
                    <div class="sb-label leading-tight">
                        <p class="text-sm font-semibold text-white">Jésus Sauve</p>
                        <p class="text-xs text-white/50">Ressources humaines</p>
                    </div>
                    <button type="button" @click="mobileOpen = false" class="btn-icon ml-auto text-white/70 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Fermer le menu">
                        <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <nav class="flex-1 space-y-6 overflow-y-auto overflow-x-hidden px-3 py-4">
                    @foreach($sections as $sectionName => $items)
                        @continue(empty($items))
                        <div class="space-y-1">
                            <p class="sb-section nav-section">{{ $sectionName }}</p>
                            @foreach($items as [$label, $url, $icon, $active])
                                <a href="{{ $url }}" title="{{ $label }}" class="nav-item {{ $active ? 'nav-item-active' : '' }}">
                                    <svg fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$icon] }}"/></svg>
                                    <span class="sb-label truncate">{{ $label }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endforeach
                </nav>

                <div class="hidden shrink-0 border-t border-white/10 p-3 lg:block">
                    <button type="button" @click="toggleCollapsed()" class="nav-item w-full" title="Réduire / agrandir le menu">
                        <svg class="sb-collapse-icon transition-transform" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.75 19.5l-7.5-7.5 7.5-7.5m-6 15L5.25 12l7.5-7.5"/></svg>
                        <span class="sb-label">Réduire le menu</span>
                    </button>
                </div>
            </aside>

            {{-- Contenu --}}
            <div id="main" class="flex min-h-screen flex-col transition-[padding] duration-200 ease-out lg:pl-64">
                <header class="sticky top-0 z-30 flex h-[4.5rem] shrink-0 items-center gap-3 border-b border-gray-200/70 bg-white/85 px-4 backdrop-blur-md sm:px-6 lg:px-8">
                    <button type="button" @click="mobileOpen = true" class="btn-ghost btn-icon -ml-2 lg:hidden" aria-label="Ouvrir le menu">
                        <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                    </button>
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 sm:hidden">
                        <img src="{{ asset('images/LogoJS.png') }}" class="h-7 w-7 object-contain" alt="">
                        <span class="text-sm font-semibold text-gray-900">Jésus Sauve</span>
                    </a>

                    @if($canSeeMembers)
                        <form action="{{ route('members.index') }}" method="GET" class="relative hidden w-full max-w-sm sm:block">
                            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                            <input type="search" name="search" value="{{ request()->routeIs('members.index') ? request('search') : '' }}" placeholder="Rechercher un membre…"
                                   class="block w-full rounded-xl border-0 bg-gray-100/80 py-2.5 pl-9 pr-3 text-sm text-gray-900 placeholder:text-gray-500 focus:bg-white focus:ring-2 focus:ring-brand-500/30">
                        </form>
                    @endif

                    <div class="ml-auto flex items-center gap-2">
                        <x-dropdown align="right" width="56">
                            <x-slot name="trigger">
                                <button class="flex items-center gap-3 rounded-full py-1 pl-1 pr-2 transition-colors hover:bg-gray-100 sm:pl-3">
                                    <span class="hidden text-right sm:block">
                                        <span class="block text-sm font-medium leading-tight text-gray-900">{{ $authUser->full_name }}</span>
                                        <span class="block text-xs leading-tight text-gray-500">{{ $authUser->roleLabel() }}</span>
                                    </span>
                                    <span class="avatar bg-brand-800 text-white">{{ $authUser->initials() }}</span>
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <div class="border-b border-gray-100 px-4 py-3">
                                    <p class="text-sm font-medium text-gray-900">{{ $authUser->full_name }}</p>
                                    <p class="truncate text-xs text-gray-500">{{ $authUser->email }}</p>
                                </div>
                                <x-dropdown-link :href="route('profile.edit')">Mon profil</x-dropdown-link>
                                <x-dropdown-link :href="route('attendance.mine')">Mon pointage</x-dropdown-link>
                                <form method="POST" action="{{ route('logout') }}" class="border-t border-gray-100">
                                    @csrf
                                    <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                                        Se déconnecter
                                    </x-dropdown-link>
                                </form>
                            </x-slot>
                        </x-dropdown>
                    </div>
                </header>

                <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                    {{ $slot }}
                </main>
            </div>
        </div>
        @stack('scripts')
    </body>
</html>
