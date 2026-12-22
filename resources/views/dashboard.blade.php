<x-app-layout title="Tableau de bord">
    @php
        $hour = now(config('attendance.default_timezone'))->hour;
        $greeting = $hour < 18 ? 'Bonjour' : 'Bonsoir';
        $s = $personal['summary'];
    @endphp

    @php
        $tz = config('attendance.default_timezone');
        $rate = ($manager && $stats['workers']) ? round($stats['present'] / $stats['workers'] * 100) : null;
        $ico = [
            'users' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
            'hand' => 'M10.05 4.575a1.575 1.575 0 10-3.15 0v3m3.15-3v-1.5a1.575 1.575 0 013.15 0v1.5m-3.15 0l.075 5.925m3.075.75V4.575m0 0a1.575 1.575 0 013.15 0V15M6.9 7.575a1.575 1.575 0 10-3.15 0v8.175a6.75 6.75 0 006.75 6.75h2.018a5.25 5.25 0 003.712-1.538l1.732-1.732a5.25 5.25 0 001.538-3.712l.003-2.024a.668.668 0 01.198-.471 1.575 1.575 0 10-2.228-2.228 3.818 3.818 0 00-1.12 2.687M6.9 7.575V12m6.27 4.318A4.49 4.49 0 0116.35 15m.002 0h-.002',
            'clock' => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
            'grid' => 'M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z',
        ];
    @endphp

    {{-- Bandeau d'accueil --}}
    <section class="hero mb-6">
        <img src="{{ asset('images/LogoJS.png') }}" alt="" aria-hidden="true"
             class="pointer-events-none absolute -right-10 -top-10 hidden h-64 w-64 rotate-12 object-contain opacity-[0.07] brightness-0 invert sm:block">
        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-sm font-medium text-brand-200/90">{{ ucfirst(now($tz)->locale('fr')->isoFormat('dddd D MMMM YYYY')) }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">{{ $greeting }}, {{ $user->first_name }} 👋</h1>
                <p class="mt-2 max-w-xl text-sm text-white/70">
                    @if($manager)
                        {{ $user->hasChurchScope() ? 'Vue d\'ensemble de l\'église' : ($user->site->name ?? 'Votre site') }} :
                        <strong class="font-semibold text-white">{{ $stats['present'] }}</strong> ouvrier(s) présent(s) aujourd'hui sur {{ $stats['workers'] }}.
                    @elseif($personal['open'])
                        Vous êtes présent à {{ $personal['open']->site->name }} depuis {{ $personal['open']->localTime($personal['open']->check_in_at) }}. Bon service !
                    @else
                        Bienvenue sur votre espace Jésus Sauve.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if($manager)
                    @can('attendance.team')
                    <a href="{{ route('attendance.team') }}" class="btn-on-dark">
                        <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ico['clock'] }}"/></svg>
                        Présences du jour
                    </a>
                    @endcan
                    @if($user->hasPermission('members.create'))
                        <a href="{{ route('members.index') }}" class="btn-light">
                            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                            Nouveau membre
                        </a>
                    @endif
                @else
                    <a href="{{ route('attendance.mine') }}" class="btn-light">Mon pointage</a>
                @endif
            </div>
        </div>
    </section>

    @if($manager)
        {{-- Indicateurs --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="stat">
                <div class="flex items-start justify-between gap-3">
                    <p class="stat-label">Membres</p>
                    <span class="stat-icon hidden sm:flex"><svg fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ico['users'] }}"/></svg></span>
                </div>
                <p class="stat-value mt-1">{{ number_format($stats['members'], 0, ',', ' ') }}</p>
                <p class="stat-hint"><span class="font-medium text-brand-600">+{{ $stats['new_this_month'] }}</span> ce mois-ci</p>
            </div>
            <div class="stat">
                <div class="flex items-start justify-between gap-3">
                    <p class="stat-label">Ouvriers</p>
                    <span class="stat-icon hidden sm:flex"><svg fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ico['hand'] }}"/></svg></span>
                </div>
                <p class="stat-value mt-1">{{ $stats['workers'] }}</p>
                <p class="stat-hint">Membres engagés dans un département</p>
            </div>
            <a href="{{ route('attendance.team') }}" class="stat group transition-all hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-pop">
                <div class="flex items-start justify-between gap-3">
                    <p class="stat-label">Présents aujourd'hui</p>
                    <span class="stat-icon hidden sm:flex"><svg fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ico['clock'] }}"/></svg></span>
                </div>
                <p class="stat-value mt-1">{{ $stats['present'] }}<span class="text-base font-normal text-gray-400"> / {{ $stats['workers'] }}</span></p>
                <div class="mt-3 flex items-center gap-3">
                    <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-gray-100">
                        <div class="h-full rounded-full bg-gradient-to-r from-brand-400 to-brand-600" style="width: {{ $rate ?? 0 }}%"></div>
                    </div>
                    <span class="text-xs font-medium text-gray-500">{{ $rate ?? 0 }}%</span>
                </div>
            </a>
            <div class="stat">
                <div class="flex items-start justify-between gap-3">
                    <p class="stat-label">Départements</p>
                    <span class="stat-icon hidden sm:flex"><svg fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ico['grid'] }}"/></svg></span>
                </div>
                <p class="stat-value mt-1">{{ $stats['departments'] }}</p>
                <p class="stat-hint">Répartis sur {{ $stats['sites'] }} site(s)</p>
            </div>
        </div>
        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
            {{-- Inscriptions --}}
            <div class="card lg:col-span-2">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Nouveaux membres</h2>
                        <p class="card-subtitle">Inscriptions des 6 derniers mois</p>
                    </div>
                    <p class="text-2xl font-semibold tracking-tight">{{ $chart['values']->sum() }}</p>
                </div>
                <div class="card-body">
                    <div class="h-56"><canvas id="registrationsChart"></canvas></div>
                </div>
            </div>

            {{-- Répartition --}}
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">{{ $user->hasChurchScope() ? 'Répartition par site' : 'Composition' }}</h2>
                </div>
                <div class="card-body space-y-5">
                    @php $total = max(1, $stats['members']); @endphp
                    @if($user->hasChurchScope())
                        @foreach($sites->take(6) as $site)
                            <div>
                                <div class="mb-1.5 flex items-center justify-between text-sm">
                                    <span class="truncate text-gray-700">{{ $site->name }}</span>
                                    <span class="font-medium text-gray-900">{{ $site->users_count }}</span>
                                </div>
                                <div class="h-1.5 overflow-hidden rounded-full bg-gray-100">
                                    <div class="h-full rounded-full bg-brand-500" style="width: {{ round($site->users_count / $total * 100) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    @endif
                    <div class="{{ $user->hasChurchScope() ? 'border-t border-gray-100 pt-5' : '' }}">
                        <p class="mb-3 text-sm text-gray-500">Hommes / femmes</p>
                        <div class="flex h-2 overflow-hidden rounded-full bg-gray-100">
                            <div class="h-full bg-gray-800" style="width: {{ round($stats['men'] / $total * 100) }}%"></div>
                            <div class="h-full bg-brand-400" style="width: {{ round($stats['women'] / $total * 100) }}%"></div>
                        </div>
                        <div class="mt-3 flex justify-between text-sm">
                            <span class="flex items-center gap-2 text-gray-600"><span class="dot bg-gray-800"></span>Hommes <strong class="font-medium text-gray-900">{{ $stats['men'] }}</strong></span>
                            <span class="flex items-center gap-2 text-gray-600"><span class="dot bg-brand-400"></span>Femmes <strong class="font-medium text-gray-900">{{ $stats['women'] }}</strong></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
            {{-- Derniers membres --}}
            <div class="card lg:col-span-2">
                <div class="card-header">
                    <h2 class="card-title">Derniers membres inscrits</h2>
                    <a href="{{ route('members.index') }}" class="text-sm link">Tout voir</a>
                </div>
                <ul class="divide-y divide-gray-100">
                    @forelse($latestMembers as $member)
                        <li>
                            <a href="{{ route('members.show', $member) }}" class="flex items-center gap-3 px-5 py-3 transition-colors hover:bg-gray-50/70">
                                <span class="avatar">{{ $member->initials() }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-gray-900">{{ $member->full_name }}</p>
                                    <p class="truncate text-xs text-gray-500">{{ $member->site->name ?? 'Sans site' }} · {{ $member->roleLabel() }}</p>
                                </div>
                                <span class="hidden text-xs text-gray-400 sm:block">{{ $member->created_at?->locale('fr')->diffForHumans() }}</span>
                            </a>
                        </li>
                    @empty
                        <li class="empty">Aucun membre pour l'instant.</li>
                    @endforelse
                </ul>
            </div>

            @include('dashboard-personal')
        </div>
    @else
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            @include('dashboard-personal')
            <div class="card lg:col-span-2">
                <div class="card-header"><h2 class="card-title">Mes départements</h2></div>
                <ul class="divide-y divide-gray-100">
                    @forelse($user->departments as $dept)
                        <li class="flex items-center justify-between px-5 py-3">
                            <div>
                                <p class="text-sm font-medium text-gray-900">{{ $dept->name }}</p>
                                <p class="text-xs text-gray-500">{{ $dept->site->name ?? '' }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="empty">Vous n'êtes rattaché à aucun département pour l'instant.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    @endif

    @if($manager)
        @push('scripts')
            <script>
                new Chart(document.getElementById('registrationsChart'), {
                    type: 'bar',
                    data: {
                        labels: @json($chart['labels']),
                        datasets: [{
                            data: @json($chart['values']),
                                                        backgroundColor: (ctx) => ctx.dataIndex === ctx.dataset.data.length - 1 ? '#10b981' : '#d1fae5',
                            hoverBackgroundColor: '#059669',
                            borderRadius: 6,
                            maxBarThickness: 36,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false }, tooltip: { displayColors: false } },
                        scales: {
                            x: { grid: { display: false }, border: { display: false }, ticks: { color: '#71717a', font: { family: 'Inter' } } },
                            y: { beginAtZero: true, grid: { color: '#f4f4f5' }, border: { display: false }, ticks: { precision: 0, color: '#a1a1aa', font: { family: 'Inter' } } },
                        },
                    },
                });
            </script>
        @endpush
    @endif
</x-app-layout>
