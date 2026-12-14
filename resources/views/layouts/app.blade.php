<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        
        <style>
            [x-cloak] { display: none !important; }
            .custom-scrollbar::-webkit-scrollbar { width: 4px; }
            .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
            .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 10px; }
        </style>
    </head>
    <body class="font-sans antialiased text-gray-900 bg-gray-50">
        <div x-data="{ 
            sidebarOpen: localStorage.getItem('sidebarOpen') === 'true',
            toggleSidebar() {
                this.sidebarOpen = !this.sidebarOpen;
                localStorage.setItem('sidebarOpen', this.sidebarOpen);
            }
        }" class="min-h-screen flex" x-cloak>
            <!-- Sidebar -->
            <aside 
                :class="sidebarOpen ? 'w-64' : 'w-20'" 
                class="fixed inset-y-0 left-0 z-50 bg-gradient-to-b from-emerald-800 to-emerald-950 text-white transition-all duration-300 ease-in-out shadow-2xl flex flex-col"
            >
                <!-- Sidebar Header (Logo) -->
                <div class="h-16 flex items-center px-4 border-b border-white/10 shrink-0">
                    <div class="flex items-center gap-3 overflow-hidden">
                        <div class="w-10 h-10 bg-white/10 rounded-xl flex items-center justify-center shrink-0">
                            <img src="{{ asset('images/LogoJS.png') }}" class="w-8 h-8 object-contain brightness-0 invert" alt="JS">
                        </div>
                        <span x-show="sidebarOpen" x-transition:enter="delay-150" class="font-bold text-lg whitespace-nowrap text-white">JesusSauve RH</span>
                    </div>
                </div>

                <!-- Navigation -->
                <nav class="flex-1 overflow-y-auto p-4 space-y-2 custom-scrollbar">
                    <!-- Dashboard -->
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 p-3 rounded-xl transition-all {{ request()->routeIs('dashboard') ? 'bg-emerald-600/40 text-white shadow-sm' : 'hover:bg-emerald-700/40 text-emerald-100' }}">
                        <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span x-show="sidebarOpen" class="font-medium text-sm">Tableau de bord</span>
                    </a>

                    <!-- Membres -->
                    <a href="{{ route('members.index') }}" class="flex items-center gap-3 p-3 rounded-xl transition-all {{ request()->routeIs('members.*') ? 'bg-emerald-600/40 text-white shadow-sm' : 'hover:bg-emerald-700/40 text-emerald-100' }}">
                        <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        <span x-show="sidebarOpen" class="font-medium text-sm">Membres</span>
                    </a>

                    <!-- Sites -->
                    <a href="{{ route('sites.index') }}" class="flex items-center gap-3 p-3 rounded-xl transition-all {{ request()->routeIs('sites.*') ? 'bg-emerald-600/40 text-white shadow-sm' : 'hover:bg-emerald-700/40 text-emerald-100' }}">
                        <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        <span x-show="sidebarOpen" class="font-medium text-sm">Sites</span>
                    </a>

                    <!-- Pointage -->
                    <a href="{{ route(Gate::allows('attendance.team') ? 'attendance.team' : 'attendance.mine') }}" class="flex items-center gap-3 p-3 rounded-xl transition-all {{ request()->routeIs('attendance.*') ? 'bg-emerald-600/40 text-white shadow-sm' : 'hover:bg-emerald-700/40 text-emerald-100' }}">
                        <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                        <span x-show="sidebarOpen" class="font-medium text-sm">Pointage</span>
                    </a>

                    <!-- Départements -->
                    <a href="#" class="flex items-center gap-3 p-3 rounded-xl transition-all hover:bg-emerald-700/40 text-emerald-100">
                        <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        <span x-show="sidebarOpen" class="font-medium text-sm">Départements</span>
                    </a>

                    <!-- Module Témoignages (membres du département Médias) -->
                    @foreach ($testimonyDepartments ?? [] as $mediaDept)
                        <a href="{{ route('testimonies.dashboard', $mediaDept) }}" title="Témoignages · {{ $mediaDept->name }}" class="flex items-center gap-3 p-3 rounded-xl transition-all {{ request()->routeIs('testimonies.*') && (int) request()->route('department')?->id === $mediaDept->id ? 'bg-emerald-600/40 text-white shadow-sm' : 'hover:bg-emerald-700/40 text-emerald-100' }}">
                            <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"/></svg>
                            <span x-show="sidebarOpen" class="font-medium text-sm whitespace-nowrap">Témoignages{{ count($testimonyDepartments) > 1 ? ' · '.$mediaDept->name : '' }}</span>
                        </a>
                    @endforeach
                </nav>

                <!-- Sidebar Footer -->
                <div class="p-4 border-t border-white/10 shrink-0">
                    <button @click="toggleSidebar()" class="w-full flex items-center justify-center p-2 rounded-xl bg-white/5 hover:bg-white/10 transition-all text-white">
                        <svg :class="sidebarOpen ? 'rotate-0' : 'rotate-180'" class="w-5 h-5 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/></svg>
                    </button>
                </div>
            </aside>

            <!-- Main Content -->
            <main :class="sidebarOpen ? 'ml-64' : 'ml-20'" class="flex-1 transition-all duration-300 flex flex-col min-h-screen relative">
                <!-- Header -->
                <header class="h-16 bg-white border-b border-emerald-100 sticky top-0 z-40 px-8 flex items-center justify-between shadow-sm">
                    <div class="flex items-center gap-4 flex-1">
                        <div class="relative w-full max-w-md group">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400 group-focus-within:text-emerald-500 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </div>
                            <input type="text" placeholder="Rechercher un membre..." class="block w-full pl-10 pr-3 py-2 border border-gray-100 rounded-xl leading-5 bg-gray-50 placeholder-gray-500 focus:outline-none focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all sm:text-sm">
                        </div>
                    </div>

                    <div class="flex items-center gap-4">
                        <!-- Notifications -->
                        <button class="relative p-2 text-gray-400 hover:text-emerald-600 transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                            <span class="absolute top-2 right-2.5 w-2 h-2 bg-red-500 rounded-full border-2 border-white"></span>
                        </button>

                        <!-- User Profile -->
                        <x-dropdown align="right" width="48">
                            <x-slot name="trigger">
                                <button class="flex items-center gap-3 pl-3 py-1 pr-1 rounded-full border border-gray-100 hover:bg-gray-50 transition-all">
                                    <div class="flex flex-col items-end hidden sm:flex text-right">
                                        <span class="text-xs font-bold text-gray-900 leading-none">{{ Auth::user()->full_name }}</span>
                                        <span class="text-[10px] text-gray-500 uppercase tracking-tighter">{{ Auth::user()->role }}</span>
                                    </div>
                                    <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-sm">
                                        {{ substr(Auth::user()->first_name, 0, 1) }}{{ substr(Auth::user()->last_name, 0, 1) }}
                                    </div>
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <x-dropdown-link :href="route('profile.edit')">
                                    {{ __('Profile') }}
                                </x-dropdown-link>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                                        {{ __('Log Out') }}
                                    </x-dropdown-link>
                                </form>
                            </x-slot>
                        </x-dropdown>
                    </div>
                </header>

                <!-- Content Area -->
                <div class="p-8 flex-1">
                    {{ $slot }}
                </div>
            </main>
        </div>
        @stack('scripts')
    </body>
</html>
