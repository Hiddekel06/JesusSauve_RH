<x-app-layout title="Sites">
    <div x-data="{
        showModal: false,
        showEditModal: false,
        editingSite: { id: '', name: '', country_id: '', address: '', is_headquarters: false }
    }">
        <x-page-header title="Sites" subtitle="Les lieux et campus de l'église.">
            @if(auth()->user()->hasPermission('sites.manage') && auth()->user()->hasChurchScope())
                <x-slot name="actions">
                    <button type="button" @click="showModal = true" class="btn-primary">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        Créer un site
                    </button>
                </x-slot>
            @endif
        </x-page-header>

        <x-flash :messages="[
            'site-created' => 'Site créé avec succès.',
            'site-updated' => 'Site mis à jour avec succès.',
        ]" />

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach($sites as $site)
            <div class="card flex flex-col transition-colors hover:border-gray-300">
                <div class="flex-1 p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-white p-1">
                            @if($site->logo_path)
                                <img src="{{ asset('storage/' . $site->logo_path) }}" class="h-full w-full object-contain" alt="Logo">
                            @else
                                <img src="{{ asset('images/LogoJS.png') }}" class="h-full w-full object-contain" alt="Logo par défaut">
                            @endif
                        </div>
                        <div class="flex items-center gap-1">
                            @if($site->is_headquarters)
                                <span class="badge-brand">Siège national</span>
                            @endif
                            @if(auth()->user()->hasPermission('sites.manage'))
                            <button type="button" title="Modifier le site" @click="
                                editingSite = {
                                    id: '{{ $site->id }}',
                                    name: '{{ addslashes($site->name) }}',
                                    country_id: '{{ $site->country_id }}',
                                    address: '{{ addslashes($site->address) }}',
                                    is_headquarters: {{ $site->is_headquarters ? 'true' : 'false' }}
                                };
                                showEditModal = true;
                            " class="btn-ghost btn-icon">
                                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/></svg>
                            </button>
                            @endif
                        </div>
                    </div>

                    <h3 class="mt-4 font-semibold text-gray-900">{{ $site->name }}</h3>
                    <p class="mt-1 flex items-start gap-1.5 text-sm text-gray-500">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                        {{ $site->address ? $site->address . ', ' : '' }}{{ $site->country->name ?? 'Pays non défini' }}
                    </p>

                    <dl class="mt-5 grid grid-cols-2 gap-4 border-t border-gray-100 pt-4">
                        <div>
                            <dt class="text-xs text-gray-500">Membres</dt>
                            <dd class="text-lg font-semibold text-gray-900">{{ $site->users_count }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-500">Départements</dt>
                            <dd class="text-lg font-semibold text-gray-900">{{ $site->departments_count }}</dd>
                        </div>
                    </dl>
                </div>

                <a href="{{ route('sites.show', $site) }}" class="group flex items-center justify-between border-t border-gray-100 px-5 py-3 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 hover:text-gray-900">
                    Gérer le site
                    <svg class="h-4 w-4 text-gray-400 transition-transform group-hover:translate-x-0.5 group-hover:text-brand-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                </a>
            </div>
            @endforeach
        </div>

        {{-- Création d'un site --}}
        <div x-show="showModal" class="fixed inset-0 z-[100] overflow-y-auto" x-cloak>
            <div class="flex min-h-screen items-end justify-center px-4 pb-6 pt-10 sm:items-center">
                <div x-show="showModal" x-transition.opacity @click="showModal = false" class="fixed inset-0 bg-gray-900/40 backdrop-blur-[2px]"></div>
                <div x-show="showModal" x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     class="relative w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200/80 bg-white text-left shadow-pop">
                    <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                        <h3 class="text-base font-semibold text-gray-900">Créer un site</h3>
                        <button type="button" @click="showModal = false" class="btn-ghost btn-icon" aria-label="Fermer"><svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>
                    <form action="{{ route('sites.store') }}" method="POST">
                        @csrf
                        <div class="space-y-5 px-6 py-5">
                            <div><label class="label">Nom du site</label><input type="text" name="name" required class="input"></div>
                            <div>
                                <label class="label">Pays</label>
                                <select name="country_id" required class="input">
                                    <option value="">Sélectionnez un pays</option>
                                    @foreach($countries as $country)
                                        <option value="{{ $country->id }}">{{ $country->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div><label class="label">Adresse</label><input type="text" name="address" class="input"></div>
                            <label class="flex cursor-pointer items-center gap-2"><input type="checkbox" name="is_headquarters" value="1" class="checkbox"><span class="text-sm text-gray-700">Définir comme siège national</span></label>
                        </div>
                        <div class="flex items-center justify-end gap-2 border-t border-gray-100 bg-gray-50/60 px-6 py-4">
                            <button type="button" @click="showModal = false" class="btn-ghost">Annuler</button>
                            <button type="submit" class="btn-primary">Créer le site</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Modification d'un site --}}
        <div x-show="showEditModal" class="fixed inset-0 z-[100] overflow-y-auto" x-cloak>
            <div class="flex min-h-screen items-end justify-center px-4 pb-6 pt-10 sm:items-center">
                <div x-show="showEditModal" x-transition.opacity @click="showEditModal = false" class="fixed inset-0 bg-gray-900/40 backdrop-blur-[2px]"></div>
                <div x-show="showEditModal" x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     class="relative w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200/80 bg-white text-left shadow-pop">
                    <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                        <h3 class="text-base font-semibold text-gray-900">Modifier le site</h3>
                        <button type="button" @click="showEditModal = false" class="btn-ghost btn-icon" aria-label="Fermer"><svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>
                    <form :action="'/sites/' + editingSite.id" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <div class="space-y-5 px-6 py-5">
                            <div>
                                <label class="label">Logo du site</label>
                                <input type="file" name="logo" class="block w-full text-sm text-gray-500 file:mr-3 file:rounded-lg file:border file:border-gray-200 file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-50">
                            </div>
                            <div><label class="label">Nom du site</label><input type="text" name="name" x-model="editingSite.name" required class="input"></div>
                            <div>
                                <label class="label">Pays</label>
                                <select name="country_id" x-model="editingSite.country_id" required class="input">
                                    @foreach($countries as $country)
                                        <option value="{{ $country->id }}">{{ $country->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div><label class="label">Adresse</label><input type="text" name="address" x-model="editingSite.address" class="input"></div>
                            <label class="flex cursor-pointer items-center gap-2"><input type="checkbox" name="is_headquarters" x-model="editingSite.is_headquarters" value="1" class="checkbox"><span class="text-sm text-gray-700">Définir comme siège national</span></label>
                        </div>
                        <div class="flex items-center justify-end gap-2 border-t border-gray-100 bg-gray-50/60 px-6 py-4">
                            <button type="button" @click="showEditModal = false" class="btn-ghost">Annuler</button>
                            <button type="submit" class="btn-primary">Mettre à jour</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
