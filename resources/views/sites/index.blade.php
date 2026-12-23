@php
    $canCreate = auth()->user()->hasPermission('sites.manage') && auth()->user()->hasChurchScope();
    $canEdit = auth()->user()->hasPermission('sites.manage');
    $siteData = $sites->mapWithKeys(fn ($s) => [$s->id => [
        'id' => $s->id,
        'name' => $s->name,
        'country_id' => (string) $s->country_id,
        'address' => $s->address,
        'is_headquarters' => $s->is_headquarters,
        'latitude' => $s->latitude,
        'longitude' => $s->longitude,
        'logo' => $s->logo_path ? asset('storage/'.$s->logo_path) : null,
        'url' => route('sites.update', $s),
    ]]);
@endphp
<x-app-layout title="Sites">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <div x-data="sitesPage(@js($siteData), @js(route('sites.store')))">
        <x-page-header title="Sites" subtitle="Les lieux où l'église est implantée.">
            @if($canCreate)
                <x-slot name="actions">
                    <button type="button" @click="openCreate()" class="btn-primary">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        Nouveau site
                    </button>
                </x-slot>
            @endif
        </x-page-header>

        <x-flash :messages="[
            'site-created' => 'Site créé avec succès.',
            'site-updated' => 'Site mis à jour avec succès.',
        ]" />

        {{-- Trois rubriques : la liste des sites, la carte du monde (visuel) et la carte opérationnelle de Dakar --}}
        <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="inline-flex self-start rounded-xl border border-gray-200 bg-white p-1 shadow-sm">
            <button type="button" @click="setTab('sites')" :class="tab === 'sites' ? 'bg-brand-800 text-white shadow-sm' : 'text-gray-600 hover:text-gray-900'"
                    class="flex items-center gap-1.5 whitespace-nowrap rounded-lg px-3 py-2 text-sm font-medium transition sm:gap-2 sm:px-4">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/></svg>
                Les sites <span class="rounded-full px-1.5 text-xs" :class="tab === 'sites' ? 'bg-white/20' : 'bg-gray-100'">{{ $sites->count() }}</span>
            </button>
            <button type="button" @click="setTab('carte')" :class="tab === 'carte' ? 'bg-brand-800 text-white shadow-sm' : 'text-gray-600 hover:text-gray-900'"
                    class="flex items-center gap-1.5 whitespace-nowrap rounded-lg px-3 py-2 text-sm font-medium transition sm:gap-2 sm:px-4">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-1.605.42-3.113 1.157-4.418"/></svg>
                La carte
            </button>
            <button type="button" @click="setTab('dakar')" :class="tab === 'dakar' ? 'bg-brand-800 text-white shadow-sm' : 'text-gray-600 hover:text-gray-900'"
                    class="flex items-center gap-1.5 whitespace-nowrap rounded-lg px-3 py-2 text-sm font-medium transition sm:gap-2 sm:px-4">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 00-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z"/></svg>
                Dakar
            </button>
        </div>

        {{-- Matthieu 28:19, Louis Segond --}}
        <figure class="max-w-md border-l-2 border-[#1d5fa8]/40 pl-4 lg:text-right lg:border-l-0 lg:border-r-2 lg:pl-0 lg:pr-4">
            <blockquote class="font-serif text-[15px] italic leading-snug text-gray-700">« Allez, faites de toutes les nations des disciples, les baptisant au nom du Père, du Fils et du Saint Esprit. »</blockquote>
            <figcaption class="mt-1 text-xs font-medium uppercase tracking-wider text-[#1d5fa8]">Matthieu 28:19</figcaption>
        </figure>
        </div>

        {{-- Rubrique 2 : la carte --}}
        <div x-show="tab === 'carte'" x-cloak>
            @include('sites.partials.globe')
        </div>

        {{-- Rubrique 3 : Dakar, commune par commune --}}
        <div x-show="tab === 'dakar'" x-cloak>
            @include('sites.partials.dakar')
        </div>

        {{-- Rubrique 1 : les sites --}}
        <div x-show="tab === 'sites'">
        @if($sites->count() > 3)
            <div class="mb-5 flex items-center gap-3">
                <div class="relative w-full max-w-xs">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input type="search" x-model="filter" class="input pl-9" placeholder="Rechercher un site, un pays…">
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
            @foreach($sites as $site)
                @php
                    $code = strtolower($site->country->code ?? '');
                    $located = $site->isLocated();
                @endphp
                <article x-show="matches(@js(mb_strtolower($site->name.' '.($site->country->name ?? '').' '.$site->address)))"
                         class="group flex flex-col overflow-hidden rounded-2xl border border-gray-200/70 bg-white shadow-card transition duration-200 hover:-translate-y-0.5 hover:shadow-pop">
                    {{-- Bandeau : carte si le site est placé, motif sinon --}}
                    <div class="relative isolate h-40 overflow-hidden bg-brand-900">
                        @if($located)
                            <div class="site-map pointer-events-none absolute inset-0" x-init="miniMap($el, {{ $site->latitude }}, {{ $site->longitude }})"></div>
                        @else
                            <div class="absolute inset-0 opacity-[0.08]" style="background-image: radial-gradient(#fff 1px, transparent 1px); background-size: 14px 14px;"></div>
                            <div class="absolute inset-0 flex flex-col items-center justify-center text-white/70">
                                <svg class="h-9 w-9 text-white/30" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 00-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z"/></svg>
                                <p class="mt-2 text-xs font-medium">Emplacement non placé sur la carte</p>
                                @if($canEdit)
                                    <button type="button" @click="openEdit({{ $site->id }})" class="mt-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-white ring-1 ring-white/20 transition hover:bg-white/20">Placer sur la carte</button>
                                @endif
                            </div>
                        @endif

                        <div class="absolute inset-x-3 top-3 z-[500] flex items-start justify-between">
                            @if($site->is_headquarters)
                                <span class="inline-flex items-center gap-1 rounded-full bg-white/95 px-2.5 py-1 text-[11px] font-semibold text-brand-900 shadow-sm">
                                    <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 20 20"><path d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401z"/></svg>
                                    Siège national
                                </span>
                            @else
                                <span></span>
                            @endif
                            @if($canEdit)
                                <button type="button" title="Modifier le site" @click="openEdit({{ $site->id }})"
                                        class="flex h-8 w-8 items-center justify-center rounded-full bg-white/95 text-gray-700 shadow-sm transition hover:bg-white hover:text-gray-900">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125"/></svg>
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="relative flex flex-1 flex-col px-5 pb-5">
                        <div class="-mt-8 mb-3 flex items-end justify-between gap-3">
                            <div class="relative z-[500] flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-white p-1.5 shadow-md ring-4 ring-white">
                                <img src="{{ $site->logo_path ? asset('storage/'.$site->logo_path) : asset('images/LogoJS.png') }}" class="h-full w-full object-contain" alt="">
                            </div>
                            @if($site->country)
                                <span class="mb-1 inline-flex items-center gap-1.5 rounded-full border border-gray-200 bg-white px-2.5 py-1 text-xs font-medium text-gray-700">
                                    @if($code)<img src="https://flagcdn.com/w40/{{ $code }}.png" class="h-3 w-[18px] rounded-[2px] object-cover" alt="">@endif
                                    {{ $site->country->name }}
                                </span>
                            @endif
                        </div>

                        <h3 class="text-lg font-semibold leading-snug text-gray-900">{{ $site->name }}</h3>
                        <p class="mt-1 flex items-start gap-1.5 text-sm {{ $site->address ? 'text-gray-500' : 'italic text-gray-400' }}">
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                            <span class="line-clamp-2">{{ $site->address ?: 'Adresse non renseignée' }}</span>
                        </p>

                        <dl class="mt-5 grid grid-cols-3 divide-x divide-gray-200/70 rounded-xl bg-gray-50 py-3 text-center">
                            <div>
                                <dd class="text-lg font-semibold text-gray-900">{{ $site->users_count }}</dd>
                                <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-500">Membres</dt>
                            </div>
                            <div>
                                <dd class="text-lg font-semibold text-gray-900">{{ $site->departments_count }}</dd>
                                <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-500">Départements</dt>
                            </div>
                            <div>
                                <dd class="flex h-7 items-center justify-center">
                                    <span class="inline-flex items-center gap-1.5 text-sm font-semibold {{ $site->attendance_enabled ? 'text-brand-800' : 'text-gray-400' }}">
                                        <span class="h-2 w-2 rounded-full {{ $site->attendance_enabled ? 'bg-brand-600' : 'bg-gray-300' }}"></span>
                                        {{ $site->attendance_enabled ? 'Actif' : 'Coupé' }}
                                    </span>
                                </dd>
                                <dt class="text-[11px] font-medium uppercase tracking-wide text-gray-500">Pointage</dt>
                            </div>
                        </dl>

                        <div class="mt-5 flex items-center gap-2">
                            <a href="{{ route('sites.show', $site) }}" class="btn-primary flex-1 justify-center">
                                Ouvrir le site
                                <svg class="h-4 w-4 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                            </a>
                            @if($located)
                                <a href="https://www.google.com/maps/dir/?api=1&destination={{ $site->latitude }},{{ $site->longitude }}" target="_blank" rel="noopener"
                                   class="btn-secondary" title="Itinéraire vers ce site">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/></svg>
                                    Itinéraire
                                </a>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <p x-show="filter && !anyMatch" x-cloak class="mt-6 text-center text-sm text-gray-500">Aucun site ne correspond à « <span x-text="filter"></span> ».</p>
        </div>

        {{-- Création / modification d'un site --}}
        <div x-show="modal" class="fixed inset-0 z-[1000] overflow-y-auto" x-cloak @keydown.escape.window="modal = false">
            <div class="flex min-h-screen items-end justify-center px-4 pb-6 pt-10 sm:items-center">
                <div x-show="modal" x-transition.opacity @click="modal = false" class="fixed inset-0 bg-gray-900/40 backdrop-blur-[2px]"></div>
                <div x-show="modal" x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     class="relative w-full max-w-3xl overflow-hidden rounded-2xl border border-gray-200/80 bg-white text-left shadow-pop">
                    <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                        <h3 class="text-base font-semibold text-gray-900" x-text="form.id ? 'Modifier le site' : 'Nouveau site'"></h3>
                        <button type="button" @click="modal = false" class="btn-ghost btn-icon" aria-label="Fermer"><svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>
                    <form :action="form.id ? form.url : storeUrl" method="POST" enctype="multipart/form-data">
                        @csrf
                        <template x-if="form.id"><input type="hidden" name="_method" value="PUT"></template>
                        <input type="hidden" name="latitude" :value="form.latitude ?? ''">
                        <input type="hidden" name="longitude" :value="form.longitude ?? ''">

                        <div class="grid grid-cols-1 md:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)]">
                            <div class="space-y-4 px-6 py-5">
                                <div class="flex items-center gap-4">
                                    <label class="relative flex h-16 w-16 shrink-0 cursor-pointer items-center justify-center overflow-hidden rounded-2xl border border-dashed border-gray-300 bg-gray-50 p-1.5 transition hover:border-brand-600" title="Changer le logo">
                                        <img :src="logoPreview || form.logo || @js(asset('images/LogoJS.png'))" class="h-full w-full object-contain" alt="">
                                        <input type="file" name="logo" accept="image/*" class="sr-only" @change="logoPreview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null">
                                    </label>
                                    <div class="text-xs text-gray-500"><span class="font-medium text-gray-700">Logo du site</span><br>Cliquez sur l'image pour le changer.</div>
                                </div>
                                <div><label class="label" for="s-name">Nom du site</label><input id="s-name" type="text" name="name" x-model="form.name" required class="input" placeholder="Ex. Jésus Sauve Thiès"></div>
                                <div>
                                    <label class="label" for="s-country">Pays</label>
                                    <select id="s-country" name="country_id" x-model="form.country_id" required class="input">
                                        <option value="">Choisir un pays</option>
                                        @foreach($countries as $country)
                                            <option value="{{ $country->id }}">{{ $country->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div><label class="label" for="s-address">Adresse</label><input id="s-address" type="text" name="address" x-model="form.address" class="input" placeholder="Quartier, rue, ville"></div>
                                <label class="flex cursor-pointer items-center gap-2"><input type="checkbox" name="is_headquarters" value="1" x-model="form.is_headquarters" class="checkbox"><span class="text-sm text-gray-700">Siège national</span></label>
                            </div>

                            {{-- Emplacement exact --}}
                            <div class="border-t border-gray-100 bg-gray-50/60 px-6 py-5 md:border-l md:border-t-0">
                                <p class="label">Emplacement exact</p>
                                <div class="relative mb-2">
                                    <input type="search" x-model="query" @keydown.enter.prevent="search()" class="input pr-24" placeholder="Rechercher une adresse…">
                                    <button type="button" @click="search()" :disabled="searching" class="btn-secondary btn-sm absolute right-1.5 top-1/2 -translate-y-1/2" x-text="searching ? '…' : 'Chercher'"></button>
                                    <div x-show="results.length" x-cloak @click.outside="results = []" class="absolute z-[1100] mt-1 max-h-56 w-full overflow-y-auto rounded-xl border border-gray-200 bg-white p-1 shadow-pop">
                                        <template x-for="r in results" :key="r.place_id">
                                            <button type="button" @click="pick(r)" class="block w-full rounded-lg px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-50" x-text="r.display_name"></button>
                                        </template>
                                    </div>
                                </div>
                                <p x-show="searchError" x-cloak class="mb-2 text-xs text-red-600" x-text="searchError"></p>
                                <div x-ref="pickerMap" class="site-map isolate h-64 overflow-hidden rounded-xl border border-gray-200 md:h-72"></div>
                                <div class="mt-2 flex items-center justify-between gap-2 text-xs text-gray-500">
                                    <span x-show="form.latitude" x-text="`Placé : ${Number(form.latitude).toFixed(5)}, ${Number(form.longitude).toFixed(5)}`"></span>
                                    <span x-show="!form.latitude">Cliquez sur la carte pour placer le site.</span>
                                    <button type="button" x-show="form.latitude" @click="clearPoint()" class="link text-xs">Retirer</button>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 border-t border-gray-100 bg-white px-6 py-4">
                            <button type="button" @click="modal = false" class="btn-ghost">Annuler</button>
                            <button type="submit" class="btn-primary" x-text="form.id ? 'Enregistrer' : 'Créer le site'"></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        const SITE_TILES = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
        const SITE_ATTRIBUTION = '&copy; OpenStreetMap';
        // Repère en forme de goutte aux couleurs de l'église.
        const sitePin = () => L.divIcon({
            className: '',
            html: '<svg width="34" height="44" viewBox="0 0 34 44" style="filter:drop-shadow(0 3px 4px rgba(0,0,0,.3))"><path d="M17 1C8.2 1 1 8.1 1 16.9 1 28.6 17 43 17 43s16-14.4 16-26.1C33 8.1 25.8 1 17 1z" fill="#1a3d2e" stroke="#fff" stroke-width="2"/><circle cx="17" cy="16.5" r="5.5" fill="#fff"/></svg>',
            iconSize: [34, 44], iconAnchor: [17, 43],
        });

        function sitesPage(sites, storeUrl) {
            return {
                sites, storeUrl, filter: '', modal: false,
                tab: ['#carte', '#dakar'].includes(location.hash) ? location.hash.slice(1) : 'sites',
                setTab(t) { this.tab = t; history.replaceState(null, '', t === 'sites' ? location.pathname + location.search : '#' + t); }, form: {}, logoPreview: null,
                query: '', results: [], searching: false, searchError: '', picker: null, marker: null,
                get anyMatch() { return Object.values(this.sites).some((s) => this.matches(s.name.toLowerCase())); },
                matches(text) { return !this.filter || text.includes(this.filter.toLowerCase()); },

                // Petite carte non interactive dans le bandeau d'un site, chargée quand elle devient visible.
                miniMap(el, lat, lng) {
                    const io = new IntersectionObserver((entries) => {
                        if (!entries[0].isIntersecting) return;
                        io.disconnect();
                        const map = L.map(el, { zoomControl: false, attributionControl: true, dragging: false, scrollWheelZoom: false,
                            doubleClickZoom: false, boxZoom: false, keyboard: false, touchZoom: false }).setView([lat, lng], 15);
                        map.panBy([0, 14], { animate: false }); // le logo masque le bas du bandeau : on remonte le repère
                        L.tileLayer(SITE_TILES, { maxZoom: 19, attribution: SITE_ATTRIBUTION }).addTo(map);
                        map.attributionControl.setPrefix(false);
                        L.marker([lat, lng], { icon: sitePin(), interactive: false }).addTo(map);
                    });
                    io.observe(el);
                },

                openCreate() {
                    this.form = { id: null, name: '', country_id: '', address: '', is_headquarters: false, latitude: null, longitude: null, logo: null };
                    this.open();
                },
                // Nouveau site déjà placé (depuis la carte de Dakar).
                openCreateAt(lat, lng, address, countryId) {
                    this.form = { id: null, name: '', country_id: countryId || '', address: address || '', is_headquarters: false,
                        latitude: Number(lat.toFixed(7)), longitude: Number(lng.toFixed(7)), logo: null };
                    this.open();
                },
                openEdit(id) {
                    this.form = { ...this.sites[id] };
                    this.open();
                },
                open() {
                    this.logoPreview = null; this.query = this.form.address || ''; this.results = []; this.searchError = '';
                    this.modal = true;
                    this.$nextTick(() => setTimeout(() => this.initPicker(), 220));
                },

                initPicker() {
                    const hasPoint = this.form.latitude && this.form.longitude;
                    const center = hasPoint ? [this.form.latitude, this.form.longitude] : [14.7167, -17.4677]; // Dakar par défaut
                    if (!this.picker) {
                        this.picker = L.map(this.$refs.pickerMap, { zoomControl: true }).setView(center, hasPoint ? 17 : 12);
                        L.tileLayer(SITE_TILES, { maxZoom: 19, attribution: SITE_ATTRIBUTION }).addTo(this.picker);
                        this.picker.attributionControl.setPrefix(false);
                        this.picker.on('click', (e) => this.place(e.latlng.lat, e.latlng.lng));
                    } else {
                        this.picker.invalidateSize();
                        this.picker.setView(center, hasPoint ? 17 : 12);
                    }
                    if (this.marker) { this.marker.remove(); this.marker = null; }
                    if (hasPoint) this.place(this.form.latitude, this.form.longitude, false);
                },
                place(lat, lng, pan = true) {
                    this.form.latitude = Number(lat.toFixed(7));
                    this.form.longitude = Number(lng.toFixed(7));
                    if (!this.marker) {
                        this.marker = L.marker([lat, lng], { draggable: true, icon: sitePin() }).addTo(this.picker);
                        this.marker.on('dragend', (e) => { const p = e.target.getLatLng(); this.place(p.lat, p.lng, false); });
                    } else {
                        this.marker.setLatLng([lat, lng]);
                    }
                    if (pan) this.picker.flyTo([lat, lng], Math.max(this.picker.getZoom(), 17), { duration: 0.6 });
                },
                clearPoint() {
                    this.form.latitude = null; this.form.longitude = null;
                    if (this.marker) { this.marker.remove(); this.marker = null; }
                },

                // Recherche d'adresse (OpenStreetMap / Nominatim).
                async search() {
                    if (this.query.trim().length < 3) return;
                    this.searching = true; this.searchError = ''; this.results = [];
                    try {
                        const url = `https://nominatim.openstreetmap.org/search?format=jsonv2&limit=6&accept-language=fr&q=${encodeURIComponent(this.query)}`;
                        const res = await fetch(url, { headers: { Accept: 'application/json' } });
                        this.results = res.ok ? await res.json() : [];
                        if (!this.results.length) this.searchError = 'Aucune adresse trouvée. Essayez avec le quartier et la ville, ou placez le point à la main.';
                    } catch (e) {
                        this.searchError = 'Recherche indisponible pour le moment : placez le point à la main sur la carte.';
                    } finally {
                        this.searching = false;
                    }
                },
                pick(r) {
                    this.results = [];
                    this.place(parseFloat(r.lat), parseFloat(r.lon));
                    if (!this.form.address) this.form.address = r.display_name.split(',').slice(0, 3).join(',').trim();
                },
            };
        }
    </script>
    <style>
                .leaflet-container { font-family: inherit; }
        .site-map .leaflet-tile-pane { filter: saturate(.55) contrast(.96) brightness(1.03); }
        .site-map .leaflet-control-attribution { font-size: 9px; background: rgba(255,255,255,.7); }
    </style>
</x-app-layout>
