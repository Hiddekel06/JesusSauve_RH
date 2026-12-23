<x-app-layout title="Journal d'activité">
    @php
        $fieldLabels = [
            'first_name' => 'prénom', 'last_name' => 'nom', 'email' => 'email', 'phone' => 'téléphone', 'gender' => 'genre',
            'site_id' => 'site', 'departments' => 'départements', 'name' => 'nom', 'address' => 'adresse', 'latitude' => 'position',
            'longitude' => 'position', 'country_id' => 'pays', 'logo_path' => 'logo', 'is_headquarters' => 'siège',
        ];
        $permissionLabels = \App\Models\Role::catalog();
        $currentCat = request('cat');
        $tabUrl = fn ($cat) => route('audit.index', array_filter(request()->except(['cat', 'page', 'event']) + ['cat' => $cat]));
        $statCards = [
            ['Connexions', $stats['logins'], $stats['people'].' personne'.($stats['people'] > 1 ? 's' : '').' différente'.($stats['people'] > 1 ? 's' : ''), 'bg-brand-50 text-brand-700', 'M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75', ['event' => 'auth.login']],
            ['Mots de passe refusés', $stats['failed'], 'Adresse inconnue ou mauvais mot de passe', $stats['failed'] ? 'bg-red-50 text-red-600' : 'bg-gray-100 text-gray-500', 'M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z', ['event' => 'auth.failed']],
            ['Blocages et accès refusés', $stats['blocked'], 'Trop d\'essais, ou page interdite', $stats['blocked'] ? 'bg-amber-50 text-amber-600' : 'bg-gray-100 text-gray-500', 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636', ['cat' => 'securite']],
            ['Adresses à surveiller', $suspiciousIps->count(), 'Au moins '.config('audit.suspicious_failures').' refus depuis la même IP', $suspiciousIps->count() ? 'bg-red-50 text-red-600' : 'bg-gray-100 text-gray-500', 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z', null],
        ];
        $day = null;
    @endphp

    <div class="page-header">
        <div>
            <h1 class="page-title">Journal d'activité</h1>
            <p class="page-subtitle">Qui se connecte, d'où, les tentatives refusées et les actions sensibles. Chiffres des dernières 24 heures.</p>
        </div>
        <a href="{{ route('audit.export', request()->except('page')) }}" class="btn-secondary">
            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
            Exporter (CSV)
        </a>
    </div>

    {{-- Indicateurs des dernières 24 h --}}
    <div class="mb-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        @foreach($statCards as [$label, $value, $hint, $tone, $icon, $link])
            <a @if($link) href="{{ route('audit.index', $link) }}" @else href="#a-surveiller" @endif class="stat block transition hover:border-gray-300">
                <div class="flex items-start justify-between gap-3">
                    <p class="stat-label">{{ $label }}</p>
                    <span class="stat-icon {{ $tone }}"><svg fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg></span>
                </div>
                <p class="stat-value">{{ $value }}</p>
                <p class="stat-hint hidden sm:block">{{ $hint }}</p>
            </a>
        @endforeach
    </div>

    {{-- À surveiller --}}
    @if($suspiciousIps->isNotEmpty() || $targetedAccounts->isNotEmpty())
        <div id="a-surveiller" class="mb-6 grid gap-4 lg:grid-cols-2">
            @if($suspiciousIps->isNotEmpty())
                <div class="card overflow-hidden border-red-200/80">
                    <div class="card-header bg-red-50/60">
                        <div>
                            <p class="card-title text-red-800">Adresses IP à surveiller</p>
                            <p class="card-subtitle">Beaucoup de connexions refusées depuis la même adresse en 24 h.</p>
                        </div>
                    </div>
                    <ul class="divide-y divide-gray-100">
                        @foreach($suspiciousIps as $row)
                            <li class="flex items-center justify-between gap-3 px-6 py-3 text-sm">
                                <div class="min-w-0">
                                    <a href="{{ route('audit.index', ['ip' => $row->ip]) }}" class="font-mono font-medium text-gray-900 hover:underline">{{ $row->ip }}</a>
                                    <p class="text-xs text-gray-500">{{ $row->emails }} adresse{{ $row->emails > 1 ? 's' : '' }} essayée{{ $row->emails > 1 ? 's' : '' }} · dernier essai {{ \Illuminate\Support\Carbon::parse($row->last_at)->timezone($tz)->format('H:i') }}</p>
                                </div>
                                <span class="badge-red">{{ $row->total }} refus</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if($targetedAccounts->isNotEmpty())
                <div class="card overflow-hidden border-amber-200/80">
                    <div class="card-header bg-amber-50/60">
                        <div>
                            <p class="card-title text-amber-900">Comptes visés</p>
                            <p class="card-subtitle">Plusieurs mauvais mots de passe sur le même compte en 24 h.</p>
                        </div>
                    </div>
                    <ul class="divide-y divide-gray-100">
                        @foreach($targetedAccounts as $row)
                            <li class="flex items-center justify-between gap-3 px-6 py-3 text-sm">
                                <div class="min-w-0">
                                    <a href="{{ route('audit.index', ['q' => $row->email, 'event' => 'auth.failed']) }}" class="truncate font-medium text-gray-900 hover:underline">{{ $row->email }}</a>
                                    <p class="text-xs text-gray-500">depuis {{ $row->ips }} adresse{{ $row->ips > 1 ? 's' : '' }} IP · dernier essai {{ \Illuminate\Support\Carbon::parse($row->last_at)->timezone($tz)->format('H:i') }}</p>
                                </div>
                                <span class="badge-amber">{{ $row->total }} refus</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    {{-- Rubriques --}}
    <div class="mb-4 flex flex-wrap gap-1.5">
        <a href="{{ $tabUrl(null) }}" class="rounded-lg px-3 py-1.5 text-sm font-medium transition {{ ! $currentCat ? 'bg-brand-800 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100' }}">Tout</a>
        @foreach($categories as $key => $label)
            <a href="{{ $tabUrl($key) }}" class="rounded-lg px-3 py-1.5 text-sm font-medium transition {{ $currentCat === $key ? 'bg-brand-800 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100' }}">{{ $label }}</a>
        @endforeach
    </div>

    {{-- Filtres --}}
    <form method="GET" class="filters">
        @if($currentCat)<input type="hidden" name="cat" value="{{ $currentCat }}">@endif
        @if(request('user'))<input type="hidden" name="user" value="{{ request('user') }}">@endif
        <div class="min-w-[12rem] flex-1">
            <label class="label" for="f-q">Personne ou adresse email</label>
            <input id="f-q" name="q" value="{{ request('q') }}" class="input" placeholder="Nom, email…">
        </div>
        <div>
            <label class="label" for="f-event">Événement</label>
            <select id="f-event" name="event" class="input">
                <option value="">Tous</option>
                @foreach($categories as $catKey => $catLabel)
                    <optgroup label="{{ $catLabel }}">
                        @foreach(collect($events)->where('category', $catKey) as $key => $e)
                            <option value="{{ $key }}" @selected(request('event') === $key)>{{ $e['label'] }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
        <div class="w-36">
            <label class="label" for="f-ip">Adresse IP</label>
            <input id="f-ip" name="ip" value="{{ request('ip') }}" class="input font-mono" placeholder="0.0.0.0">
        </div>
        <div>
            <label class="label" for="f-from">Du</label>
            <input id="f-from" type="date" name="from" value="{{ request('from') }}" class="input">
        </div>
        <div>
            <label class="label" for="f-to">Au</label>
            <input id="f-to" type="date" name="to" value="{{ request('to') }}" class="input">
        </div>
        <button class="btn-primary">Filtrer</button>
        @if($filtering)
            <a href="{{ route('audit.index', array_filter(['cat' => $currentCat])) }}" class="btn-ghost">Effacer</a>
        @endif
    </form>

    @if(request('user') && ($who = \App\Models\User::find(request('user'))))
        <div class="alert-info mb-4">Activité de <strong class="font-semibold">{{ $who->full_name }}</strong> uniquement. <a href="{{ route('audit.index', request()->except(['user', 'page'])) }}" class="link ml-auto">Voir tout le monde</a></div>
    @endif

    <div class="card overflow-hidden">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Heure</th>
                        <th>Personne</th>
                        <th>Événement</th>
                        <th>Détail</th>
                        <th>Adresse IP</th>
                        <th>Appareil</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        @php
                            $at = $log->created_at->timezone($tz);
                            $logDay = $at->toDateString();
                            $person = $log->user;
                            $detail = $log->description;
                            if (in_array($log->event, ['members.updated', 'sites.updated'], true) && $log->prop('fields')) {
                                $detail .= ' — '.collect($log->prop('fields'))->map(fn ($f) => $fieldLabels[$f] ?? $f)->unique()->join(', ');
                            }
                        @endphp
                        @if($logDay !== $day)
                            @php $day = $logDay; @endphp
                            <tr class="!bg-gray-50/70 hover:!bg-gray-50/70">
                                <td colspan="6" class="!py-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    {{ $at->isToday() ? 'Aujourd\'hui' : ($at->isYesterday() ? 'Hier' : $at->locale('fr')->isoFormat('dddd D MMMM YYYY')) }}
                                </td>
                            </tr>
                        @endif
                        <tr>
                            <td class="whitespace-nowrap tabular-nums text-gray-500" title="{{ $at->format('d/m/Y H:i:s') }}">{{ $at->format('H:i') }}</td>
                            <td>
                                <div class="flex min-w-[12rem] items-center gap-3">
                                    @if($person)
                                        <a href="{{ route('audit.index', ['user' => $person->id]) }}" class="avatar avatar-sm bg-brand-50 text-brand-700" title="Voir son activité">{{ $person->initials() }}</a>
                                        <div class="min-w-0">
                                            <a href="{{ route('audit.index', ['user' => $person->id]) }}" class="block truncate font-medium text-gray-900 hover:underline">{{ $person->full_name }}</a>
                                            <p class="truncate text-xs text-gray-500">{{ $person->email }}</p>
                                        </div>
                                    @elseif($log->email)
                                        <span class="avatar avatar-sm bg-red-50 text-red-600">?</span>
                                        <div class="min-w-0">
                                            <p class="truncate font-medium text-gray-900">{{ $log->email }}</p>
                                            <p class="text-xs text-gray-500">{{ $log->event === 'account.deleted' ? 'Compte supprimé' : 'Aucun compte à ce nom' }}</p>
                                        </div>
                                    @else
                                        <span class="avatar avatar-sm">—</span>
                                        <span class="text-gray-400">Inconnu</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="badge-{{ $log->tone() }}">{{ $log->label() }}</span>
                                    @if($log->prop('new_ip'))
                                        <span class="badge-amber" title="Première connexion de cette personne depuis cette adresse IP">Nouvelle adresse</span>
                                    @endif
                                </div>
                            </td>
                            <td class="max-w-xs text-gray-600">
                                @if($log->event === 'roles.updated' || $log->event === 'roles.created')
                                    <p class="font-medium text-gray-800">{{ $log->description }}</p>
                                    @php $added = $log->event === 'roles.created' ? (array) $log->prop('permissions', []) : (array) $log->prop('added', []); @endphp
                                    @foreach($added as $p)
                                        <p class="text-xs text-brand-700">+ {{ $permissionLabels[$p] ?? $p }}</p>
                                    @endforeach
                                    @foreach((array) $log->prop('removed', []) as $p)
                                        <p class="text-xs text-red-600">− {{ $permissionLabels[$p] ?? $p }}</p>
                                    @endforeach
                                    @if($log->prop('scope') && $log->event === 'roles.updated')
                                        <p class="text-xs text-amber-700">Périmètre : {{ config('permissions.scopes.'.$log->prop('scope.0').'.label') }} → {{ config('permissions.scopes.'.$log->prop('scope.1').'.label') }}</p>
                                    @endif
                                @else
                                    <span class="line-clamp-2">{{ $detail ?: '—' }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                @if($log->ip)
                                    <a href="{{ route('audit.index', ['ip' => $log->ip]) }}" class="font-mono text-xs text-gray-700 hover:underline" title="Tout ce qui vient de cette adresse">{{ $log->ip }}</a>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-xs text-gray-500" title="{{ $log->user_agent }}">
                                @if($log->device())
                                    <span class="inline-flex items-center gap-1.5">
                                        @if($log->isMobile())
                                            <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/></svg>
                                        @else
                                            <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 01-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0115 18.257V17.25m6-12V15a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 15V5.25m18 0A2.25 2.25 0 0018.75 3H5.25A2.25 2.25 0 003 5.25m18 0V12a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 12V5.25"/></svg>
                                        @endif
                                        {{ $log->device() }}
                                    </span>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">{{ $filtering ? 'Aucun événement pour ces filtres.' : 'Rien pour l\'instant : les prochaines connexions apparaîtront ici.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="card-footer">{{ $logs->links() }}</div>
        @endif
    </div>

    <p class="mt-4 text-xs text-gray-400">Les mots de passe ne sont jamais enregistrés. Le journal est conservé {{ config('audit.retention_days') }} jours, puis effacé automatiquement.</p>
</x-app-layout>
