@php
    $editing = $role->exists;
    $locked = $role->isSuperAdmin();
    $selected = collect(old('permissions', $role->permissions ?? []));
    $groups = config('permissions.groups');
@endphp
<x-app-layout :title="$editing ? $role->name : 'Nouveau rôle'">
    <x-page-header :title="$editing ? $role->name : 'Nouveau rôle'"
                   :subtitle="$editing ? $role->users_count.' membre(s) ont ce rôle.' : 'Donnez un nom au rôle, choisissez son périmètre puis ses permissions.'"
                   :back="route('roles.index')" backLabel="Rôles et permissions" />

    <x-flash />

    @if($locked)
        <div class="alert-info mb-6">
            Le super admin a toujours tous les droits sur toute l'église, et lui seul gère les rôles.
            Ce rôle n'est pas modifiable, pour qu'on ne puisse jamais se retrouver bloqué.
        </div>
    @endif

    <form method="POST" action="{{ $editing ? route('roles.update', $role) : route('roles.store') }}" class="pb-12">
        @csrf
        @if($editing) @method('PUT') @endif

        <fieldset @disabled($locked) class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            {{-- Identité et périmètre --}}
            <div class="space-y-6">
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Rôle</h2></div>
                    <div class="card-body space-y-4">
                        <div>
                            <label class="label" for="r-name">Nom</label>
                            <input id="r-name" name="name" value="{{ old('name', $role->name) }}" required maxlength="60" class="input" placeholder="Ex. Secrétaire">
                            @error('name') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label" for="r-desc">Description <span class="font-normal text-gray-400">(facultatif)</span></label>
                            <input id="r-desc" name="description" value="{{ old('description', $role->description) }}" maxlength="255" class="input" placeholder="À quoi sert ce rôle ?">
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Périmètre</h2>
                            <p class="card-subtitle">Sur qui et sur quoi s'appliquent les permissions.</p>
                        </div>
                    </div>
                    <div class="card-body space-y-2">
                        @foreach(\App\Models\Role::scopes() as $key => $scope)
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 px-3.5 py-3 transition-colors hover:bg-gray-50 has-[:checked]:border-brand-300 has-[:checked]:bg-brand-50/50">
                                <input type="radio" name="scope" value="{{ $key }}" class="mt-0.5 border-gray-300 text-brand-600 focus:ring-brand-500/30"
                                       @checked(old('scope', $locked ? 'church' : $role->scope) === $key)>
                                <span>
                                    <span class="block text-sm font-medium text-gray-900">{{ $scope['label'] }}</span>
                                    <span class="block text-xs text-gray-500">{{ $scope['description'] }}</span>
                                </span>
                            </label>
                        @endforeach
                        @error('scope') <p class="error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Permissions --}}
            <div class="space-y-6 lg:col-span-2">
                @foreach($groups as $groupKey => $group)
                    <div class="card" x-data="{
                            toggleAll(on) { $el.querySelectorAll('input[type=checkbox]').forEach(c => c.checked = on) }
                         }">
                        <div class="card-header">
                            <h2 class="card-title">{{ $group['label'] }}</h2>
                            @unless($locked)
                                <div class="flex gap-1">
                                    <button type="button" @click="toggleAll(true)" class="btn-ghost btn-sm">Tout cocher</button>
                                    <button type="button" @click="toggleAll(false)" class="btn-ghost btn-sm">Aucun</button>
                                </div>
                            @endunless
                        </div>
                        <div class="divide-y divide-gray-100">
                            @foreach($group['permissions'] as $key => $label)
                                <label class="flex cursor-pointer items-center justify-between gap-4 px-6 py-3 transition-colors hover:bg-gray-50/70">
                                    <span class="text-sm text-gray-700">{{ $label }}</span>
                                    <input type="checkbox" name="permissions[]" value="{{ $key }}" class="checkbox h-[18px] w-[18px]"
                                           @checked($locked || $selected->contains($key))>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
                @error('permissions.*') <p class="error">{{ $message }}</p> @enderror

                @unless($locked)
                    <div class="flex justify-end gap-2">
                        <a href="{{ route('roles.index') }}" class="btn-secondary">Annuler</a>
                        <button type="submit" class="btn-primary">{{ $editing ? 'Enregistrer' : 'Créer le rôle' }}</button>
                    </div>
                @endunless
            </div>
        </fieldset>
    </form>

    {{-- Suppression --}}
    @if($editing && ! $role->is_system)
        <div class="card border-red-200/70" x-data="{ open: false }">
            <div class="card-body flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="card-title">Supprimer ce rôle</h2>
                    <p class="card-subtitle">
                        @if($role->users_count)
                            Les {{ $role->users_count }} membre(s) qui l'ont recevront un autre rôle.
                        @else
                            Aucun membre n'a ce rôle.
                        @endif
                    </p>
                </div>
                <button type="button" @click="open = !open" class="btn-danger">Supprimer…</button>
            </div>
            <form x-show="open" x-cloak method="POST" action="{{ route('roles.destroy', $role) }}"
                  class="card-footer flex flex-col gap-3 sm:flex-row sm:items-end"
                  onsubmit="return confirm('Supprimer définitivement le rôle « {{ $role->name }} » ?')">
                @csrf @method('DELETE')
                @if($role->users_count)
                    <div class="flex-1">
                        <label class="label" for="r-repl">Nouveau rôle pour ces membres</label>
                        <select id="r-repl" name="replacement" required class="input">
                            @foreach($replacements as $r)
                                <option value="{{ $r->slug }}" @selected($r->slug === \App\Models\Role::DEFAULT)>{{ $r->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <button type="submit" class="btn-danger">Confirmer la suppression</button>
            </form>
        </div>
    @endif
</x-app-layout>
