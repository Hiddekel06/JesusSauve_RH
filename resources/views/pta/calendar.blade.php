@php
    $canCreate = count($targets['levels']) > 0;
    $config = [
        'eventsUrl' => route('pta.events'),
        'baseUrl' => url('pta/activites'),
        'storeUrl' => route('pta.store'),
        'canCreate' => $canCreate,
        'levels' => $targets['levels'],
        'sites' => $targets['sites']->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values(),
        'departments' => $targets['departments']->map(fn ($d) => ['id' => $d->id, 'name' => $d->name.($d->site ? ' · '.$d->site->name : '')])->values(),
        'statuses' => config('pta.statuses'),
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
            <div class="card min-w-0 p-3 sm:p-5">
                <div x-ref="calendar" class="pta-calendar"></div>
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
                                <span class="mt-2 inline-flex" :class="statusBadge(detail.status)" x-text="statusLabel(detail.status)"></span>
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

                            {{-- Suivi --}}
                            <div x-show="detail.canManage" class="rounded-xl border border-gray-200 p-4">
                                <p class="section-title mb-3">Suivi <span x-show="detail.recurring" class="normal-case tracking-normal text-gray-400">(cette date uniquement)</span></p>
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
                                        <select id="a-rec" class="input" x-model="form.recurrence">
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
                        </div>

                        <div class="flex items-center justify-end gap-2 border-t border-gray-100 bg-gray-50/60 px-6 py-4">
                            <button type="button" @click="formOpen = false" class="btn-ghost">Annuler</button>
                            <button type="submit" :disabled="busy" class="btn-primary" x-text="editingId ? 'Enregistrer' : 'Ajouter au calendrier'"></button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Message éphémère --}}
        <div x-show="toast" x-cloak x-transition.opacity class="fixed bottom-6 left-1/2 z-[100] -translate-x-1/2 rounded-xl bg-gray-900 px-4 py-2.5 text-sm text-white shadow-pop" x-text="toast"></div>
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.15/locales/fr.global.min.js"></script>
    @endpush

    <style>
        .pta-calendar { --fc-border-color: #e4e4e7; --fc-today-bg-color: #f1f6f3; --fc-page-bg-color: #fff;
            --fc-neutral-bg-color: #fafafa; --fc-list-event-hover-bg-color: #f4f4f5; --fc-event-border-color: transparent; font-size: .8125rem; }
        .pta-calendar .fc-toolbar.fc-header-toolbar { margin-bottom: 1rem; gap: .5rem; flex-wrap: wrap; }
        .pta-calendar .fc-toolbar-title { font-size: 1.125rem; font-weight: 600; color: #18181b; text-transform: capitalize; }
        .pta-calendar .fc-button { background: #fff; border: 1px solid #e4e4e7; color: #3f3f46; font-weight: 500; font-size: .8125rem;
            padding: .4rem .75rem; border-radius: .5rem; box-shadow: 0 1px 2px rgb(0 0 0 / .04); text-transform: none; }
        .pta-calendar .fc-button:hover { background: #f4f4f5; color: #18181b; border-color: #e4e4e7; }
        .pta-calendar .fc-button:focus { box-shadow: 0 0 0 3px rgb(26 61 46 / .15) !important; }
        .pta-calendar .fc-button-primary:not(:disabled).fc-button-active, .pta-calendar .fc-button-primary:not(:disabled):active {
            background: #1a3d2e; border-color: #1a3d2e; color: #fff; }
        .pta-calendar .fc-button-primary:disabled { background: #fff; color: #a1a1aa; border-color: #e4e4e7; opacity: 1; }
        .pta-calendar .fc-button-group > .fc-button { border-radius: 0; }
        .pta-calendar .fc-button-group > .fc-button:first-child { border-radius: .5rem 0 0 .5rem; }
        .pta-calendar .fc-button-group > .fc-button:last-child { border-radius: 0 .5rem .5rem 0; }
        .pta-calendar .fc-col-header-cell-cushion { font-size: .7rem; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: #71717a; padding: .5rem 0; }
        .pta-calendar .fc-daygrid-day-number { font-size: .75rem; color: #52525b; padding: .35rem .5rem; }
        .pta-calendar .fc-day-today .fc-daygrid-day-number { background: #1a3d2e; color: #fff; border-radius: 999px; min-width: 1.5rem; text-align: center; margin: .2rem; padding: .15rem .4rem; }
        .pta-calendar .fc-event { border-radius: .375rem; padding: 1px 4px; cursor: pointer; font-weight: 500; }
        .pta-calendar .fc-daygrid-dot-event { color: #27272a; }
        .pta-calendar .fc-daygrid-dot-event:hover { background: #f4f4f5; }
        .pta-calendar .fc-multimonth { border: 0; }
        .pta-calendar .fc-multimonth-title { font-size: .875rem; font-weight: 600; color: #18181b; text-transform: capitalize; padding: .75rem 0 .5rem; }
        .pta-calendar .fc-multimonth-month { padding: 0 .5rem 1rem; }
        .pta-calendar .fc-list-day-cushion { background: #fafafa; }
        .pta-calendar .fc-list-event-title, .pta-calendar .fc-list-event-time { font-size: .8125rem; }
        .pta-calendar .fc-more-link { font-size: .7rem; color: #52525b; font-weight: 500; }
        /* Statuts */
        .pta-calendar .pta-done { opacity: .7; }
        .pta-calendar .pta-cancelled { opacity: .4; text-decoration: line-through; }
        .pta-calendar .pta-postponed { opacity: .6; font-style: italic; }
        .pta-calendar .pta-late { box-shadow: inset 3px 0 0 #dc2626; }
        .pta-calendar .pta-mark { font-weight: 700; margin-right: 2px; }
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
                recurrence_days: [], recurrence_nth: 1, recurrence_until: '',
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
                errors: {},
                busy: false,
                toast: '',

                init() {
                    const mobile = window.matchMedia('(max-width: 767px)').matches;
                    const saved = localStorage.getItem('ptaView');
                    this.calendar = new FullCalendar.Calendar(this.$refs.calendar, {
                        locale: 'fr',
                        initialView: mobile ? 'listMonth' : (saved || 'multiMonthYear'),
                        headerToolbar: mobile
                            ? { left: 'prev,next', center: 'title', right: 'today' }
                            : { left: 'prev,next today', center: 'title', right: 'multiMonthYear,dayGridMonth,timeGridWeek,listMonth' },
                        footerToolbar: mobile ? { center: 'multiMonthYear,dayGridMonth,listMonth' } : false,
                        buttonText: { today: "Aujourd'hui", year: 'Année', month: 'Mois', week: 'Semaine', list: 'Liste' },
                        views: {
                            multiMonthYear: { buttonText: 'Année', multiMonthMaxColumns: 3, multiMonthMinWidth: 260 },
                            listMonth: { buttonText: 'Liste' },
                        },
                        height: 'auto',
                        firstDay: 1,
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
                        datesSet: (info) => { if (!mobile) localStorage.setItem('ptaView', info.view.type); },
                    });
                    this.calendar.render();
                },

                async fetchEvents(info) {
                    const params = new URLSearchParams({ start: info.startStr.slice(0, 10), end: info.endStr.slice(0, 10) });
                    this.filters.category.forEach((c) => params.append('category[]', c));
                    this.filters.status.forEach((s) => params.append('status[]', s));
                    if (this.filters.site_id) params.set('site_id', this.filters.site_id);
                    if (this.filters.department_id) params.set('department_id', this.filters.department_id);
                    const res = await fetch(`${config.eventsUrl}?${params}`, { headers: { Accept: 'application/json' } });
                    if (!res.ok) throw new Error('Chargement impossible');
                    return res.json();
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
                        if (p.location) el.append(Object.assign(document.createElement('span'), { className: 'text-gray-400 font-normal', textContent: ' · ' + p.location }));
                        return { domNodes: [el] };
                    }
                    if (mark) el.append(Object.assign(document.createElement('span'), { className: 'pta-mark', textContent: mark }));
                    if (arg.timeText && !arg.event.allDay) el.append(Object.assign(document.createElement('span'), { className: 'opacity-80', textContent: arg.timeText }));
                    el.append(Object.assign(document.createElement('span'), { className: 'truncate', textContent: arg.event.title }));
                    return { domNodes: [el] };
                },

                refresh() { this.calendar?.refetchEvents(); },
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
                    this.detail = { title: event.title, ...event.extendedProps };
                    this.statusForm = { status: event.extendedProps.savedStatus, note: event.extendedProps.note ?? '' };
                },

                openCreate(date = null, time = null, endDate = null) {
                    this.editingId = null;
                    this.errors = {};
                    this.form = emptyForm(date ?? today());
                    if (endDate) this.form.end_date = endDate;
                    if (time) { this.form.all_day = false; this.form.start_time = time; this.form.end_time = this.addHour(time); }
                    this.detail = null;
                    this.formOpen = true;
                    this.$nextTick(() => this.$refs.title?.focus());
                },

                openEdit() {
                    const f = this.detail.form;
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

                async saveActivity() {
                    this.errors = {};
                    const payload = { ...this.form,
                        recurrence: this.form.recurrence || null, recurrence_until: this.form.recurrence_until || null,
                        pta_category_id: this.form.pta_category_id || null, responsible_id: this.form.responsible_id || null,
                        site_id: this.form.site_id || null, department_id: this.form.department_id || null,
                        start_time: this.form.all_day ? null : this.form.start_time, end_time: this.form.all_day ? null : (this.form.end_time || null) };
                    const data = this.editingId
                        ? await this.request(`${config.baseUrl}/${this.editingId}`, 'PUT', payload)
                        : await this.request(config.storeUrl, 'POST', payload);
                    if (!data) return;
                    this.formOpen = false;
                    this.notify(data.message);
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
                    const msg = this.detail.recurring
                        ? `Supprimer toute la série « ${this.detail.title} » ? Pour une seule date, marquez-la plutôt « Annulée ».`
                        : `Supprimer « ${this.detail.title} » ?`;
                    if (!confirm(msg)) return;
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
