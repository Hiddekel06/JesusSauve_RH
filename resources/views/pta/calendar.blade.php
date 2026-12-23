@php
    $canCreate = count($targets['levels']) > 0;
    $config = [
        'eventsUrl' => route('pta.events'),
        'baseUrl' => url('pta/activites'),
        'storeUrl' => route('pta.store'),
        'attachmentsUrl' => url('pta/pieces-jointes'),
        'maxFiles' => \App\Models\PtaAttachment::MAX_FILES,
        'maxFileKb' => \App\Models\PtaAttachment::MAX_KB,
        'fileTypes' => \App\Models\PtaAttachment::EXTENSIONS,
        'canCreate' => $canCreate,
        'levels' => $targets['levels'],
        'sites' => $targets['sites']->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values(),
        'departments' => $targets['departments']->map(fn ($d) => ['id' => $d->id, 'name' => $d->name.($d->site ? ' · '.$d->site->name : '')])->values(),
        'statuses' => config('pta.statuses'),
        'autoNotify' => app(\App\Services\Communication\PtaNotifier::class)->newActivityEnabled(),
    ];
    $weekdays = [1 => 'L', 2 => 'M', 3 => 'M', 4 => 'J', 5 => 'V', 6 => 'S', 0 => 'D'];
    $weekdayNames = [1 => 'lundi', 2 => 'mardi', 3 => 'mercredi', 4 => 'jeudi', 5 => 'vendredi', 6 => 'samedi', 0 => 'dimanche'];
@endphp

