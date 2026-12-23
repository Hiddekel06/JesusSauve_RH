<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0f241b">
        @auth
            <meta name="vapid-public-key" content="{{ app(\App\Services\Communication\CommunicationSettings::class)->vapid()['publicKey'] }}">
        @endauth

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
                'megaphone' => 'M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 110-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 01-1.44-4.282m3.102.069a18.03 18.03 0 01-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 018.835 2.535M10.34 6.66a23.847 23.847 0 008.835-2.535m0 0A23.74 23.74 0 0018.795 3m.38 1.125a23.91 23.91 0 011.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 001.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73m0-3.46a24.347 24.347 0 010 3.46',
                'cog' => 'M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
                'shield' => 'M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z',
                'log' => 'M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12zm0 3h.008v.008H6.75V15zm0 3h.008v.008H6.75V18z',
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
            if ($authUser->hasPermission('communications.send')) {
                $sections['Modules'][] = ['Communication', route('communication.index'), 'megaphone',
                    request()->routeIs('communication.*') && ! request()->routeIs('communication.settings*')];
            }
            if (Gate::allows('roles.manage')) {
                $sections['Administration'] = [
                    ['Rôles et permissions', route('roles.index'), 'shield', request()->routeIs('roles.*')],
                    ['Paramètres d\'envoi', route('communication.settings'), 'cog', request()->routeIs('communication.settings*')],
                ];
            }
            if (Gate::allows('audit.view')) {
                $sections['Administration'][] = ['Journal d\'activité', route('audit.index'), 'log', request()->routeIs('audit.*')];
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
            $unreadCount = $authUser->inbox()->whereNull('read_at')->count();
            $latestInbox = $authUser->inbox()->with('message:id,title,body,source,created_at')->latest('id')->limit(6)->get();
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

                <nav class="flex-1 space-y-6 no-scrollbar overflow-y-auto overflow-x-hidden px-3 py-4">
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
                        {{-- Cloche : dernières notifications --}}
                        <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                            <button type="button" @click="open = !open" class="btn-ghost btn-icon relative" aria-label="Notifications">
                                <svg fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
                                @if($unreadCount)
                                    <span class="absolute right-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-semibold leading-none text-white">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
                                @endif
                            </button>
                            <div x-show="open" x-cloak x-transition.origin.top.right
                                 class="absolute right-0 z-50 mt-2 w-[22rem] max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-gray-200 bg-white shadow-pop">
                                <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3">
                                    <p class="text-sm font-semibold text-gray-900">Notifications</p>
                                    @if($unreadCount)<span class="text-xs text-gray-500">{{ $unreadCount }} non lue{{ $unreadCount > 1 ? 's' : '' }}</span>@endif
                                </div>
                                <div class="max-h-96 divide-y divide-gray-100 overflow-y-auto">
                                    @forelse($latestInbox as $item)
                                        <a href="{{ route('notifications.show', $item->message_id) }}" class="flex gap-3 px-4 py-3 hover:bg-gray-50">
                                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $item->read_at ? 'bg-transparent' : 'bg-brand-600' }}"></span>
                                            <span class="min-w-0">
                                                <span class="block truncate text-sm {{ $item->read_at ? 'text-gray-700' : 'font-semibold text-gray-900' }}">{{ $item->message?->title }}</span>
                                                <span class="line-clamp-2 block text-xs text-gray-500">{{ $item->message?->body }}</span>
                                                <span class="mt-0.5 block text-[11px] text-gray-400">{{ $item->message?->created_at?->locale('fr')->diffForHumans() }}</span>
                                            </span>
                                        </a>
                                    @empty
                                        <p class="px-4 py-8 text-center text-sm text-gray-500">Aucune notification.</p>
                                    @endforelse
                                </div>
                                <x-communication.push-card class="m-3 !p-3 !shadow-none border border-gray-100" />
                                <a href="{{ route('notifications.index') }}" class="block border-t border-gray-100 px-4 py-2.5 text-center text-sm font-medium text-brand-800 hover:bg-gray-50">Tout voir</a>
                            </div>
                        </div>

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

        {{-- Fenêtre de confirmation commune (formulaires data-confirm et window.confirmDialog) --}}
        <div x-data="confirmDialog" @confirm-dialog.window="ask($event.detail)" @keydown.escape.window="open && answer(false)"
             x-show="open" x-cloak class="fixed inset-0 z-[120] flex items-end justify-center p-4 sm:items-center" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title">
            <div x-show="open" x-transition.opacity class="absolute inset-0 bg-gray-900/40 backdrop-blur-[2px]" @click="answer(false)"></div>
            <div x-show="open"
                 x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 sm:scale-95"
                 class="relative w-full max-w-md overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-pop">
                <div class="flex gap-4 p-6">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full"
                          :class="tone === 'danger' ? 'bg-red-50 text-red-600' : 'bg-amber-50 text-amber-600'">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                    </span>
                    <div class="min-w-0 pt-1">
                        <h2 id="confirm-title" class="text-base font-semibold text-gray-900" x-text="title"></h2>
                        <p class="mt-1.5 whitespace-pre-line text-sm leading-6 text-gray-600" x-text="message"></p>
                    </div>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-gray-100 bg-gray-50/70 px-6 py-4 sm:flex-row sm:justify-end">
                    <button type="button" x-ref="cancel" @click="answer(false)" class="btn-secondary">Annuler</button>
                    <button type="button" @click="answer(true)" x-text="button"
                            :class="tone === 'danger' ? 'btn bg-red-600 text-white shadow-sm hover:bg-red-700' : 'btn-primary'"></button>
                </div>
            </div>
        </div>

        @stack('scripts')
    </body>
</html>
