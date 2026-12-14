<x-app-layout title="Pointages refusés">
    <x-attendance.nav title="Pointages refusés" subtitle="Chaque tentative refusée (hors zone, GPS imprécis, QR invalide…) est conservée ici." />

    <form method="GET" class="filters">
        <div>
            <label class="label" for="f-reason">Motif</label>
            <select id="f-reason" name="reason" class="input">
                <option value="">Tous</option>
                @foreach(config('attendance.attempt_reasons') as $key => $label)
                    <option value="{{ $key }}" @selected(request('reason') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        @if($sites->count() > 1)
            <div>
                <label class="label" for="f-site">Site</label>
                <select id="f-site" name="site_id" class="input">
                    <option value="">Tous</option>
                    @foreach($sites as $s)
                        <option value="{{ $s->id }}" @selected($siteId == $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <button class="btn-primary">Filtrer</button>
    </form>

    <div class="card overflow-hidden">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Ouvrier</th>
                        <th>Site</th>
                        <th>Action</th>
                        <th>Motif</th>
                        <th class="!text-right">Distance</th>
                        <th class="!text-right">Précision</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attempts as $attempt)
                        <tr>
                            <td class="whitespace-nowrap text-gray-500">{{ $attempt->created_at->timezone($attempt->site?->tz() ?? config('attendance.default_timezone'))->format('d/m/Y H:i') }}</td>
                            <td class="font-medium text-gray-900">{{ $attempt->user?->full_name ?? '—' }}</td>
                            <td>{{ $attempt->site?->name ?? '—' }}</td>
                            <td>{{ ['in' => 'Entrée', 'out' => 'Sortie'][$attempt->action] ?? '—' }}</td>
                            <td><span class="badge-red">{{ $attempt->reasonLabel() }}</span></td>
                            <td class="text-right">{{ $attempt->distance !== null ? number_format($attempt->distance, 0, ',', ' ').' m' : '—' }}</td>
                            <td class="text-right">{{ $attempt->accuracy !== null ? '±'.$attempt->accuracy.' m' : '—' }}</td>
                            <td class="text-right">
                                @if($attempt->latitude !== null)
                                    <a href="https://www.google.com/maps?q={{ $attempt->latitude }},{{ $attempt->longitude }}" target="_blank" rel="noopener" class="btn-ghost btn-sm">Carte</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty">Aucun pointage refusé.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($attempts->hasPages())
            <div class="card-footer">{{ $attempts->links() }}</div>
        @endif
    </div>
</x-app-layout>
