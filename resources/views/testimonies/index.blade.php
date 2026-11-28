<x-app-layout>
    <x-testimonies.header :department="$department" title="Témoignages">
        <x-slot name="actions">
            <a href="{{ route('testimonies.exports.excel', [$department] + $filters) }}" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-2xl text-[10px] font-black hover:bg-gray-50 uppercase tracking-widest">Excel</a>
            <a href="{{ route('testimonies.exports.audios', [$department] + $filters) }}" class="px-4 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-2xl text-[10px] font-black hover:bg-gray-50 uppercase tracking-widest">Audios .zip</a>
            <a href="{{ route('testimonies.create', $department) }}" class="px-5 py-2.5 bg-gray-900 text-white rounded-2xl text-[10px] font-black shadow-xl hover:bg-gray-800 uppercase tracking-widest flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Saisir
            </a>
        </x-slot>
    </x-testimonies.header>

    <!-- Recherche -->
    <form method="GET" class="bg-white border border-gray-100 rounded-3xl p-5 shadow-sm mb-6 space-y-4">
        <div class="relative">
            <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Mots-clés (texte, transcription, témoin, référence…)" class="w-full pl-12 pr-4 py-3 border border-gray-100 rounded-2xl bg-gray-50/50 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
        </div>
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
            <select name="status" class="text-xs border-gray-100 rounded-xl bg-gray-50/50 focus:ring-emerald-500">
                <option value="">Statut : actifs</option>
                @foreach (config('testimonies.statuses') as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="category" class="text-xs border-gray-100 rounded-xl bg-gray-50/50 focus:ring-emerald-500">
                <option value="">Toutes catégories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(($filters['category'] ?? '') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <select name="posted_by" class="text-xs border-gray-100 rounded-xl bg-gray-50/50 focus:ring-emerald-500">
                <option value="">Tous les expéditeurs</option>
                @foreach ($posters as $poster)
                    <option value="{{ $poster }}" @selected(($filters['posted_by'] ?? '') === $poster)>{{ $poster }}</option>
                @endforeach
            </select>
            <select name="type" class="text-xs border-gray-100 rounded-xl bg-gray-50/50 focus:ring-emerald-500">
                <option value="">Écrits et audio</option>
                <option value="audio" @selected(($filters['type'] ?? '') === 'audio')>Audio</option>
                <option value="written" @selected(($filters['type'] ?? '') === 'written')>Écrits</option>
            </select>
            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" title="Du" class="text-xs border-gray-100 rounded-xl bg-gray-50/50 focus:ring-emerald-500">
            <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" title="Au" class="text-xs border-gray-100 rounded-xl bg-gray-50/50 focus:ring-emerald-500">
        </div>
        <div class="flex items-center justify-between">
            <a href="{{ route('testimonies.index', [$department, 'status' => 'archived']) }}" class="text-xs font-bold text-slate-500 hover:text-slate-700">Voir les archives →</a>
            <div class="flex items-center gap-3">
                @if (array_filter($filters))
                    <a href="{{ route('testimonies.index', $department) }}" class="text-xs font-bold text-gray-400 hover:text-gray-600">Réinitialiser</a>
                @endif
                <button class="px-5 py-2 bg-emerald-600 text-white rounded-xl text-xs font-black uppercase tracking-widest hover:bg-emerald-700">Filtrer</button>
            </div>
        </div>
    </form>

    <!-- Liste -->
    <div class="bg-white border border-gray-100 rounded-3xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[10px] font-black uppercase tracking-widest text-gray-400 border-b border-gray-50">
                        <th class="px-6 py-3">Référence</th>
                        <th class="px-6 py-3">Témoin</th>
                        <th class="px-6 py-3 hidden md:table-cell">Extrait</th>
                        <th class="px-6 py-3">Catégorie</th>
                        <th class="px-6 py-3">Statut</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse ($testimonies as $testimony)
                        <tr class="hover:bg-emerald-50/30 cursor-pointer" onclick="window.location='{{ route('testimonies.show', [$department, $testimony]) }}'">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <p class="font-bold text-gray-900">{{ $testimony->reference }}</p>
                                <p class="text-[11px] text-gray-500">{{ $testimony->received_at->format('d/m/Y') }}</p>
                            </td>
                            <td class="px-6 py-4">
                                <p class="font-medium text-gray-900">{{ $testimony->witness_name ?: '—' }}</p>
                                <p class="text-[11px] text-gray-500 flex items-center gap-1">
                                    @if ($testimony->audios_count) 🎙️ {{ $testimony->audios_count }} vocal(aux) @else ✍️ Écrit @endif
                                    · {{ $testimony->posted_by }}
                                </p>
                            </td>
                            <td class="px-6 py-4 hidden md:table-cell text-xs text-gray-600 max-w-md">
                                {{ \Illuminate\Support\Str::limit($testimony->content, 110) ?: '—' }}
                            </td>
                            <td class="px-6 py-4">@include('testimonies.partials.category-badge', ['category' => $testimony->category])</td>
                            <td class="px-6 py-4">@include('testimonies.partials.status-badge', ['status' => $testimony->status])</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-16 text-center text-gray-400">Aucun témoignage ne correspond.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $testimonies->links() }}</div>
    </div>
</x-app-layout>
