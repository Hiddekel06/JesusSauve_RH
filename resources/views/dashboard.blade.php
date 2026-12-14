<x-app-layout title="Tableau de bord">
    @php
        $hour = now(config('attendance.default_timezone'))->hour;
        $greeting = $hour < 18 ? 'Bonjour' : 'Bonsoir';
        $s = $personal['summary'];
    @endphp

    <x-page-header :title="$greeting.', '.$user->first_name"
                   :subtitle="ucfirst(now(config('attendance.default_timezone'))->locale('fr')->isoFormat('dddd D MMMM YYYY')).($manager ? ' · '.($user->role === 'super_admin' ? 'Vue d\'ensemble de l\'église' : ($user->site->name ?? '')) : '')">
        @if($manager && in_array($user->role, ['super_admin', 'admin'], true))
            <x-slot name="actions">
                <a href="{{ route('attendance.team') }}" class="btn-secondary">
                    <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Présences du jour
                </a>
                <a href="{{ route('members.index') }}" class="btn-primary">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    Nouveau membre
                </a>
            </x-slot>
        @endif
    </x-page-header>

    @if($manager)
        {{-- Indicateurs --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="stat">
                <p class="stat-label">Membres</p>
                <p class="stat-value">{{ number_format($stats['members'], 0, ',', ' ') }}</p>
                <p class="stat-hint">{{ $stats['new_this_month'] }} inscrit(s) ce mois-ci</p>
            </div>
            <div class="stat">
                <p class="stat-label">Ouvriers</p>
                <p class="stat-value">{{ $stats['workers'] }}</p>
                <p class="stat-hint">Membres d'au moins un département</p>
            </div>
            <a href="{{ route('attendance.team') }}" class="stat group transition-colors hover:border-brand-200">
                <p class="stat-label flex items-center justify-between">Présents aujourd'hui
                    <svg class="h-4 w-4 text-gray-300 transition-colors group-hover:text-brand-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                </p>
                <p class="stat-value">{{ $stats['present'] }}<span class="text-base font-normal text-gray-400"> / {{ $stats['workers'] }}</span></p>
                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-gray-100">
                    <div class="h-full rounded-full bg-brand-500" style="width: {{ $stats['workers'] ? round($stats['present'] / $stats['workers'] * 100) : 0 }}%"></div>
                </div>
            </a>
            <div class="stat">
                <p class="stat-label">Départements</p>
                <p class="stat-value">{{ $stats['departments'] }}</p>
                <p class="stat-hint">{{ $stats['sites'] }} site(s)</p>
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
                    <h2 class="card-title">{{ $user->role === 'super_admin' ? 'Répartition par site' : 'Composition' }}</h2>
                </div>
                <div class="card-body space-y-5">
                    @php $total = max(1, $stats['members']); @endphp
                    @if($user->role === 'super_admin')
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
                    <div class="{{ $user->role === 'super_admin' ? 'border-t border-gray-100 pt-5' : '' }}">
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
