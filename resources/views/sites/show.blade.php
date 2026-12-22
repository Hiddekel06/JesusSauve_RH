<x-app-layout :title="$site->name">
    <div x-data="{ showDeptModal: false }">
        <a href="{{ route('sites.index') }}" class="back-link">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
            Retour aux sites
        </a>

        {{-- En-tête du site --}}
        <div class="page-header">
            <div class="flex min-w-0 items-center gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-gray-200 bg-white p-1.5 shadow-card">
                    @if($site->logo_path)
                        <img src="{{ asset('storage/' . $site->logo_path) }}" class="h-full w-full object-contain" alt="Logo">
                    @else
                        <img src="{{ asset('images/LogoJS.png') }}" class="h-full w-full object-contain" alt="Logo par défaut">
                    @endif
                </div>
                <div class="min-w-0">
                    <h1 class="page-title truncate">{{ $site->name }}</h1>
                    <p class="page-subtitle truncate">{{ $site->address ? $site->address.', ' : '' }}{{ $site->country->name ?? 'Pays non défini' }}</p>
                </div>
            </div>
            @if(auth()->user()->hasPermission('departments.manage') && in_array(auth()->user()->accessScope(), ['church', 'site'], true))
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="showDeptModal = true" class="btn-primary">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        Nouveau département
                    </button>
                </div>
            @endif
        </div>

        <x-flash :messages="['department-created' => 'Département ajouté avec succès.']" />

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            {{-- Départements --}}
            <div class="space-y-4 lg:col-span-2">
                <h2 class="text-base font-semibold text-gray-900">Départements</h2>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @forelse($site->departments as $dept)
                    <div class="card flex flex-col p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-sm font-semibold text-gray-600">{{ mb_substr($dept->name, 0, 1) }}</span>
                                <div class="min-w-0">
                                    <h3 class="truncate font-medium text-gray-900">{{ $dept->name }}</h3>
                                    <p class="text-xs text-gray-500">{{ $dept->users_count }} membre(s)</p>
                                </div>
                            </div>
                            @if($dept->type)
                                <span class="badge-gray shrink-0">{{ $dept->type->name }}</span>
                            @endif
                        </div>
                        <p class="mt-3 line-clamp-2 flex-1 text-sm text-gray-500">{{ $dept->description ?? 'Aucune description fournie.' }}</p>

                        @php
                            $isIntercession = $dept->type && $dept->type->slug === 'intercession';
                            $hasTestimonies = $dept->hasFeature(config('testimonies.feature')) && Gate::allows('testimonies.access', $dept);
                        @endphp
                        @if($isIntercession || $hasTestimonies)
                            <div class="mt-4 flex flex-wrap gap-2 border-t border-gray-100 pt-4">
                                @if($isIntercession)
                                    <a href="{{ route('intercession.index', $dept) }}" class="btn-secondary btn-sm">
                                        Ouvrir l'intercession
                                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                                    </a>
                                @endif
                                @if($hasTestimonies)
                                    <a href="{{ route('testimonies.dashboard', $dept) }}" class="btn-secondary btn-sm">
                                        Témoignages
                                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                    @empty
                    <div class="card col-span-full border-dashed p-10 text-center text-sm text-gray-500">
                        Aucun département pour le moment.
                    </div>
                    @endforelse
                </div>
            </div>

            {{-- Aperçu --}}
            <div>
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Aperçu du site</h2>
                    </div>
                    <dl class="divide-y divide-gray-100 text-sm">
                        <div class="flex items-center justify-between px-5 py-3">
                            <dt class="text-gray-500">Membres</dt>
                            <dd class="font-semibold text-gray-900">{{ $site->users_count ?? $site->users()->count() }}</dd>
                        </div>
                        <div class="flex items-center justify-between px-5 py-3">
                            <dt class="text-gray-500">Départements</dt>
                            <dd class="font-semibold text-gray-900">{{ $site->departments->count() }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>

        {{-- Nouveau département --}}
        <div x-show="showDeptModal" class="fixed inset-0 z-[100] overflow-y-auto" x-cloak>
            <div class="flex min-h-screen items-end justify-center px-4 pb-6 pt-10 sm:items-center">
                <div x-show="showDeptModal" x-transition.opacity @click="showDeptModal = false" class="fixed inset-0 bg-gray-900/40 backdrop-blur-[2px]"></div>

                <div x-show="showDeptModal" x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     class="relative w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200/80 bg-white text-left shadow-pop">
                    <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                        <h3 class="text-base font-semibold text-gray-900">Nouveau département</h3>
                        <button type="button" @click="showDeptModal = false" class="btn-ghost btn-icon" aria-label="Fermer"><svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>

                    <form action="{{ route('departments.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="site_id" value="{{ $site->id }}">

                        <div class="space-y-5 px-6 py-5">
                            <div>
                                <label for="dept_name" class="label">Nom du département</label>
                                <input type="text" name="name" id="dept_name" required placeholder="ex : Louange, Accueil…" class="input">
                            </div>

                            <div>
                                <label for="dept_type" class="label">Type de département</label>
                                <select name="department_type_id" id="dept_type" class="input">
                                    <option value="">Sélectionnez un type (optionnel)</option>
                                    @foreach($departmentTypes as $type)
                                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                                    @endforeach
                                </select>
                                <p class="hint">Le type active des fonctionnalités spécifiques (ex. témoignages pour Technique & Média).</p>
                            </div>

                            <div>
                                <label for="description" class="label">Description / objectif</label>
                                <textarea name="description" id="description" rows="3" class="input"></textarea>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 border-t border-gray-100 bg-gray-50/60 px-6 py-4">
                            <button type="button" @click="showDeptModal = false" class="btn-ghost">Annuler</button>
                            <button type="submit" class="btn-primary">Créer le département</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