<x-app-layout title="Calendrier du ministère">
    <div x-data="ptaCalendar(@js($config))" x-init="init()" @keydown.escape.window="closeAll()">
        <x-pta.nav title="Calendrier du ministère" subtitle="Plan de travail annuel : ce qui est prévu, ce qui a été réalisé.">
            @if($canCreate)
                <x-slot name="actions">
                    <button type="button" @click="openCreate()" class="btn-primary">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        Nouvelle activité
                    </button>
                </x-slot>
            @endif
        </x-pta.nav>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-[15rem_minmax(0,1fr)]">
            {{-- Filtres et légende --}}
            <aside class="space-y-4">
                <div class="card">
                    <div class="card-header py-3"><h2 class="card-title">Prochainement</h2></div>
                    <div class="p-2">
                        <template x-for="e in upcoming" :key="e.id">
                            <button type="button" @click="openDetail(e)" class="flex w-full items-center gap-3 rounded-lg px-2 py-2 text-left transition-colors hover:bg-gray-50">
                                <span class="flex h-11 w-11 shrink-0 flex-col items-center justify-center rounded-xl"
                                      :style="`background:color-mix(in srgb, ${e.extendedProps.color} 12%, #fff);color:color-mix(in srgb, ${e.extendedProps.color} 80%, #000)`">
                                    <span class="text-[10px] font-semibold uppercase leading-none tracking-wide" x-text="monthShort(e.start)"></span>
                                    <span class="mt-0.5 text-base font-semibold leading-none" x-text="Number(e.start.slice(8, 10))"></span>
                                </span>
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-medium text-gray-900" x-text="e.title"></span>
                                    <span class="block truncate text-xs text-gray-500" x-text="relDay(e.start) + (e.extendedProps.time ? ' · ' + e.extendedProps.time : '')"></span>
                                </span>
                            </button>
                        </template>
                        <p x-show="!upcoming.length" class="px-2 py-3 text-sm text-gray-500">Rien de prévu dans les semaines qui viennent.</p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header py-3"><h2 class="card-title">Catégories</h2>
                        <button type="button" class="link text-xs" @click="filters.category = []; refresh()" x-show="filters.category.length" x-cloak>Tout afficher</button>
                    </div>
                    <div class="space-y-0.5 p-2">
                        @foreach($categories as $category)
                            <label class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-sm text-gray-700 hover:bg-gray-50">
                                <input type="checkbox" class="checkbox" value="{{ $category->id }}" x-model="filters.category" @change="refresh()">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $category->hex() }}"></span>
                                <span class="truncate">{{ $category->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="card">
                    <div class="card-header py-3"><h2 class="card-title">Statut</h2>
                        <button type="button" class="link text-xs" @click="filters.status = []; refresh()" x-show="filters.status.length" x-cloak>Tout afficher</button>
                    </div>
                    <div class="flex flex-wrap gap-1.5 p-3">
                        @foreach(['planned' => 'Prévues', 'late' => 'En retard', 'done' => 'Réalisées', 'postponed' => 'Reportées', 'cancelled' => 'Annulées'] as $key => $label)
                            <button type="button" @click="toggleStatus('{{ $key }}')"
                                    :class="filters.status.includes('{{ $key }}') ? 'border-brand-800 bg-brand-800 text-white' : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50'"
                                    class="rounded-full border px-2.5 py-1 text-xs font-medium transition-colors">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                @if($filterSites->isNotEmpty() || $filterDepartments->isNotEmpty())
                    <div class="card space-y-3 p-4">
                        @if($filterSites->isNotEmpty())
                            <div>
                                <label class="label text-xs text-gray-500" for="f-site">Site</label>
                                <select id="f-site" class="input" x-model="filters.site_id" @change="refresh()">
                                    <option value="">Tous les sites</option>
                                    @foreach($filterSites as $site)
                                        <option value="{{ $site->id }}">{{ $site->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        @if($filterDepartments->isNotEmpty())
                            <div>
                                <label class="label text-xs text-gray-500" for="f-dept">Département</label>
                                <select id="f-dept" class="input" x-model="filters.department_id" @change="refresh()">
                                    <option value="">Tous</option>
                                    @foreach($filterDepartments as $dept)
                                        <option value="{{ $dept->id }}">{{ $dept->name }}{{ $dept->site ? ' · '.$dept->site->name : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>
                @endif

                <p class="hint px-1">
                    @if($canCreate)
                        Cliquez sur un jour pour ajouter une activité, faites-la glisser pour la déplacer.
                    @else
                        Cliquez sur une activité pour voir son détail.
                    @endif
                </p>
            </aside>

            {{-- Calendrier --}}
            <div class="card min-w-0 overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3 border-b border-gray-100 px-4 py-4 sm:px-6 sm:py-5 2xl:flex-nowrap">
                    <div class="min-w-0 flex-1">
                        <h2 class="flex items-baseline gap-2 whitespace-nowrap text-2xl font-semibold tracking-tight text-gray-900">
                            <span x-text="title.main"></span><span class="font-normal text-gray-400" x-text="title.sub"></span>
                        </h2>
                        <p class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-500">
                            <span><span class="font-semibold text-gray-900" x-text="summary.total"></span> <span x-text="summary.total > 1 ? 'activités' : 'activité'"></span></span>
                            <span class="flex items-center gap-1.5" x-show="summary.done" x-cloak><span class="h-1.5 w-1.5 rounded-full bg-brand-600"></span><span x-text="summary.done + (summary.done > 1 ? ' réalisées' : ' réalisée')"></span></span>
                            <span class="flex items-center gap-1.5" x-show="summary.upcoming" x-cloak><span class="h-1.5 w-1.5 rounded-full bg-gray-300"></span><span x-text="summary.upcoming + ' à venir'"></span></span>
                            <button type="button" class="flex items-center gap-1.5 text-red-700 hover:underline" x-show="summary.late" x-cloak @click="filters.status = ['late']; refresh()">
                                <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span><span x-text="summary.late + ' en retard'"></span>
                            </button>
                        </p>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <button type="button" @click="go('today')" class="h-9 rounded-lg border border-gray-200 bg-white px-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Aujourd'hui</button>
                        <div class="flex h-9 items-center rounded-lg border border-gray-200 bg-white">
                            <button type="button" @click="go('prev')" class="flex h-full w-9 items-center justify-center rounded-l-lg text-gray-600 hover:bg-gray-50" aria-label="Précédent">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
                            </button>
                            <span class="h-5 w-px bg-gray-200"></span>
                            <button type="button" @click="go('next')" class="flex h-full w-9 items-center justify-center rounded-r-lg text-gray-600 hover:bg-gray-50" aria-label="Suivant">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                            </button>
                        </div>
                        <div class="flex h-9 items-center rounded-lg bg-gray-100 p-1">
                            <template x-for="v in views" :key="v.key">
                                <button type="button" @click="setView(v.key)" :class="[view === v.key ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-800', v.desktop ? 'hidden md:block' : '']"
                                        class="h-full rounded-md px-2.5 text-sm font-medium transition-colors" x-text="v.label"></button>
                            </template>
                        </div>
                    </div>
                </div>
                <div class="px-2 pb-3 pt-1 sm:px-4 sm:pb-5">
                    <div x-show="year" x-cloak class="pta-year" x-html="yearHtml"
                         @click="yearClick($event)" @mouseover="yearOver($event)" @mouseout="yearOut($event)"></div>
                    <div x-show="!year">
                        <div x-ref="calendar" class="pta-calendar" :class="{ 'can-create': config.canCreate }"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Détail d'une activité --}}
        <div x-show="detail" x-cloak class="fixed inset-0 z-[90]" aria-modal="true">
            <div x-show="detail" x-transition.opacity @click="detail = null" class="absolute inset-0 bg-gray-900/30 backdrop-blur-[2px]"></div>
            <aside x-show="detail" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
                   x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
                   class="absolute inset-y-0 right-0 flex w-full max-w-md flex-col bg-white shadow-2xl">
                <template x-if="detail">
                    <div class="flex h-full flex-col">
                        <div class="flex items-start gap-3 border-b border-gray-100 px-6 py-5">
                            <span class="mt-1.5 h-3 w-3 shrink-0 rounded-full" :style="`background:${detail.color}`"></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-medium text-gray-500" x-text="detail.category || 'Sans catégorie'"></p>
                                <h2 class="mt-0.5 text-lg font-semibold leading-snug text-gray-900" x-text="detail.title"></h2>
                                <span class="mt-2 inline-flex items-center gap-2"><span :class="statusBadge(detail.status)" x-text="statusLabel(detail.status)"></span><span x-show="detail.auto" class="text-xs text-gray-400">validée automatiquement</span></span>
                            </div>
                            <button type="button" @click="detail = null" class="btn-ghost btn-icon -mr-2" aria-label="Fermer">
                                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <div class="flex-1 space-y-5 overflow-y-auto px-6 py-5 text-sm">
                            <dl class="space-y-3">
                                <div class="flex gap-3"><dt class="w-24 shrink-0 text-gray-500">Date</dt><dd class="text-gray-900"><span x-text="detail.dateLabel"></span><span x-show="detail.time" class="text-gray-500" x-text="' · ' + detail.time"></span></dd></div>
                                <div class="flex gap-3" x-show="detail.recurrenceLabel"><dt class="w-24 shrink-0 text-gray-500">Répétition</dt><dd class="text-gray-900" x-text="detail.recurrenceLabel"></dd></div>
                                <div class="flex gap-3"><dt class="w-24 shrink-0 text-gray-500">Pour</dt><dd class="text-gray-900" x-text="detail.level"></dd></div>
                                <div class="flex gap-3" x-show="detail.location"><dt class="w-24 shrink-0 text-gray-500">Lieu</dt><dd class="text-gray-900" x-text="detail.location"></dd></div>
                                <div class="flex gap-3" x-show="detail.responsible"><dt class="w-24 shrink-0 text-gray-500">Responsable</dt><dd class="text-gray-900" x-text="detail.responsible"></dd></div>
                            </dl>
                            <p x-show="detail.moved" class="alert-info text-xs">Cette date a été déplacée par rapport à la série.</p>
                            <div x-show="detail.description">
                                <p class="section-title mb-1.5">Description</p>
                                <p class="whitespace-pre-line text-gray-700" x-text="detail.description"></p>
                            </div>

                            {{-- Pièces jointes --}}
                            <div x-show="detail.attachments?.length || detail.canManage">
                                <p class="section-title mb-2">Pièces jointes <span x-show="detail.attachments?.length" class="normal-case tracking-normal text-gray-400" x-text="'(' + (detail.attachments?.length ?? 0) + ')'"></span></p>
                                <label x-show="detail.canManage && (detail.attachments?.length ?? 0) < config.maxFiles"
                                       :class="busy ? 'pointer-events-none opacity-60' : ''"
                                       class="mb-2 flex w-full cursor-pointer items-center gap-3 rounded-xl border-2 border-dashed border-gray-200 px-4 py-3 text-left text-sm text-gray-600 transition hover:border-brand-300 hover:bg-brand-50/40">
                                    <svg class="h-5 w-5 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13"/></svg>
                                    <span><span class="font-medium text-brand-700" x-text="busy ? 'Envoi en cours…' : 'Joindre un fichier'"></span> <span class="block text-xs text-gray-400">Programme, affiche, PDF, Word, Excel…</span></span>
                                    <input type="file" multiple class="hidden" accept="{{ collect(\App\Models\PtaAttachment::EXTENSIONS)->map(fn ($e) => '.'.$e)->join(',') }}"
                                           @change="attachFromDetail($event.target.files); $event.target.value = ''">
                                </label>
                                <p class="error -mt-1 mb-2" x-show="detailFileError" x-text="detailFileError"></p>
                                <div class="grid grid-cols-2 gap-2" x-show="detail.attachments?.some((f) => f.image)">
                                    <template x-for="file in (detail.attachments ?? []).filter((f) => f.image)" :key="file.id">
                                        <a :href="file.url" target="_blank" rel="noopener" class="group relative block overflow-hidden rounded-xl border border-gray-200 bg-gray-50" :title="file.name">
                                            <img :src="file.url" :alt="file.name" loading="lazy" class="aspect-[4/3] w-full object-cover transition group-hover:scale-[1.03]">
                                            <span class="absolute inset-x-0 bottom-0 truncate bg-gradient-to-t from-black/60 to-transparent px-2.5 pb-1.5 pt-5 text-[11px] font-medium text-white" x-text="file.name"></span>
                                        </a>
                                    </template>
                                </div>
                                <ul class="mt-2 space-y-1.5">
                                    <template x-for="file in (detail.attachments ?? []).filter((f) => !f.image)" :key="file.id">
                                        <li>
                                            <a :href="file.url" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-xl border border-gray-200 px-3 py-2.5 transition hover:border-gray-300 hover:bg-gray-50">
                                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-[10px] font-bold uppercase" :class="fileTone(file.ext)" x-text="file.ext"></span>
                                                <span class="min-w-0 flex-1">
                                                    <span class="block truncate font-medium text-gray-900" x-text="file.name"></span>
                                                    <span class="block text-xs text-gray-500" x-text="file.size + (file.ext === 'pdf' ? ' · s\'ouvre dans le navigateur' : ' · à télécharger')"></span>
                                                </span>
                                                <svg class="h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                                            </a>
                                        </li>
                                    </template>
                                </ul>
                            </div>

                            {{-- Suivi --}}
                            <div x-show="detail.canManage" class="rounded-xl border border-gray-200 p-4">
                                <p class="section-title mb-3">Suivi <span x-show="detail.recurring" class="normal-case tracking-normal text-gray-400">(cette date uniquement)</span></p>
                                <p x-show="detail.auto" class="mb-3 rounded-lg bg-brand-50 px-3 py-2 text-xs text-brand-800">Validée automatiquement. Si elle n'a pas eu lieu, choisissez « Annulée » ou « Reportée ».</p>
                                <div class="grid grid-cols-2 gap-2">
                                    <template x-for="[key, label] in Object.entries(config.statuses)" :key="key">
                                        <button type="button" @click="statusForm.status = key"
                                                :class="statusForm.status === key ? 'border-brand-800 bg-brand-800 text-white' : 'border-gray-200 text-gray-700 hover:bg-gray-50'"
                                                class="rounded-lg border px-3 py-2 text-sm font-medium transition-colors" x-text="label"></button>
                                    </template>
                                </div>
                                <label class="label mt-3" for="st-note">Bilan / commentaire</label>
                                <textarea id="st-note" rows="3" class="input" x-model="statusForm.note" placeholder="Ce qui a été fait, participation, raison du report…"></textarea>
                                <button type="button" @click="saveStatus()" :disabled="busy" class="btn-primary mt-3 w-full">Enregistrer le suivi</button>
                            </div>
                            <div x-show="!detail.canManage && detail.note">
                                <p class="section-title mb-1.5">Bilan</p>
                                <p class="whitespace-pre-line text-gray-700" x-text="detail.note"></p>
                            </div>
                        </div>

                        <div x-show="detail.canManage" class="flex items-center gap-2 border-t border-gray-100 px-6 py-4">
                            <button type="button" @click="removeActivity()" class="btn-ghost text-red-600 hover:bg-red-50 hover:text-red-700"
                                    x-text="detail.recurring ? 'Supprimer la série' : 'Supprimer'"></button>
                            <button type="button" @click="openEdit()" class="btn-secondary ml-auto">Modifier</button>
                        </div>
                    </div>
                </template>
            </aside>
        </div>

        {{-- Formulaire d'activité --}}
        @if($canCreate)
            <div x-show="formOpen" x-cloak class="fixed inset-0 z-[95] overflow-y-auto">
                <div class="flex min-h-screen items-end justify-center px-4 pb-6 pt-10 sm:items-center">
                    <div x-show="formOpen" x-transition.opacity @click="formOpen = false" class="fixed inset-0 bg-gray-900/40 backdrop-blur-[2px]"></div>
                    <form x-show="formOpen" x-transition @submit.prevent="saveActivity()"
                          class="relative w-full max-w-2xl overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-pop">
                        <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                            <h3 class="text-base font-semibold text-gray-900" x-text="editingId ? 'Modifier l\'activité' : 'Nouvelle activité'"></h3>
                            <button type="button" @click="formOpen = false" class="btn-ghost btn-icon" aria-label="Fermer">
                                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <div class="max-h-[70vh] space-y-5 overflow-y-auto px-6 py-5">
                            <div>
                                <label class="label" for="a-title">Titre</label>
                                <input id="a-title" x-ref="title" class="input" x-model="form.title" maxlength="150" placeholder="Ex. Convention annuelle, Culte de jeunesse…">
                                <p class="error" x-show="errors.title" x-text="errors.title"></p>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="label" for="a-cat">Catégorie</label>
                                    <select id="a-cat" class="input" x-model="form.pta_category_id">
                                        <option value="">Sans catégorie</option>
                                        @foreach($categories as $category)
                                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="label" for="a-level">Pour</label>
                                    <select id="a-level" class="input" x-model="form.level">
                                        <template x-if="config.levels.includes('church')"><option value="church">Toute l'église</option></template>
                                        <template x-if="config.levels.includes('site')"><option value="site">Un site</option></template>
                                        <template x-if="config.levels.includes('department')"><option value="department">Un département</option></template>
                                    </select>
                                </div>
                                <div x-show="form.level === 'site'" class="sm:col-span-2">
                                    <label class="label" for="a-site">Site</label>
                                    <select id="a-site" class="input" x-model="form.site_id">
                                        <option value="">Choisir…</option>
                                        <template x-for="s in config.sites" :key="s.id"><option :value="s.id" x-text="s.name" :selected="String(s.id) === String(form.site_id)"></option></template>
                                    </select>
                                    <p class="error" x-show="errors.site_id" x-text="errors.site_id"></p>
                                </div>
                                <div x-show="form.level === 'department'" class="sm:col-span-2">
                                    <label class="label" for="a-dept">Département</label>
                                    <select id="a-dept" class="input" x-model="form.department_id">
                                        <option value="">Choisir…</option>
                                        <template x-for="d in config.departments" :key="d.id"><option :value="d.id" x-text="d.name" :selected="String(d.id) === String(form.department_id)"></option></template>
                                    </select>
                                    <p class="error" x-show="errors.department_id" x-text="errors.department_id"></p>
                                </div>
                            </div>

                            {{-- Dates --}}
                            <div class="rounded-xl border border-gray-200 p-4">
                                <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                                    <div class="col-span-2 sm:col-span-1">
                                        <label class="label" for="a-start">Début</label>
                                        <input id="a-start" type="date" class="input" x-model="form.start_date" @change="if (!form.end_date || form.end_date < form.start_date) form.end_date = form.start_date">
                                    </div>
                                    <div class="col-span-2 sm:col-span-1">
                                        <label class="label" for="a-end">Fin</label>
                                        <input id="a-end" type="date" class="input" x-model="form.end_date" :min="form.start_date">
                                    </div>
                                    <div x-show="!form.all_day">
                                        <label class="label" for="a-st">De</label>
                                        <input id="a-st" type="time" class="input" x-model="form.start_time">
                                    </div>
                                    <div x-show="!form.all_day">
                                        <label class="label" for="a-et">À</label>
                                        <input id="a-et" type="time" class="input" x-model="form.end_time">
                                    </div>
                                </div>
                                <label class="mt-3 inline-flex cursor-pointer items-center gap-2 text-sm text-gray-700">
                                    <input type="checkbox" class="checkbox" x-model="form.all_day"> Toute la journée
                                </label>
                                <p class="error" x-show="errors.start_date || errors.end_date || errors.start_time || errors.end_time"
                                   x-text="errors.start_date || errors.end_date || errors.start_time || errors.end_time"></p>
                            </div>

                            {{-- Répétition --}}
                            <div class="rounded-xl border border-gray-200 p-4">
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="label" for="a-rec">Répétition</label>
                                        <select id="a-rec" class="input" x-model="form.recurrence" @change="if (form.recurrence && !editingId) form.auto_validate = true">
                                            <option value="">Ne se répète pas</option>
                                            @foreach(config('pta.recurrences') as $key => $label)
                                                <option value="{{ $key }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div x-show="form.recurrence">
                                        <label class="label" for="a-until">Jusqu'au <span class="font-normal text-gray-400">(facultatif)</span></label>
                                        <input id="a-until" type="date" class="input" x-model="form.recurrence_until" :min="form.start_date">
                                    </div>
                                </div>
                                <div x-show="form.recurrence" class="mt-4 space-y-4">
                                    <div class="flex items-center gap-2 text-sm text-gray-700">
                                        <span>Tous les</span>
                                        <input type="number" min="1" max="12" class="input w-20" x-model.number="form.recurrence_interval">
                                        <span x-text="{weekly: 'semaine(s)', monthly_day: 'mois', monthly_nth: 'mois', yearly: 'an(s)'}[form.recurrence]"></span>
                                    </div>
                                    <div x-show="form.recurrence === 'weekly'">
                                        <p class="label">Les jours</p>
                                        <div class="flex gap-1.5">
                                            @foreach($weekdays as $day => $letter)
                                                <button type="button" @click="toggleDay({{ $day }})" title="{{ $weekdayNames[$day] }}"
                                                        :class="form.recurrence_days.includes({{ $day }}) ? 'border-brand-800 bg-brand-800 text-white' : 'border-gray-200 text-gray-600 hover:bg-gray-50'"
                                                        class="h-9 w-9 rounded-full border text-sm font-medium transition-colors">{{ $letter }}</button>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div x-show="form.recurrence === 'monthly_nth'" class="flex items-center gap-2 text-sm text-gray-700">
                                        <span>Le</span>
                                        <select class="input w-32" x-model.number="form.recurrence_nth">
                                            <option value="1">1er</option><option value="2">2e</option><option value="3">3e</option><option value="4">4e</option><option value="-1">dernier</option>
                                        </select>
                                        <span x-text="weekdayName(form.start_date) + ' du mois'"></span>
                                    </div>
                                    <p class="hint" x-text="recurrenceSummary()"></p>
                                    <label class="flex cursor-pointer items-start gap-3 rounded-lg bg-gray-50 p-3">
                                        <input type="checkbox" class="checkbox mt-0.5" x-model="form.auto_validate">
                                        <span>
                                            <span class="block text-sm font-medium text-gray-900">Valider automatiquement</span>
                                            <span class="block text-xs text-gray-500">Chaque date passée compte comme réalisée. Vous n'intervenez que si elle n'a pas eu lieu : marquez-la alors « Annulée » ou « Reportée ».</span>
                                        </span>
                                    </label>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="label" for="a-loc">Lieu <span class="font-normal text-gray-400">(facultatif)</span></label>
                                    <input id="a-loc" class="input" x-model="form.location" maxlength="150">
                                </div>
                                <div>
                                    <label class="label" for="a-resp">Responsable <span class="font-normal text-gray-400">(facultatif)</span></label>
                                    <select id="a-resp" class="input" x-model="form.responsible_id">
                                        <option value="">—</option>
                                        @foreach($people as $person)
                                            <option value="{{ $person->id }}">{{ $person->first_name }} {{ $person->last_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="label" for="a-desc">Description <span class="font-normal text-gray-400">(facultatif)</span></label>
                                <textarea id="a-desc" rows="3" class="input" x-model="form.description" placeholder="Objectif, programme, besoins…"></textarea>
                            </div>

                            {{-- Pièces jointes --}}
                            <div>
                                <p class="label">Pièces jointes <span class="font-normal text-gray-400">(facultatif · {{ \App\Models\PtaAttachment::MAX_FILES }} au plus, 10 Mo chacune)</span></p>
                                <ul class="mb-2 space-y-1.5" x-show="files.existing.length || files.added.length">
                                    <template x-for="file in files.existing" :key="'e' + file.id">
                                        <li class="flex items-center gap-3 rounded-lg border border-gray-200 px-3 py-2 text-sm" :class="files.removed.includes(file.id) && 'opacity-50'">
                                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-[9px] font-bold uppercase" :class="fileTone(file.ext)" x-text="file.ext"></span>
                                            <span class="min-w-0 flex-1 truncate" :class="files.removed.includes(file.id) && 'line-through'" x-text="file.name"></span>
                                            <span class="text-xs text-gray-400" x-text="file.size"></span>
                                            <button type="button" class="btn-ghost btn-sm" @click="toggleRemove(file.id)"
                                                    x-text="files.removed.includes(file.id) ? 'Garder' : 'Retirer'"></button>
                                        </li>
                                    </template>
                                    <template x-for="(file, i) in files.added" :key="'n' + i + file.name">
                                        <li class="flex items-center gap-3 rounded-lg border border-brand-200 bg-brand-50/40 px-3 py-2 text-sm">
                                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-[9px] font-bold uppercase" :class="fileTone(extOf(file.name))" x-text="extOf(file.name)"></span>
                                            <span class="min-w-0 flex-1 truncate" x-text="file.name"></span>
                                            <span class="text-xs text-gray-400" x-text="sizeOf(file.size)"></span>
                                            <button type="button" class="btn-ghost btn-sm" @click="files.added.splice(i, 1)">Retirer</button>
                                        </li>
                                    </template>
                                </ul>
                                <label x-show="fileSlots() > 0"
                                       @dragover.prevent="files.drag = true" @dragleave.prevent="files.drag = false" @drop.prevent="files.drag = false; addFiles($event.dataTransfer.files)"
                                       :class="files.drag ? 'border-brand-400 bg-brand-50/50' : 'border-gray-200 hover:border-gray-300 hover:bg-gray-50/60'"
                                       class="flex cursor-pointer items-center gap-3 rounded-xl border-2 border-dashed px-4 py-3 text-sm text-gray-600 transition">
                                    <svg class="h-5 w-5 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13"/></svg>
                                    <span><span class="font-medium text-brand-700">Joindre un fichier</span> ou glissez-le ici <span class="block text-xs text-gray-400">PDF, image, Word, Excel, PowerPoint</span></span>
                                    <input type="file" multiple class="hidden" accept="{{ collect(\App\Models\PtaAttachment::EXTENSIONS)->map(fn ($e) => '.'.$e)->join(',') }}"
                                           @change="addFiles($event.target.files); $event.target.value = ''">
                                </label>
                                <p class="error" x-show="errors.files" x-text="errors.files"></p>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 border-t border-gray-100 bg-gray-50/60 px-6 py-4">
                            <label x-show="!editingId && config.autoNotify" class="mr-auto flex cursor-pointer items-center gap-2 text-sm text-gray-700">
                                <input type="checkbox" class="checkbox" x-model="form.notify"> Prévenir les personnes concernées
                            </label>
                            <button type="button" @click="formOpen = false" class="btn-ghost">Annuler</button>
                            <button type="submit" :disabled="busy" class="btn-primary" x-text="editingId ? 'Enregistrer' : 'Ajouter au calendrier'"></button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Aperçu au survol --}}
        <div x-show="hover" x-cloak x-ref="hovercard" x-transition.opacity.duration.150ms
             class="pointer-events-none fixed z-[80] w-72 rounded-xl border border-gray-200 bg-white p-4 shadow-pop"
             :style="`left:${hoverPos.x}px;top:${hoverPos.y}px`">
            <template x-if="hover && hover.day">
                <div>
                    <p class="text-xs font-semibold text-gray-900" x-text="hover.label"></p>
                    <div class="mt-2.5 space-y-2.5">
                        <template x-for="it in hover.items.slice(0, 6)" :key="it.id">
                            <div class="flex items-start gap-2">
                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full" :style="`background:${it.color}`"></span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium leading-snug text-gray-900" x-text="it.title"></p>
                                    <p class="text-[11px] text-gray-500">
                                        <span x-text="it.time || 'Toute la journée'"></span> ·
                                        <span :class="{ 'text-red-600': it.status === 'late', 'text-brand-700': it.status === 'done' }" x-text="statusLabel(it.status) + (it.auto ? ' (auto)' : '')"></span>
                                    </p>
                                </div>
                            </div>
                        </template>
                        <p x-show="hover.items.length > 6" class="text-[11px] text-gray-400" x-text="`+ ${hover.items.length - 6} autre(s)`"></p>
                    </div>
                    <p class="mt-3 border-t border-gray-100 pt-2 text-[11px] text-gray-400" x-text="hover.items.length === 1 ? 'Cliquer pour ouvrir' : 'Cliquer pour voir le mois'"></p>
                </div>
            </template>
            <template x-if="hover && !hover.day">
                <div>
                    <div class="flex items-start gap-2.5">
                        <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full" :style="`background:${hover.color}`"></span>
                        <div class="min-w-0">
                            <p class="text-[11px] font-medium uppercase tracking-wide text-gray-400" x-text="hover.category || 'Sans catégorie'"></p>
                            <p class="font-semibold leading-snug text-gray-900" x-text="hover.title"></p>
                        </div>
                    </div>
                    <div class="mt-3 space-y-1.5 text-xs text-gray-600">
                        <p class="flex items-start gap-2">
                            <svg class="mt-px h-3.5 w-3.5 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/></svg>
                            <span><span x-text="hover.dateLabel"></span><span x-show="hover.time" x-text="' · ' + hover.time"></span></span>
                        </p>
                        <p class="flex items-start gap-2" x-show="hover.location">
                            <svg class="mt-px h-3.5 w-3.5 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                            <span x-text="hover.location"></span>
                        </p>
                        <p class="flex items-start gap-2" x-show="hover.responsible">
                            <svg class="mt-px h-3.5 w-3.5 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                            <span x-text="hover.responsible"></span>
                        </p>
                        <p class="flex items-start gap-2">
                            <svg class="mt-px h-3.5 w-3.5 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span x-text="hover.level"></span>
                        </p>
                        <p class="flex items-start gap-2" x-show="hover.recurrenceLabel">
                            <svg class="mt-px h-3.5 w-3.5 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                            <span x-text="hover.recurrenceLabel"></span>
                        </p>
                        <p class="flex items-start gap-2 font-medium text-brand-700" x-show="hover.attachments?.length">
                            <svg class="mt-px h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13"/></svg>
                            <span x-text="hover.attachments?.length > 1 ? hover.attachments.length + ' pièces jointes' : '1 pièce jointe'"></span>
                        </p>
                    </div>
                    <div class="mt-3 flex items-center gap-2 border-t border-gray-100 pt-3">
                        <span :class="statusBadge(hover.status)" x-text="statusLabel(hover.status)"></span>
                        <span x-show="hover.auto" class="text-[11px] text-gray-400">automatiquement</span>
                        <span x-show="hover.moved" class="text-[11px] text-gray-400">date déplacée</span>
                    </div>
                    <p x-show="hover.note" class="mt-2.5 line-clamp-3 rounded-lg bg-gray-50 px-2.5 py-2 text-xs text-gray-600" x-text="hover.note"></p>
                    <p x-show="!hover.note && hover.description" class="mt-2.5 line-clamp-3 text-xs leading-relaxed text-gray-500" x-text="hover.description"></p>
                </div>
            </template>
        </div>

        {{-- Message éphémère --}}
        <div x-show="toast" x-cloak x-transition.opacity class="fixed bottom-6 left-1/2 z-[100] -translate-x-1/2 rounded-xl bg-gray-900 px-4 py-2.5 text-sm text-white shadow-pop" x-text="toast"></div>
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.15/locales/fr.global.min.js"></script>
    @endpush

    <style>
        .pta-calendar { --fc-border-color: #f0f0f1; --fc-today-bg-color: #f6faf7; --fc-page-bg-color: #fff;
            --fc-neutral-bg-color: #fafafa; --fc-list-event-hover-bg-color: #fafafa; --fc-now-indicator-color: #dc2626; font-size: .8125rem; }
        .pta-calendar .fc-scrollgrid, .pta-calendar .fc-list, .pta-calendar .fc-multimonth { border: 0 !important; }
        .pta-calendar .fc-scroller { overflow: visible !important; }
        .pta-calendar .fc-scrollgrid-section > td, .pta-calendar .fc-scrollgrid-section > th { border-right: 0 !important; }
        .pta-calendar .fc-col-header-cell { border-left: 0 !important; border-right: 0 !important; }
        .pta-calendar .fc-col-header-cell-cushion { font-size: .6875rem; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: #a1a1aa; padding: .75rem 0 .5rem; }

        /* Mois */
        .pta-calendar .fc-dayGridMonth-view .fc-daygrid-day-frame { min-height: 6.75rem; }
        .pta-calendar .fc-day-disabled { background: transparent !important; }
        .pta-calendar .fc-dayGridMonth-view td.fc-daygrid-day:first-child, .pta-calendar .fc-timegrid td:first-child { border-left: 0; }
        .pta-calendar .fc-dayGridMonth-view td.fc-daygrid-day:last-child, .pta-calendar .fc-timegrid td:last-child { border-right: 0; }
        .pta-calendar .fc-timegrid .fc-daygrid-body .fc-daygrid-day-events { margin-bottom: .35rem; }
        .pta-calendar .fc-daygrid-day-top { flex-direction: row; }
        .pta-calendar .fc-daygrid-day-number { display: flex; align-items: center; justify-content: center; min-width: 1.75rem; height: 1.75rem;
            margin: .3rem .3rem .1rem; padding: 0 .35rem; border-radius: 999px; font-size: .8125rem; font-weight: 500; color: #3f3f46; }
        .pta-calendar .fc-day-sat:not(.fc-col-header-cell), .pta-calendar .fc-day-sun:not(.fc-col-header-cell) { background: #fcfcfc; }
        .pta-calendar .fc-day-today { background: var(--fc-today-bg-color) !important; }
        .pta-calendar .fc-day-today .fc-daygrid-day-number { background: #1a3d2e; color: #fff; font-weight: 600; }
        .pta-calendar .fc-day-other .fc-daygrid-day-top { opacity: .35; }
        .pta-calendar.can-create .fc-dayGridMonth-view .fc-daygrid-day:not(.fc-day-today):hover { background: #f7f7f8; cursor: pointer; }
        .pta-calendar .fc-daygrid-day-events { margin: 0 .25rem; }
        .pta-calendar .fc-more-link { font-size: .6875rem; color: #71717a; font-weight: 600; padding: 0 .35rem; }
        .pta-calendar .fc-more-link:hover { background: none; color: #1a3d2e; }
        .pta-calendar .fc-popover { border: 1px solid #e4e4e7; border-radius: .75rem; overflow: hidden; box-shadow: 0 12px 32px -8px rgb(0 0 0 / .18); }
        .pta-calendar .fc-popover-header { background: #fafafa; padding: .5rem .75rem; font-weight: 600; text-transform: capitalize; }

        /* Activités : pastilles teintées de la couleur de la catégorie */
        .pta-calendar .fc-event { --c: #52606d; cursor: pointer; border: 0 !important; border-radius: .4rem;
            background: color-mix(in srgb, var(--c) 13%, #fff) !important; color: color-mix(in srgb, var(--c) 78%, #000) !important;
            box-shadow: inset 3px 0 0 var(--c); transition: filter .15s; }
        .pta-calendar .fc-event:hover { filter: brightness(.96); }
        .pta-calendar .fc-event .fc-event-main { color: inherit !important; }
        .pta-calendar .fc-daygrid-event { padding: .2rem .45rem .2rem .6rem; margin-top: 3px; font-size: .75rem; font-weight: 500; line-height: 1.25; }
        .pta-calendar .fc-daygrid-event .pta-time { font-weight: 400; opacity: .75; font-variant-numeric: tabular-nums; }
        .pta-calendar .fc-timegrid-event { padding: .25rem .4rem .25rem .55rem; font-size: .75rem; font-weight: 500; box-shadow: inset 3px 0 0 var(--c), 0 0 0 1px #fff; }
        .pta-calendar .fc-timegrid-event .fc-event-main-frame { flex-direction: column; align-items: flex-start; }

        /* Statuts */
        .pta-calendar .pta-done { background: color-mix(in srgb, var(--c) 6%, #fff) !important; color: #71717a !important; }
        .pta-calendar .pta-done .pta-mark { color: #2a6047; }
        .pta-calendar .pta-late { box-shadow: inset 3px 0 0 #dc2626; }
        .pta-calendar .pta-late .pta-mark { color: #dc2626; }
        .pta-calendar .pta-postponed { font-style: italic; opacity: .7; }
        .pta-calendar .pta-cancelled { background: #f4f4f5 !important; color: #a1a1aa !important; box-shadow: none; text-decoration: line-through; }
        .pta-calendar .pta-mark { font-weight: 700; margin-right: 1px; }

        /* Semaine */
        .pta-calendar .fc-timegrid-slot { height: 2.6rem; }
        .pta-calendar .fc-timegrid-slot-minor { border-top-color: transparent !important; }
        .pta-calendar .fc-timegrid-slot-label-cushion, .pta-calendar .fc-timegrid-axis-cushion { font-size: .6875rem; color: #a1a1aa; }
        .pta-calendar .fc-timeGridWeek-view .fc-col-header-cell-cushion { color: #52525b; }

        /* Année (vue maison, légère) */
        .pta-year { display: grid; grid-template-columns: repeat(auto-fill, minmax(15rem, 1fr)); gap: 1.75rem 2.25rem; padding: 1rem .5rem 1.25rem; }
        .pta-ytitle { display: flex; width: 100%; align-items: baseline; justify-content: space-between; padding: 0 .3rem .6rem; font-size: .875rem; font-weight: 600; color: #18181b; }
        .pta-ytitle:hover { color: #2a6047; }
        .pta-ytitle em { font-style: normal; font-size: .6875rem; font-weight: 400; color: #a1a1aa; }
        .pta-ygrid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); row-gap: 2px; }
        .pta-ywd { padding-bottom: .35rem; text-align: center; font-size: .625rem; font-weight: 600; color: #a1a1aa; }
        .pta-yday { display: flex; height: 2.4rem; flex-direction: column; align-items: center; padding-top: .15rem; border-radius: .5rem; font-size: .75rem; color: #52525b; }
        .pta-yday:hover { background: #f4f4f5; }
        .pta-yday.we { color: #a1a1aa; }
        .pta-yday .n { display: flex; height: 1.5rem; min-width: 1.5rem; align-items: center; justify-content: center; border-radius: 999px; }
        .pta-yday.has .n { font-weight: 600; color: #18181b; }
        .pta-yday.today .n { background: #1a3d2e; color: #fff; }
        .pta-yday .dots { display: flex; height: 5px; gap: 2px; margin-top: 1px; }
        .pta-yday .dots i { width: 5px; height: 5px; border-radius: 999px; }
        .pta-yday .dots i.s-done { opacity: .4; }
        .pta-yday .dots i.s-cancelled { background: #d4d4d8 !important; }
        .pta-yday .dots i.s-late { box-shadow: 0 0 0 1.5px #fecaca; }

        /* Liste */
        .pta-calendar .fc-list-day-cushion { background: #fff !important; padding: 1.25rem .75rem .5rem !important; }
        .pta-calendar .fc-list-day-text { font-size: .875rem; font-weight: 600; color: #18181b; }
        .pta-calendar .fc-list-day-text::first-letter { text-transform: uppercase; }
        .pta-calendar .fc-list-day-side-text { font-size: .75rem; font-weight: 400; color: #a1a1aa; text-transform: capitalize; }
        .pta-calendar .fc-list-day th { border: 0 !important; }
        .pta-calendar .fc-list-event { background: transparent !important; color: #27272a !important; box-shadow: none; text-decoration: none; }
        .pta-calendar .fc-list-event td { border-color: #f4f4f5; padding: .7rem .75rem; }
        .pta-calendar .fc-list-event-time { color: #71717a; font-variant-numeric: tabular-nums; width: 7rem; }
        .pta-calendar .fc-list-event-dot { border-color: var(--c) !important; }
        .pta-calendar .fc-list-event.pta-cancelled .fc-list-event-title { text-decoration: line-through; color: #a1a1aa; }
        .pta-calendar .fc-list-empty { background: #fff; color: #71717a; }
    </style>

    <script>
        function ptaCalendar(config) {
            // Date locale au format AAAA-MM-JJ (toISOString passerait en UTC et décalerait la date).
            const ymd = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            const today = () => ymd(new Date());
            const emptyForm = (date = today()) => ({
                title: '', description: '', pta_category_id: '', level: config.levels[0] ?? 'church',
                site_id: config.sites.length === 1 ? config.sites[0].id : '',
                department_id: config.departments.length === 1 ? config.departments[0].id : '',
                start_date: date, end_date: date, all_day: true, start_time: '09:00', end_time: '11:00',
                location: '', responsible_id: '', recurrence: '', recurrence_interval: 1,
                recurrence_days: [], recurrence_nth: 1, recurrence_until: '', auto_validate: false, notify: !!config.autoNotify,
            });
            const days = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];

            return {
                config,
                calendar: null,
                filters: { category: [], status: [], site_id: '', department_id: '' },
                detail: null,
                statusForm: { status: 'planned', note: '' },
                formOpen: false,
                editingId: null,
                form: emptyForm(),
                files: { existing: [], added: [], removed: [], drag: false },
                detailFileError: '',
                errors: {},
                busy: false,
                toast: '',
                view: '',
                title: { main: '', sub: '' },
                summary: { total: 0, done: 0, late: 0, upcoming: 0 },
                upcoming: [],
                hover: null,
                hoverPos: { x: 0, y: 0 },
                activities: {},
                year: null,
                yearHtml: '',
                yearEvents: [],
                yearDays: {},
                views: [
                    { key: 'year', label: 'Année' },
                    { key: 'dayGridMonth', label: 'Mois' },
                    { key: 'timeGridWeek', label: 'Semaine', desktop: true },
                    { key: 'listMonth', label: 'Liste' },
                ],

                init() {
                    const mobile = window.matchMedia('(max-width: 767px)').matches;
                    const saved = localStorage.getItem('ptaView');
                    this.calendar = new FullCalendar.Calendar(this.$refs.calendar, {
                        locale: 'fr',
                        initialView: mobile ? 'listMonth' : (['year', 'multiMonthYear', null].includes(saved) ? 'dayGridMonth' : saved),
                        headerToolbar: false,
                        views: {
                            dayGridMonth: { dayHeaderFormat: { weekday: 'short' } },
                            timeGridWeek: { dayHeaderFormat: { weekday: 'short', day: 'numeric' } },
                        },
                        allDayText: 'Journée',
                        noEventsText: 'Aucune activité sur cette période.',
                        height: 'auto',
                        firstDay: 1,
                        fixedWeekCount: false,
                        listDayFormat: { weekday: 'long', day: 'numeric', month: 'long' },
                        listDaySideFormat: false,
                        dayMaxEventRows: 3,
                        eventDisplay: 'block',
                        nowIndicator: true,
                        slotMinTime: '06:00:00',
                        slotMaxTime: '23:00:00',
                        eventTimeFormat: { hour: '2-digit', minute: '2-digit' },
                        selectable: config.canCreate,
                        editable: config.canCreate,
                        eventStartEditable: true,
                        events: (info, success, failure) => this.fetchEvents(info).then(success).catch(failure),
                        eventContent: (arg) => this.renderEvent(arg),
                        eventClick: (info) => this.openDetail(info.event),
                        eventMouseEnter: (info) => this.showHover(info),
                        eventMouseLeave: () => this.hideHover(),
                        eventDragStart: () => this.hideHover(),
                        eventResizeStart: () => this.hideHover(),
                        dateClick: (info) => config.canCreate && this.openCreate(info.dateStr.slice(0, 10), info.allDay ? null : info.dateStr.slice(11, 16)),
                        select: (info) => {
                            if (!config.canCreate) return;
                            const end = new Date(info.end); end.setDate(end.getDate() - (info.allDay ? 1 : 0));
                            // Simple clic (un jour, ou un créneau de 30 min) : déjà géré par dateClick.
                            if (info.allDay && info.startStr === ymd(end)) return;
                            if (!info.allDay && info.end - info.start <= 30 * 60 * 1000) return;
                            this.openCreate(info.startStr.slice(0, 10), info.allDay ? null : info.startStr.slice(11, 16), ymd(end));
                        },
                        eventDrop: (info) => this.move(info),
                        eventResize: (info) => this.move(info),
                        eventDidMount: (info) => info.el.style.setProperty('--c', info.event.backgroundColor),
                        eventsSet: () => this.computeSummary(),
                        datesSet: (info) => {
                            if (this.year) return;
                            this.view = info.view.type;
                            this.setTitle(info.view);
                            this.computeSummary();
                            if (!mobile) localStorage.setItem('ptaView', info.view.type);
                        },
                    });
                    this.calendar.render();
                    if (!mobile && ['year', 'multiMonthYear', null].includes(saved)) this.showYear(new Date().getFullYear());
                    this.loadUpcoming();
                    window.addEventListener('scroll', () => this.hideHover(), { passive: true });
                },

                go(action) {
                    if (!this.year) { this.calendar[action](); return; }
                    this.showYear(action === 'today' ? new Date().getFullYear() : this.year + (action === 'next' ? 1 : -1));
                },

                setView(key) {
                    if (key === 'year') { this.showYear(this.calendar.getDate().getFullYear()); return; }
                    this.year = null;
                    this.hideHover();
                    localStorage.setItem('ptaView', key);
                    this.$nextTick(() => {
                        this.calendar.changeView(key);
                        this.calendar.updateSize();
                        this.view = key;
                        this.setTitle(this.calendar.view);
                        this.computeSummary();
                    });
                },

                openMonth(date) {
                    this.year = null;
                    this.hideHover();
                    localStorage.setItem('ptaView', 'dayGridMonth');
                    this.$nextTick(() => {
                        this.calendar.changeView('dayGridMonth', date);
                        this.calendar.updateSize();
                        this.view = 'dayGridMonth';
                        this.setTitle(this.calendar.view);
                        this.computeSummary();
                    });
                },

                // Fusionne une date avec les informations communes de son activité.
                full(title, props) { return { title, ...(this.activities[props.activityId] ?? {}), status: 'planned', ...props }; },

                // ---- Vue Année : grille maison, une pastille de couleur par activité ----
                showYear(y) {
                    this.year = y;
                    this.view = 'year';
                    this.title = { main: String(y), sub: '' };
                    localStorage.setItem('ptaView', 'year');
                    if (this._yearShown === y) this.yearSummary(); else this.renderYear(y, []);
                    this.loadYear();
                },

                async loadYear() {
                    const y = this.year;
                    if (this._yearShown !== y) this.yearEvents = [];
                    let events;
                    try { events = await this.fetchEvents({ startStr: `${y}-01-01`, endStr: `${y + 1}-01-01` }); } catch { return this.notify('Chargement impossible.'); }
                    if (this.year !== y) return;
                    this.yearEvents = events;
                    this.renderYear(y, events);
                    this.yearSummary();
                },

                yearSummary() {
                    const list = this.yearEvents.filter((e) => e.extendedProps.status !== 'cancelled' && e.start.startsWith(String(this.year)));
                    const count = (st) => list.filter((e) => e.extendedProps.status === st).length;
                    this.summary = { total: list.length, done: count('done'), late: count('late'), upcoming: count('planned') };
                },

                renderYear(y, events) {
                    const map = {};
                    const counts = Array(12).fill(0);
                    for (const e of events) {
                        const act = this.activities[e.extendedProps.activityId] ?? {};
                        const item = { id: e.id, title: e.title, color: e.backgroundColor, status: e.extendedProps.status, auto: e.extendedProps.auto, time: act.time, ev: e };
                        const d = new Date(e.start.slice(0, 10) + 'T12:00:00');
                        const last = e.end ? new Date(e.end.slice(0, 10) + 'T12:00:00') : new Date(d);
                        if (e.allDay && e.end) last.setDate(last.getDate() - 1);
                        if (d.getFullYear() === y && e.extendedProps.status !== 'cancelled') counts[d.getMonth()]++;
                        for (let i = 0; d <= last && i < 62; i++, d.setDate(d.getDate() + 1)) {
                            if (d.getFullYear() !== y) continue;
                            (map[ymd(d)] ??= []).push(item);
                        }
                    }
                    const now = today();
                    let html = '';
                    for (let m = 0; m < 12; m++) {
                        const first = new Date(y, m, 1, 12);
                        const label = first.toLocaleDateString('fr-FR', { month: 'long' });
                        html += `<div><button type="button" class="pta-ytitle" data-month="${ymd(first)}"><span>${label.charAt(0).toUpperCase() + label.slice(1)}</span>`
                            + (counts[m] ? `<em>${counts[m]} activité${counts[m] > 1 ? 's' : ''}</em>` : '') + '</button><div class="pta-ygrid">'
                            + ['L', 'M', 'M', 'J', 'V', 'S', 'D'].map((l) => `<span class="pta-ywd">${l}</span>`).join('')
                            + '<span></span>'.repeat((first.getDay() + 6) % 7);
                        for (let day = 1, n = new Date(y, m + 1, 0).getDate(); day <= n; day++) {
                            const date = ymd(new Date(y, m, day, 12));
                            const items = map[date] ?? [];
                            const wd = new Date(y, m, day).getDay();
                            const cls = ['pta-yday', items.length && 'has', date === now && 'today', (wd === 0 || wd === 6) && 'we'].filter(Boolean).join(' ');
                            const dots = items.slice(0, 4).map((it) => `<i class="s-${it.status}" style="background:${it.color}"></i>`).join('');
                            html += `<button type="button" class="${cls}" data-date="${date}"><span class="n">${day}</span><span class="dots">${dots}</span></button>`;
                        }
                        html += '</div></div>';
                    }
                    this.yearDays = map;
                    this.yearHtml = html;
                    this._yearShown = y;
                },

                yearClick(e) {
                    const month = e.target.closest('[data-month]')?.dataset.month;
                    if (month) return this.openMonth(month);
                    const date = e.target.closest('[data-date]')?.dataset.date;
                    if (!date) return;
                    const items = this.yearDays[date] ?? [];
                    if (items.length === 1) this.openDetail(items[0].ev);
                    else if (items.length > 1) this.openMonth(date);
                    else if (config.canCreate) this.openCreate(date);
                },
                yearOver(e) {
                    const cell = e.target.closest('[data-date]');
                    if (!cell || cell === this._hoverCell) return;
                    this._hoverCell = cell;
                    const items = this.yearDays[cell.dataset.date];
                    if (!items?.length || !window.matchMedia('(hover: hover)').matches) return this.hideHover();
                    clearTimeout(this._hoverT);
                    this._hoverT = setTimeout(() => {
                        const label = new Date(cell.dataset.date + 'T12:00:00').toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
                        this.hover = { day: true, label: label.charAt(0).toUpperCase() + label.slice(1), items };
                        this.placeHover(cell);
                        this.$nextTick(() => this.placeHover(cell));
                    }, 120);
                },
                yearOut(e) {
                    if (e.relatedTarget?.closest?.('[data-date]') === this._hoverCell) return;
                    this._hoverCell = null;
                    this.hideHover();
                },

                // Aperçu léger au survol (souris uniquement).
                showHover(info) {
                    if (!window.matchMedia('(hover: hover)').matches) return;
                    clearTimeout(this._hoverT);
                    this._hoverT = setTimeout(() => {
                        this.hover = this.full(info.event.title, info.event.extendedProps);
                        this.placeHover(info.el);
                        this.$nextTick(() => this.placeHover(info.el));
                    }, 180);
                },
                placeHover(el) {
                    const r = el.getBoundingClientRect();
                    const w = 288, h = this.$refs.hovercard?.offsetHeight || 220, m = 12;
                    const x = Math.max(m, Math.min(r.left, document.documentElement.clientWidth - w - m));
                    let y = r.bottom + 8;
                    if (y + h > document.documentElement.clientHeight - m) y = Math.max(m, r.top - h - 8);
                    this.hoverPos = { x, y };
                },
                hideHover() { clearTimeout(this._hoverT); this.hover = null; },

                setTitle(view) {
                    const d = view.currentStart;
                    const month = d.toLocaleDateString('fr-FR', { month: 'long' });
                    const cap = (t) => t.charAt(0).toUpperCase() + t.slice(1);
                    if (view.type === 'timeGridWeek') {
                        const e = new Date(view.currentEnd); e.setDate(e.getDate() - 1);
                        const short = (x) => x.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' });
                        this.title = { main: d.getMonth() === e.getMonth() ? `${d.getDate()} – ${short(e)}` : `${short(d)} – ${short(e)}`, sub: String(e.getFullYear()) };
                    }
                    else this.title = { main: cap(month), sub: String(d.getFullYear()) };
                },

                computeSummary() {
                    if (!this.calendar || this.year) return;
                    const { currentStart: from, currentEnd: to } = this.calendar.view;
                    const list = this.calendar.getEvents().filter((e) => e.start >= from && e.start < to && e.extendedProps.status !== 'cancelled');
                    const count = (s) => list.filter((e) => e.extendedProps.status === s).length;
                    this.summary = { total: list.length, done: count('done'), late: count('late'), upcoming: count('planned') };
                },

                async loadUpcoming() {
                    const start = new Date(); const end = new Date(); end.setDate(end.getDate() + 90);
                    try {
                        const events = await this.fetchEvents({ startStr: ymd(start), endStr: ymd(end) });
                        this.upcoming = events.filter((e) => !['cancelled', 'done'].includes(e.extendedProps.status) && e.start.slice(0, 10) >= today())
                            .sort((a, b) => a.start.localeCompare(b.start)).slice(0, 5)
                            .map((e) => ({ ...e, extendedProps: this.full(e.title, e.extendedProps) }));
                    } catch { this.upcoming = []; }
                },

                monthShort(date) { return new Date(date.slice(0, 10) + 'T12:00:00').toLocaleDateString('fr-FR', { month: 'short' }).replace('.', ''); },
                relDay(date) {
                    const d = new Date(date.slice(0, 10) + 'T12:00:00'); const t = new Date(today() + 'T12:00:00');
                    const diff = Math.round((d - t) / 86400000);
                    if (diff === 0) return "Aujourd'hui";
                    if (diff === 1) return 'Demain';
                    const wd = d.toLocaleDateString('fr-FR', { weekday: 'long' });
                    return diff < 7 ? wd.charAt(0).toUpperCase() + wd.slice(1) : `${wd.charAt(0).toUpperCase() + wd.slice(1)}, dans ${diff} jours`;
                },

                async fetchEvents(info) {
                    const params = new URLSearchParams({ start: info.startStr.slice(0, 10), end: info.endStr.slice(0, 10) });
                    this.filters.category.forEach((c) => params.append('category[]', c));
                    this.filters.status.forEach((s) => params.append('status[]', s));
                    if (this.filters.site_id) params.set('site_id', this.filters.site_id);
                    if (this.filters.department_id) params.set('department_id', this.filters.department_id);
                    const res = await fetch(`${config.eventsUrl}?${params}`, { headers: { Accept: 'application/json' } });
                    if (!res.ok) throw new Error('Chargement impossible');
                    const data = await res.json();
                    Object.assign(this.activities, data.activities);
                    return data.events;
                },

                renderEvent(arg) {
                    const p = arg.event.extendedProps;
                    const mark = { done: '✓', late: '!', postponed: '↷', cancelled: '' }[p.status] || '';
                    const el = document.createElement('div');
                    el.className = 'fc-event-main-frame flex items-center gap-1 overflow-hidden';
                    if (arg.view.type.startsWith('list')) {
                        el.innerHTML = '';
                        el.append(Object.assign(document.createElement('span'), { className: 'pta-mark', textContent: mark }));
                        el.append(document.createTextNode(arg.event.title));
                        const location = this.activities[p.activityId]?.location;
                        if (location) el.append(Object.assign(document.createElement('span'), { className: 'text-gray-400 font-normal', textContent: ' · ' + location }));
                        return { domNodes: [el] };
                    }
                    if (mark) el.append(Object.assign(document.createElement('span'), { className: 'pta-mark', textContent: mark }));
                    if (arg.timeText && !arg.event.allDay && arg.view.type !== 'dayGridMonth') el.append(Object.assign(document.createElement('span'), { className: 'pta-time', textContent: arg.timeText }));
                    el.append(Object.assign(document.createElement('span'), { className: 'truncate', textContent: arg.event.title }));
                    return { domNodes: [el] };
                },

                refresh() { if (this.year) this.loadYear(); else this.calendar?.refetchEvents(); this.loadUpcoming(); },
                toggleStatus(key) {
                    this.filters.status = this.filters.status.includes(key) ? this.filters.status.filter((s) => s !== key) : [...this.filters.status, key];
                    this.refresh();
                },
                closeAll() { this.detail = null; this.formOpen = false; },
                notify(message) { this.toast = message; clearTimeout(this._t); this._t = setTimeout(() => this.toast = '', 3500); },

                statusLabel(s) { return s === 'late' ? 'En retard' : (config.statuses[s] ?? s); },
                statusBadge(s) { return { done: 'badge-brand', late: 'badge-red', postponed: 'badge-amber', cancelled: 'badge-gray', planned: 'badge-gray' }[s] ?? 'badge-gray'; },
                weekdayName(date) { return date ? days[new Date(date + 'T12:00:00').getDay()] : ''; },

                openDetail(event) {
                    this.detailFileError = '';
                    this.detail = this.full(event.title, event.extendedProps);
                    this.hideHover();
                    this.statusForm = { status: this.detail.auto ? 'done' : (this.detail.savedStatus ?? 'planned'), note: this.detail.note ?? '' };
                },

                openCreate(date = null, time = null, endDate = null) {
                    this.editingId = null;
                    this.errors = {};
                    this.form = emptyForm(date ?? today());
                    this.files = { existing: [], added: [], removed: [], drag: false };
                    if (endDate) this.form.end_date = endDate;
                    if (time) { this.form.all_day = false; this.form.start_time = time; this.form.end_time = this.addHour(time); }
                    this.detail = null;
                    this.formOpen = true;
                    this.$nextTick(() => this.$refs.title?.focus());
                },

                openEdit() {
                    const f = this.detail.form;
                    this.files = { existing: [...(this.detail.attachments ?? [])], added: [], removed: [], drag: false };
                    this.editingId = this.detail.activityId;
                    this.errors = {};
                    this.form = { ...emptyForm(), ...f,
                        pta_category_id: f.pta_category_id ?? '', site_id: f.site_id ?? '', department_id: f.department_id ?? '',
                        responsible_id: f.responsible_id ?? '', recurrence_nth: f.recurrence_nth ?? 1,
                        start_time: f.start_time || '09:00', end_time: f.end_time || '11:00' };
                    this.detail = null;
                    this.formOpen = true;
                },

                addHour(time) { const [h, m] = time.split(':').map(Number); return `${String(Math.min(h + 1, 23)).padStart(2, '0')}:${String(m).padStart(2, '0')}`; },
                toggleDay(d) {
                    const list = this.form.recurrence_days;
                    this.form.recurrence_days = list.includes(d) ? list.filter((x) => x !== d) : [...list, d];
                },
                recurrenceSummary() {
                    const f = this.form; const n = Number(f.recurrence_interval) || 1;
                    const wd = this.weekdayName(f.start_date);
                    const until = f.recurrence_until ? ` jusqu'au ${new Date(f.recurrence_until + 'T12:00:00').toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' })}` : '';
                    const sel = (f.recurrence_days.length ? f.recurrence_days : [new Date(f.start_date + 'T12:00:00').getDay()])
                        .slice().sort((a, b) => ((a + 6) % 7) - ((b + 6) % 7)).map((d) => days[d]).join(', ');
                    const day = f.start_date ? new Date(f.start_date + 'T12:00:00') : null;
                    const nth = { 1: '1er', 2: '2e', 3: '3e', 4: '4e', '-1': 'dernier' }[f.recurrence_nth] ?? '1er';
                    const text = {
                        weekly: `${n > 1 ? `Toutes les ${n} semaines` : 'Chaque semaine'} le ${sel}`,
                        monthly_day: `${n > 1 ? `Tous les ${n} mois` : 'Chaque mois'} le ${day?.getDate() ?? ''}`,
                        monthly_nth: `${n > 1 ? `Tous les ${n} mois` : 'Chaque mois'} le ${nth} ${wd}`,
                        yearly: `${n > 1 ? `Tous les ${n} ans` : 'Chaque année'} le ${day?.toLocaleDateString('fr-FR', { day: 'numeric', month: 'long' }) ?? ''}`,
                    }[f.recurrence] ?? '';
                    return text ? `→ ${text}${until}.` : '';
                },

                async request(url, method, body) {
                    this.busy = true;
                    try {
                        const res = await fetch(url, {
                            method,
                            headers: { 'Content-Type': 'application/json', Accept: 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                            body: body ? JSON.stringify(body) : undefined,
                        });
                        const data = await res.json().catch(() => ({}));
                        if (res.status === 422) {
                            this.errors = Object.fromEntries(Object.entries(data.errors ?? {}).map(([k, v]) => [k.split('.')[0], v[0]]));
                            return null;
                        }
                        if (!res.ok) { this.notify(res.status === 403 ? "Vous n'avez pas le droit de faire cette modification." : 'Une erreur est survenue.'); return null; }
                        return data;
                    } finally { this.busy = false; }
                },

                // ---- Pièces jointes ----
                extOf(name) { return (name.split('.').pop() || '').toLowerCase(); },
                sizeOf(bytes) { return bytes >= 1048576 ? `${(bytes / 1048576).toFixed(1).replace('.', ',')} Mo` : `${Math.max(1, Math.round(bytes / 1024))} Ko`; },
                fileTone(ext) {
                    return { pdf: 'bg-red-50 text-red-600', doc: 'bg-blue-50 text-blue-700', docx: 'bg-blue-50 text-blue-700',
                        xls: 'bg-emerald-50 text-emerald-700', xlsx: 'bg-emerald-50 text-emerald-700',
                        ppt: 'bg-orange-50 text-orange-700', pptx: 'bg-orange-50 text-orange-700' }[ext] ?? 'bg-gray-100 text-gray-600';
                },
                fileSlots() { return config.maxFiles - (this.files.existing.length - this.files.removed.length) - this.files.added.length; },
                addFiles(list) {
                    this.errors.files = null;
                    for (const file of Array.from(list)) {
                        if (this.fileSlots() <= 0) { this.errors.files = `${config.maxFiles} pièces jointes au plus par activité.`; break; }
                        if (!config.fileTypes.includes(this.extOf(file.name))) { this.errors.files = `« ${file.name} » : format non accepté.`; continue; }
                        if (file.size > config.maxFileKb * 1024) { this.errors.files = `« ${file.name} » dépasse 10 Mo.`; continue; }
                        this.files.added.push(file);
                    }
                },
                toggleRemove(id) {
                    this.files.removed = this.files.removed.includes(id) ? this.files.removed.filter((x) => x !== id) : [...this.files.removed, id];
                },
                // Depuis le détail : envoi immédiat, sans passer par le formulaire.
                async attachFromDetail(list) {
                    const files = Array.from(list);
                    const room = config.maxFiles - (this.detail.attachments?.length ?? 0);
                    const bad = files.find((f) => !config.fileTypes.includes(this.extOf(f.name)) || f.size > config.maxFileKb * 1024);
                    this.detailFileError = '';
                    if (bad) { this.detailFileError = `« ${bad.name} » : format non accepté ou fichier de plus de 10 Mo.`; return; }
                    if (files.length > room) { this.detailFileError = `${config.maxFiles} pièces jointes au plus par activité.`; return; }
                    const body = new FormData();
                    files.forEach((file) => body.append('files[]', file));
                    this.busy = true;
                    try {
                        const res = await fetch(`${config.baseUrl}/${this.detail.activityId}/pieces-jointes`, {
                            method: 'POST', body,
                            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) { this.detailFileError = Object.values(data.errors ?? {})[0]?.[0] ?? "Le fichier n'a pas pu être envoyé."; return; }
                        this.detail.attachments = data.attachments;
                        if (this.activities[this.detail.activityId]) this.activities[this.detail.activityId].attachments = data.attachments;
                    } finally { this.busy = false; }
                },

                async syncFiles(activityId) {
                    const csrf = document.querySelector('meta[name=csrf-token]').content;
                    for (const id of this.files.removed) {
                        await fetch(`${config.attachmentsUrl}/${id}`, { method: 'DELETE', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } });
                    }
                    if (!this.files.added.length) return true;
                    const body = new FormData();
                    this.files.added.forEach((file) => body.append('files[]', file));
                    const res = await fetch(`${config.baseUrl}/${activityId}/pieces-jointes`, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body });
                    if (res.ok) return true;
                    const data = await res.json().catch(() => ({}));
                    this.notify(Object.values(data.errors ?? {})[0]?.[0] ?? "Les pièces jointes n'ont pas pu être envoyées.");
                    return false;
                },

                async saveActivity() {
                    this.errors = {};
                    const payload = { ...this.form,
                        recurrence: this.form.recurrence || null, recurrence_until: this.form.recurrence_until || null,
                        auto_validate: !!this.form.recurrence && !!this.form.auto_validate,
                        pta_category_id: this.form.pta_category_id || null, responsible_id: this.form.responsible_id || null,
                        site_id: this.form.site_id || null, department_id: this.form.department_id || null,
                        start_time: this.form.all_day ? null : this.form.start_time, end_time: this.form.all_day ? null : (this.form.end_time || null) };
                    const data = this.editingId
                        ? await this.request(`${config.baseUrl}/${this.editingId}`, 'PUT', payload)
                        : await this.request(config.storeUrl, 'POST', payload);
                    if (!data) return;
                    this.busy = true;
                    const filesOk = await this.syncFiles(this.editingId ?? data.id).finally(() => this.busy = false);
                    this.formOpen = false;
                    if (filesOk) this.notify(data.message);
                    this.refresh();
                },

                async saveStatus() {
                    const data = await this.request(`${config.baseUrl}/${this.detail.activityId}/statut`, 'PATCH',
                        { date: this.detail.date, status: this.statusForm.status, note: this.statusForm.note });
                    if (!data) return;
                    this.detail = null;
                    this.notify(data.message);
                    this.refresh();
                },

                async removeActivity() {
                    const ok = await window.confirmDialog(this.detail.recurring
                        ? { title: `Supprimer toute la série « ${this.detail.title} » ?`, message: 'Toutes les dates de la série seront supprimées. Pour une seule date, marquez-la plutôt « Annulée ».', button: 'Supprimer la série' }
                        : { title: `Supprimer « ${this.detail.title} » ?`, message: 'Cette activité sera retirée du calendrier.', button: 'Supprimer' });
                    if (!ok) return;
                    const data = await this.request(`${config.baseUrl}/${this.detail.activityId}`, 'DELETE');
                    if (!data) return;
                    this.detail = null;
                    this.notify(data.message);
                    this.refresh();
                },

                async move(info) {
                    const e = info.event;
                    const data = await this.request(`${config.baseUrl}/${e.extendedProps.activityId}/deplacer`, 'PATCH', {
                        date: e.extendedProps.date, start: e.startStr, end: e.endStr || null, all_day: e.allDay,
                    });
                    if (!data) { info.revert(); return; }
                    this.notify(data.message);
                    this.refresh();
                },
            };
        }
    </script>
</x-app-layout>
