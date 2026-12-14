<x-app-layout title="Témoignages">
    <x-testimonies.header :department="$department" title="Témoignages">
        <x-slot name="actions">
            <a href="{{ route('testimonies.exports.excel', [$department] + $filters) }}" class="btn-secondary">Excel</a>
            <a href="{{ route('testimonies.exports.audios', [$department] + $filters) }}" class="btn-secondary">Audios .zip</a>
            <a href="{{ route('testimonies.create', $department) }}" class="btn-primary">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                Saisir
            </a>
        </x-slot>
    </x-testimonies.header>

    {{-- Recherche --}}
    <form method="GET" class="card mb-6 space-y-4 p-4">
        <div class="relative">
            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Mots-clés (texte, transcription, témoin, référence…)" class="input pl-9">
        </div>
        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-6">
            <select name="status" class="input" aria-label="Statut">
                <option value="">Statut : actifs</option>
                @foreach (config('testimonies.statuses') as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="category" class="input" aria-label="Catégorie">
                <option value="">Toutes catégories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(($filters['category'] ?? '') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <select name="posted_by" class="input" aria-label="Expéditeur">
                <option value="">Tous les expéditeurs</option>
                @foreach ($posters as $poster)
                    <option value="{{ $poster }}" @selected(($filters['posted_by'] ?? '') === $poster)>{{ $poster }}</option>
                @endforeach
            </select>
            <select name="type" class="input" aria-label="Type">
                <option value="">Écrits et audio</option>
                <option value="audio" @selected(($filters['type'] ?? '') === 'audio')>Audio</option>
                <option value="written" @selected(($filters['type'] ?? '') === 'written')>Écrits</option>
            </select>
            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" title="Du" aria-label="Du" class="input">
            <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" title="Au" aria-label="Au" class="input">
        </div>
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('testimonies.index', [$department, 'status' => 'archived']) }}" class="text-sm text-gray-500 hover:text-gray-800">Voir les archives →</a>
            <div class="flex items-center gap-2">
                @if (array_filter($filters))
                    <a href="{{ route('testimonies.index', $department) }}" class="btn-ghost">Réinitialiser</a>
                @endif
                <button class="btn-primary">Filtrer</button>
            </div>
        </div>
    </form>

    {{-- Liste --}}
    <div class="card overflow-hidden">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Témoin</th>
                        <th class="hidden md:table-cell">Extrait</th>
                        <th>Catégorie</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($testimonies as $testimony)
                        <tr class="cursor-pointer" onclick="window.location='{{ route('testimonies.show', [$department, $testimony]) }}'">
                            <td class="whitespace-nowrap">
                                <a href="{{ route('testimonies.show', [$department, $testimony]) }}" class="font-medium text-gray-900 hover:text-brand-700">{{ $testimony->reference }}</a>
                                <p class="text-xs text-gray-500">{{ $testimony->received_at->format('d/m/Y') }}</p>
                            </td>
                            <td>
                                <p class="font-medium text-gray-900">{{ $testimony->witness_name ?: '—' }}</p>
                                <p class="text-xs text-gray-500">
                                    @if ($testimony->audios_count) {{ $testimony->audios_count }} vocal(aux) @else Écrit @endif
                                    · {{ $testimony->posted_by }}
                                </p>
                            </td>
                            <td class="hidden max-w-md text-xs text-gray-600 md:table-cell">
                                {{ \Illuminate\Support\Str::limit($testimony->content, 110) ?: '—' }}
                            </td>
                            <td>@include('testimonies.partials.category-badge', ['category' => $testimony->category])</td>
                            <td>@include('testimonies.partials.status-badge', ['status' => $testimony->status])</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">Aucun témoignage ne correspond.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($testimonies->hasPages())
            <div class="card-footer">{{ $testimonies->links() }}</div>
        @endif
    </div>
</x-app-layout>
