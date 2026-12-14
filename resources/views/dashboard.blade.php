<x-app-layout>
    @php
        $user = Auth::user();
        $isSuperAdmin = $user->role === 'super_admin';
        
        // Calcul des stats filtrées
        $totalMembers = $isSuperAdmin ? \App\Models\User::count() : \App\Models\User::where('site_id', $user->site_id)->count();
        $totalSites = $isSuperAdmin ? \App\Models\Site::count() : 1;
        $totalDepts = $isSuperAdmin ? \App\Models\Department::count() : \App\Models\Department::where('site_id', $user->site_id)->count();
        
        $maleCount = $isSuperAdmin ? \App\Models\User::where('gender', 'M')->count() : \App\Models\User::where('site_id', $user->site_id)->where('gender', 'M')->count();
        $femaleCount = $isSuperAdmin ? \App\Models\User::where('gender', 'F')->count() : \App\Models\User::where('site_id', $user->site_id)->where('gender', 'F')->count();
        
        $latestMembers = $isSuperAdmin 
            ? \App\Models\User::latest()->take(5)->get() 
            : \App\Models\User::where('site_id', $user->site_id)->latest()->take(5)->get();
            
        $siteBreakdown = $isSuperAdmin 
            ? \App\Models\Site::withCount('users')->get() 
            : \App\Models\Site::where('id', $user->site_id)->withCount('users')->get();
    @endphp

    <div class="space-y-8">
        <!-- Welcome Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Tableau de bord</h1>
                <p class="text-sm text-gray-600 mt-1 font-medium">Bienvenue, {{ $user->first_name }}. Voici l'état de {{ $isSuperAdmin ? 'votre assemblée' : 'votre site' }}.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('members.index') }}" class="px-4 py-2 bg-emerald-600 text-white rounded-lg text-sm font-semibold shadow-sm hover:bg-emerald-700 transition-all flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Nouveau membre
                </a>
            </div>
        </div>

        <!-- KPI Grid - Filtered -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Stat Card 1 -->
            <div class="bg-white p-6 rounded-xl border border-emerald-100 shadow-sm hover:shadow-md transition-all group text-left">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Total Membres</p>
                        <h3 class="text-3xl font-black text-gray-900 mt-1">{{ $totalMembers }}</h3>
                    </div>
                    <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-lg flex items-center justify-center group-hover:bg-emerald-600 group-hover:text-white transition-all">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    </div>
                </div>
            </div>

            <!-- Stat Card 2 -->
            <div class="bg-white p-6 rounded-xl border border-emerald-100 shadow-sm hover:shadow-md transition-all group text-left">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Sites Actifs</p>
                        <h3 class="text-3xl font-black text-gray-900 mt-1">{{ $totalSites }}</h3>
                    </div>
                    <div class="w-12 h-12 bg-blue-50 border border-blue-100 rounded-lg flex items-center justify-center overflow-hidden p-1">
                        @php 
                            $logoSite = $isSuperAdmin 
                                ? \App\Models\Site::where('is_headquarters', true)->first() 
                                : $user->site;
                        @endphp
                        @if($logoSite && $logoSite->logo_path)
                            <img src="{{ asset('storage/' . $logoSite->logo_path) }}" class="w-full h-full object-contain scale-110" alt="Logo">
                        @else
                            <img src="{{ asset('images/LogoJS.png') }}" class="w-full h-full object-contain scale-110" alt="Logo">
                        @endif
                    </div>
                </div>
            </div>

            <!-- Stat Card 3 -->
            <div class="bg-white p-6 rounded-xl border border-emerald-100 shadow-sm hover:shadow-md transition-all group text-left">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Départements</p>
                        <h3 class="text-3xl font-black text-gray-900 mt-1">{{ $totalDepts }}</h3>
                    </div>
                    <div class="w-12 h-12 bg-indigo-50 text-indigo-600 rounded-lg flex items-center justify-center group-hover:bg-indigo-600 group-hover:text-white transition-all">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 v2M7 7h10"/></svg>
                    </div>
                </div>
            </div>

            <!-- Stat Card 4 -->
            <div class="bg-white p-6 rounded-xl border border-emerald-100 shadow-sm hover:shadow-md transition-all group text-left">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Taux de Présence</p>
                        <h3 class="text-3xl font-black text-gray-900 mt-1">94%</h3>
                    </div>
                    <div class="w-12 h-12 bg-amber-50 text-amber-600 rounded-lg flex items-center justify-center group-hover:bg-amber-600 group-hover:text-white transition-all">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Middle Section: Recent Activity & Site Breakdown -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Members List Preview -->
            <div class="lg:col-span-2 bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden flex flex-col">
                <div class="p-6 border-b border-gray-50 flex items-center justify-between bg-gray-50/50">
                    <h3 class="font-black text-gray-900 uppercase tracking-widest text-xs">Derniers membres inscrits</h3>
                    <a href="{{ route('members.index') }}" class="text-[10px] font-black text-emerald-600 hover:text-emerald-700 uppercase tracking-widest bg-emerald-50 px-3 py-1.5 rounded-full">Voir tout</a>
                </div>
                <div class="overflow-x-auto flex-1 text-left">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/30">
                                <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Membre</th>
                                <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Site</th>
                                <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @forelse($latestMembers as $member)
                            <tr class="hover:bg-gray-50 transition-colors group">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 bg-gray-100 text-gray-600 flex items-center justify-center text-[10px] font-black uppercase shadow-sm">
                                            {{ substr($member->first_name, 0, 1) }}{{ substr($member->last_name, 0, 1) }}
                                        </div>
                                        <div>
                                            <p class="text-sm font-bold text-gray-900 leading-none">{{ $member->full_name }}</p>
                                            <p class="text-[10px] text-gray-400 mt-1 uppercase font-black tracking-tighter">{{ $member->role }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-[10px] font-black text-gray-500 uppercase tracking-widest bg-gray-50 border border-gray-100 px-2 py-1 rounded">{{ $member->site->name ?? 'N/A' }}</span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('members.show', $member) }}" class="text-gray-400 hover:text-emerald-600 transition-all inline-block">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="3" class="px-6 py-10 text-center text-gray-400 text-sm">Aucun membre.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Site Breakdown -->
            <div class="bg-yellow-50 border border-yellow-100 p-8 text-gray-900 rounded-3xl flex flex-col justify-between relative overflow-hidden shadow-sm text-left">
                <div class="absolute top-0 right-0 -mr-16 -mt-16 w-64 h-64 bg-yellow-400/10 rounded-full blur-3xl"></div>
                <div>
                    <h3 class="font-black uppercase tracking-[0.2em] text-[10px] text-yellow-700 mb-8 relative z-10">{{ $isSuperAdmin ? 'Répartition par site' : 'Aperçu du site' }}</h3>
                    <div class="space-y-8 relative z-10">
                        @foreach($siteBreakdown as $site)
                        <div>
                            <div class="flex items-center justify-between text-[10px] mb-3">
                                <span class="font-black uppercase tracking-widest text-gray-500">{{ $site->name }}</span>
                                <span class="font-black text-yellow-700">{{ $site->users_count }}</span>
                            </div>
                            <div class="w-full bg-yellow-100 h-1 overflow-hidden">
                                <div class="bg-yellow-500 h-full shadow-sm" style="width: {{ ($totalMembers > 0) ? ($site->users_count / $totalMembers * 100) : 0 }}%"></div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                <div class="mt-12 pt-6 border-t border-yellow-100">
                    <p class="text-[10px] font-black text-yellow-600/40 uppercase tracking-[0.3em]">Version 1.0 System</p>
                </div>
            </div>
        </div>

        <!-- Bottom Section: Half Circle Charts -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 pb-12">
            <!-- Gender Chart -->
            <div class="bg-white p-10 border border-gray-100 shadow-sm rounded-3xl flex flex-col items-center">
                <h3 class="text-[10px] font-black text-gray-400 uppercase tracking-[0.2em] mb-8">Répartition Hommes / Femmes</h3>
                <div class="w-full max-w-[300px] aspect-[2/1] relative">
                    <canvas id="genderChart"></canvas>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-12 w-full max-w-[400px]">
                    <div class="text-center">
                        <div class="flex items-center justify-center gap-2 mb-1">
                            <div class="w-2 h-2 rounded-full bg-blue-400"></div>
                            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Hommes</p>
                        </div>
                        <p class="text-2xl font-black text-gray-900">{{ $maleCount }}</p>
                    </div>
                    <div class="text-center border-l border-gray-50">
                        <div class="flex items-center justify-center gap-2 mb-1">
                            <div class="w-2 h-2 rounded-full bg-rose-400"></div>
                            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Femmes</p>
                        </div>
                        <p class="text-2xl font-black text-gray-900">{{ $femaleCount }}</p>
                    </div>
                </div>
            </div>

            <!-- Growth Chart -->
            <div class="bg-white p-10 border border-gray-100 shadow-sm rounded-3xl flex flex-col">
                <div class="flex items-center justify-between mb-10">
                    <h3 class="text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Flux d'inscriptions</h3>
                    <span class="text-[10px] font-black text-emerald-500 bg-emerald-50 px-2 py-1 uppercase tracking-widest">+12% ce mois</span>
                </div>
                <div class="flex-1 min-h-[150px]">
                    <canvas id="growthChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        // Gender Chart (Half Doughnut)
        const genderCtx = document.getElementById('genderChart').getContext('2d');
        new Chart(genderCtx, {
            type: 'doughnut',
            data: {
                labels: ['Hommes', 'Femmes'],
                datasets: [{
                    data: [{{ $maleCount }}, {{ $femaleCount }}],
                    backgroundColor: ['#60a5fa', '#fb7185'],
                    borderWidth: 0,
                    hoverOffset: 0,
                    borderRadius: 20,
                    spacing: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                circumference: 180,
                rotation: -90,
                cutout: '85%',
                plugins: {
                    legend: { display: false },
                    tooltip: { enabled: true }
                }
            }
        });

        // Growth Chart
        const growthCtx = document.getElementById('growthChart').getContext('2d');
        new Chart(growthCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin'],
                datasets: [{
                    data: [15, 25, 20, 45, 38, 55],
                    borderColor: '#10b981',
                    borderWidth: 4,
                    pointRadius: 0,
                    tension: 0.4,
                    fill: true,
                    backgroundColor: 'rgba(16, 185, 129, 0.05)'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { display: false },
                    y: { display: false }
                }
            }
        });
    </script>
    @endpush
</x-app-layout>
