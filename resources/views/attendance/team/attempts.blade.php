<x-app-layout>
    <x-attendance.nav title="Pointages refusés" subtitle="Chaque tentative refusée (hors zone, GPS imprécis, QR invalide…) est journalisée ici." />

    <form method="GET" class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 mb-6 flex flex-wrap items-end gap-3">
        <label class="text-xs font-semibold text-gray-500">Motif
            <select name="reason" class="mt-1 block rounded-xl border-gray-200 text-sm">
                <option value="">Tous</option>
                @foreach(config('attendance.attempt_reasons') as $key => $label)
                    <option value="{{ $key }}" @selected(request('reason') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        @if($sites->count() > 1)
            <label class="text-xs font-semibold text-gray-500">Site
                <select name="site_id" class="mt-1 block rounded-xl border-gray-200 text-sm">
                    <option value="">Tous</option>
                    @foreach($sites as $s)
                        <option value="{{ $s->id }}" @selected($siteId == $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <button class="px-4 py-2 bg-emerald-600 text-white rounded-xl text-sm font-semibold">Filtrer</button>
    </form>

    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-[10px] uppercase tracking-widest text-gray-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Date</th>
                        <th class="px-5 py-3 text-left">Ouvrier</th>
                        <th class="px-5 py-3 text-left">Site</th>
                        <th class="px-5 py-3 text-left">Action</th>
                        <th class="px-5 py-3 text-left">Motif</th>
                        <th class="px-5 py-3 text-right">Distance</th>
                        <th class="px-5 py-3 text-right">Précision</th>
                        <th class="px-5 py-3 text-left">Carte</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($attempts as $attempt)
                        <tr>
                            <td class="px-5 py-3 whitespace-nowrap">{{ $attempt->created_at->timezone($attempt->site?->tz() ?? config('attendance.default_timezone'))->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3 font-semibold">{{ $attempt->user?->full_name ?? '—' }}</td>
                            <td class="px-5 py-3">{{ $attempt->site?->name ?? '—' }}</td>
                            <td class="px-5 py-3">{{ ['in' => 'Entrée', 'out' => 'Sortie'][$attempt->action] ?? '—' }}</td>
                            <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-lg text-xs font-bold bg-red-50 text-red-600">{{ $attempt->reasonLabel() }}</span></td>
                            <td class="px-5 py-3 text-right">{{ $attempt->distance !== null ? number_format($attempt->distance, 0, ',', ' ').' m' : '—' }}</td>
                            <td class="px-5 py-3 text-right">{{ $attempt->accuracy !== null ? '±'.$attempt->accuracy.' m' : '—' }}</td>
                            <td class="px-5 py-3">
                                @if($attempt->latitude !== null)
                                    <a href="https://www.google.com/maps?q={{ $attempt->latitude }},{{ $attempt->longitude }}" target="_blank" rel="noopener" class="text-xs font-bold text-emerald-600 hover:underline">Voir</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-10 text-center text-gray-400">Aucun pointage refusé.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $attempts->links() }}</div>
</x-app-layout>
