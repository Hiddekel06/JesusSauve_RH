<x-app-layout title="Membres">
    <div x-data="{ showModal: false, showImportModal: false }">
        <x-page-header title="Membres" subtitle="Gérez les membres de l'église, leurs rôles et leurs sites.">
            <x-slot name="actions">
                @if(auth()->user()->hasPermission('members.import'))
                <button type="button" @click="showImportModal = true" class="btn-secondary">
                    <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
                    Importer
                </button>
                @endif
                @if(auth()->user()->hasPermission('members.export'))
                <a href="{{ route('members.export', request()->all()) }}" class="btn-secondary">
                    <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                    Exporter
                </a>
                @endif
                @if(auth()->user()->hasPermission('members.create'))
                <button type="button" @click="showModal = true" class="btn-primary">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    Ajouter un membre
                </button>
                @endif
            </x-slot>
        </x-page-header>

        <x-flash :messages="[
            'member-created' => 'Membre ajouté avec succès.',
            'members-imported' => 'Membres importés avec succès.',
        ]" />

        {{-- Filtres --}}
        <form action="{{ route('members.index') }}" method="GET" class="filters">
            <div class="w-full sm:w-64">
                <label class="label" for="f-search">Recherche</label>
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input id="f-search" type="text" name="search" value="{{ request('search') }}" placeholder="Nom, email…" class="input pl-9">
                </div>
            </div>

            @if(auth()->user()->hasChurchScope())
                <div class="w-full sm:w-48">
                    <label class="label" for="f-site">Site</label>
                    <select id="f-site" name="site_id" class="input">
                        <option value="">Tous les sites</option>
                        @foreach($sites as $site)
                            <option value="{{ $site->id }}" {{ request('site_id') == $site->id ? 'selected' : '' }}>{{ $site->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="w-full sm:w-44">
                <label class="label" for="f-role">Rôle</label>
                <select id="f-role" name="role" class="input">
                    <option value="">Tous les rôles</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->slug }}" @selected(request('role') === $role->slug)>{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="btn-primary">Filtrer</button>
                @if(request()->anyFilled(['search', 'site_id', 'role']))
                    <a href="{{ route('members.index') }}" class="btn-ghost">Effacer</a>
                @endif
            </div>
        </form>

        {{-- Liste --}}
        <div class="card overflow-hidden">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Membre</th>
                            <th class="hidden md:table-cell">Contact</th>
                            <th>Site & départements</th>
                            <th>Rôle</th>
                            <th class="text-right"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($members as $member)
                        <tr>
                            <td>
                                <a href="{{ route('members.show', $member) }}" class="flex items-center gap-3">
                                    <span class="avatar">{{ $member->initials() }}</span>
                                    <span class="min-w-0">
                                        <span class="block truncate font-medium text-gray-900">{{ $member->full_name }}</span>
                                        <span class="block text-xs text-gray-500">{{ $member->gender === 'M' ? 'Homme' : 'Femme' }}</span>
                                    </span>
                                </a>
                            </td>
                            <td class="hidden md:table-cell">
                                <p class="text-gray-900">{{ $member->email }}</p>
                                <p class="text-xs text-gray-500">{{ $member->phone ?? 'Aucun téléphone' }}</p>
                            </td>
                            <td>
                                <p class="text-gray-900">{{ $member->site->name ?? 'N/A' }}</p>
                                @if($member->departments->isNotEmpty())
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @foreach($member->departments as $dept)
                                            <span class="badge-gray">{{ $dept->name }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="{{ $member->roleModel?->grantedPermissions()->isNotEmpty() ? 'badge-brand' : 'badge-gray' }}">{{ $member->roleLabel() }}</span>
                            </td>
                            <td class="text-right">
                                <a href="{{ route('members.show', $member) }}" class="btn-ghost btn-sm">Voir</a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="empty">Aucun membre trouvé.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($members->hasPages())
                <div class="card-footer">
                    {{ $members->links() }}
                </div>
            @endif
        </div>

        @if(auth()->user()->hasPermission('members.create'))
            @include('members.partials.create-modal')
        @endif
        @if(auth()->user()->hasPermission('members.import'))
            @include('members.partials.import-modal')
        @endif
    </div>
</x-app-layout>
