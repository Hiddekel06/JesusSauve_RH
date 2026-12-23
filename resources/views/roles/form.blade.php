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

    {{-- Suppression : une fenêtre de confirmation, avec le choix du rôle de remplacement --}}
    @if($editing && ! $role->is_system)
        <div class="card border-red-200/70">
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
                <button type="button" x-data @click="$dispatch('open-modal', 'delete-role')" class="btn-danger">Supprimer…</button>
            </div>
        </div>

        <x-modal name="delete-role" :show="$errors->has('replacement')" maxWidth="md" focusable>
            <form method="POST" action="{{ route('roles.destroy', $role) }}">
                @csrf @method('DELETE')
                <div class="flex gap-4 p-6">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                    </span>
                    <div class="min-w-0 flex-1 pt-1">
                        <h2 class="text-base font-semibold text-gray-900">Supprimer le rôle « {{ $role->name }} » ?</h2>
                        <p class="mt-1.5 text-sm leading-6 text-gray-600">
                            @if($role->users_count)
                                {{ $role->users_count }} membre(s) ont ce rôle. Choisissez celui qu'ils recevront à la place : leurs droits changeront aussitôt.
                            @else
                                Aucun membre n'a ce rôle. Cette action est définitive.
                            @endif
                        </p>
                        @if($role->users_count)
                            <div class="mt-4">
                                <label class="label" for="r-repl">Nouveau rôle pour ces membres</label>
                                <select id="r-repl" name="replacement" required class="input">
                                    @foreach($replacements as $r)
                                        <option value="{{ $r->slug }}" @selected(old('replacement', \App\Models\Role::DEFAULT) === $r->slug)>{{ $r->name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('replacement')" class="error" />
                            </div>
                        @endif
                    </div>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-gray-100 bg-gray-50/70 px-6 py-4 sm:flex-row sm:justify-end">
                    <button type="button" @click="$dispatch('close-modal', 'delete-role')" class="btn-secondary">Annuler</button>
                    <button type="submit" class="btn bg-red-600 text-white shadow-sm hover:bg-red-700">Supprimer définitivement</button>
                </div>
            </form>
        </x-modal>
    @endif
</x-app-layout>
