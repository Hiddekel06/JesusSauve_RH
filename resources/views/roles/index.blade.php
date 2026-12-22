<x-app-layout title="Rôles et permissions">
    <x-page-header title="Rôles et permissions"
                   subtitle="Définissez ce que chaque rôle peut faire, et sur quel périmètre.">
        <x-slot name="actions">
            <a href="{{ route('roles.create') }}" class="btn-primary">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                Nouveau rôle
            </a>
        </x-slot>
    </x-page-header>

    <x-flash />

    <div class="card overflow-hidden">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Rôle</th>
                        <th>Périmètre</th>
                        <th>Permissions</th>
                        <th>Membres</th>
                        <th class="w-0"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($roles as $role)
                        @php $granted = $role->grantedPermissions()->count(); @endphp
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $role->isSuperAdmin() ? 'bg-brand-600 text-white' : ($granted ? 'bg-brand-50 text-brand-700 ring-1 ring-inset ring-brand-600/10' : 'bg-gray-100 text-gray-500') }}">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-medium text-gray-900">
                                            {{ $role->name }}
                                            @if($role->is_system)
                                                <span class="badge-gray ml-1">Système</span>
                                            @endif
                                        </p>
                                        @if($role->description)
                                            <p class="truncate text-xs text-gray-500">{{ $role->description }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td><span class="{{ $role->scopeRank() >= 2 || $role->isSuperAdmin() ? 'badge-brand' : 'badge-gray' }}">{{ $role->scopeLabel() }}</span></td>
                            <td>
                                @if($role->isSuperAdmin())
                                    <span class="text-sm font-medium text-gray-900">Tous les droits</span>
                                @else
                                    <div class="flex items-center gap-3">
                                        <div class="h-1.5 w-20 overflow-hidden rounded-full bg-gray-100">
                                            <div class="h-full rounded-full bg-brand-700" style="width: {{ $catalogCount ? round($granted / $catalogCount * 100) : 0 }}%"></div>
                                        </div>
                                        <span class="text-xs text-gray-500">{{ $granted }} / {{ $catalogCount }}</span>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('members.index', ['role' => $role->slug]) }}" class="link text-sm">{{ $role->users_count }}</a>
                            </td>
                            <td class="text-right">
                                <a href="{{ route('roles.edit', $role) }}" class="btn-ghost btn-sm">{{ $role->isSuperAdmin() ? 'Voir' : 'Modifier' }}</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <p class="hint mt-4">
        Le <strong>périmètre</strong> limite toutes les permissions du rôle : par exemple, un rôle « Son site » qui peut modifier
        les membres ne modifie que ceux de son site. Une personne ne peut jamais attribuer un rôle qui a plus de droits que le sien.
    </p>
</x-app-layout>
