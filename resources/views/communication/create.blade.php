@php
    $lists = [
        'sites' => $sites->map(fn ($s) => ['id' => (string) $s->id, 'name' => $s->name])->values(),
        'departments' => $departments->map(fn ($d) => ['id' => (string) $d->id, 'name' => $d->name, 'hint' => $d->site?->name])->values(),
        'roles' => $roles->map(fn ($r) => ['id' => $r->slug, 'name' => $r->name])->values(),
    ];
@endphp
<x-app-layout title="Nouveau message">
    <form method="POST" action="{{ route('communication.store') }}" x-data="composer(@js($lists), @js(['preview' => route('communication.preview'), 'people' => route('communication.people')]))"
          x-init="init()" @submit="confirmSend($event)" class="grid grid-cols-1 gap-6 pb-24 lg:grid-cols-[minmax(0,1fr)_21rem] lg:pb-0">
        @csrf
        <input type="hidden" name="audience_type" :value="type">
        <template x-for="id in currentIds()" :key="id"><input type="hidden" name="audience_ids[]" :value="id"></template>

        <div class="space-y-6">
            {{-- En-tête dans la colonne de gauche : l'aperçu peut ainsi occuper toute la hauteur à droite --}}
            <x-page-header title="Nouveau message" subtitle="La notification part sur l'application ; ajoutez un SMS ou un email si besoin." class="!mb-0">
                <x-slot name="actions">
                    <a href="{{ route('communication.index') }}" class="btn-secondary">Annuler</a>
                </x-slot>
            </x-page-header>
            <x-flash />

            {{-- Destinataires --}}
            <div class="card">
                <div class="card-header"><h2 class="card-title">À qui ?</h2>
                    <span class="text-sm text-gray-500"><span class="font-semibold text-gray-900" x-text="counts.total ?? '…'"></span> destinataire<span x-show="counts.total > 1">s</span></span>
                </div>
                <div class="card-body space-y-4">
                    <div class="flex flex-wrap gap-1.5">
                        @foreach(['all' => 'Tout le monde', 'sites' => 'Sites', 'departments' => 'Départements', 'roles' => 'Rôles', 'users' => 'Personnes'] as $key => $label)
                            @continue($key === 'sites' && $sites->count() < 2)
                            <button type="button" @click="setType('{{ $key }}')"
                                    :class="type === '{{ $key }}' ? 'border-brand-800 bg-brand-800 text-white' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50'"
                                    class="rounded-full border px-3.5 py-1.5 text-sm font-medium transition-colors">{{ $label }}</button>
                        @endforeach
                    </div>

                    <p x-show="type === 'all'" class="text-sm text-gray-500">
                        Toutes les personnes de votre périmètre ({{ $reach }} au total).
                    </p>

                    <template x-if="['sites', 'departments', 'roles'].includes(type)">
                        <div>
                            <input type="search" x-model="filter" class="input mb-2" placeholder="Filtrer…">
                            <div class="max-h-64 space-y-0.5 overflow-y-auto rounded-lg border border-gray-200 p-1.5">
                                <template x-for="item in lists[type].filter((i) => !filter || (i.name + ' ' + (i.hint ?? '')).toLowerCase().includes(filter.toLowerCase()))" :key="item.id">
                                    <label class="flex cursor-pointer items-center gap-2.5 rounded-md px-2.5 py-1.5 text-sm hover:bg-gray-50">
                                        <input type="checkbox" class="checkbox" :value="item.id" x-model="selected[type]" @change="refreshCounts()">
                                        <span class="text-gray-800" x-text="item.name"></span>
                                        <span class="text-xs text-gray-400" x-show="item.hint" x-text="item.hint"></span>
                                    </label>
                                </template>
                                <p x-show="!lists[type].length" class="px-2.5 py-2 text-sm text-gray-500">Aucun élément dans votre périmètre.</p>
                            </div>
                        </div>
                    </template>

                    <div x-show="type === 'users'" class="space-y-3">
                        <div class="relative">
                            <input type="search" x-model="q" @input.debounce.250ms="searchPeople()" class="input" placeholder="Rechercher un nom, un téléphone, un email…">
                            <div x-show="results.length" x-cloak @click.outside="results = []" class="absolute z-10 mt-1 max-h-64 w-full overflow-y-auto rounded-xl border border-gray-200 bg-white p-1 shadow-pop">
                                <template x-for="p in results" :key="p.id">
                                    <button type="button" @click="addPerson(p)" class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm hover:bg-gray-50">
                                        <span class="text-gray-900" x-text="p.name"></span><span class="text-xs text-gray-400" x-text="p.hint"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="p in people" :key="p.id">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 py-1 pl-3 pr-1.5 text-sm text-gray-800">
                                    <span x-text="p.name"></span>
                                    <button type="button" @click="removePerson(p.id)" class="flex h-5 w-5 items-center justify-center rounded-full text-gray-500 hover:bg-gray-200" aria-label="Retirer">✕</button>
                                </span>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Message --}}
            <div class="card">
                <div class="card-header"><h2 class="card-title">Message</h2></div>
                <div class="card-body space-y-4">
                    <div>
                        <label class="label" for="m-title">Titre</label>
                        <input id="m-title" name="title" x-model="title" maxlength="120" required class="input" placeholder="Ex. Répétition générale samedi">
                    </div>
                    <div>
                        <div class="flex items-baseline justify-between">
                            <label class="label" for="m-body">Message</label>
                            <span class="text-xs text-gray-400" x-text="body.length + ' / 2000'"></span>
                        </div>
                        <textarea id="m-body" name="body" x-model="body" rows="5" maxlength="2000" required class="input" placeholder="Votre message…"></textarea>
                    </div>
                    <div>
                        <label class="label" for="m-url">Lien à ouvrir <span class="font-normal text-gray-400">(facultatif)</span></label>
                        <select id="m-url" name="url" class="input">
                            <option value="">Aucun : ouvrir la boîte de notifications</option>
                            <option value="{{ route('pta.calendar', [], false) }}">Le calendrier</option>
                            <option value="{{ route('attendance.mine', [], false) }}">Mon pointage</option>
                            <option value="{{ route('dashboard', [], false) }}">Le tableau de bord</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- Canaux --}}
            <div class="card">
                <div class="card-header"><h2 class="card-title">Comment ?</h2></div>
                <div class="card-body grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="rounded-xl border-2 border-brand-800 bg-brand-50/60 p-4">
                        <p class="flex items-center justify-between text-sm font-semibold text-gray-900">Notification <span class="badge-brand">Toujours</span></p>
                        <p class="mt-1 text-xs text-gray-600">Sur l'application et le téléphone de ceux qui l'ont activée.</p>
                        <p class="mt-2 text-xs text-gray-500"><span class="font-semibold text-gray-900" x-text="counts.push ?? '…'"></span> avec un appareil</p>
                    </div>
                    <label class="block rounded-xl border-2 p-4 transition-colors {{ $smsEnabled ? 'cursor-pointer' : 'cursor-not-allowed opacity-60' }}"
                           :class="channels.includes('sms') ? 'border-brand-800 bg-brand-50/60' : 'border-gray-200 hover:border-gray-300'">
                        <span class="flex items-center justify-between text-sm font-semibold text-gray-900">SMS
                            <input type="checkbox" name="channels[]" value="sms" x-model="channels" class="checkbox" @disabled(! $smsEnabled)></span>
                        <span class="mt-1 block text-xs text-gray-600">{{ $smsEnabled ? 'Payant : à réserver aux messages importants.' : 'Pas encore configuré.' }}</span>
                        <span class="mt-2 block text-xs text-gray-500"><span class="font-semibold text-gray-900" x-text="counts.phone ?? '…'"></span> avec un numéro
                            <span x-show="channels.includes('sms')" x-text="' · ' + smsSegments() + ' SMS chacun'"></span></span>
                    </label>
                    <label class="block rounded-xl border-2 p-4 transition-colors {{ $mailEnabled ? 'cursor-pointer' : 'cursor-not-allowed opacity-60' }}"
                           :class="channels.includes('email') ? 'border-brand-800 bg-brand-50/60' : 'border-gray-200 hover:border-gray-300'">
                        <span class="flex items-center justify-between text-sm font-semibold text-gray-900">Email
                            <input type="checkbox" name="channels[]" value="email" x-model="channels" class="checkbox" @disabled(! $mailEnabled)></span>
                        <span class="mt-1 block text-xs text-gray-600">{{ $mailEnabled ? 'Pour les messages longs ou à garder.' : 'Pas encore configuré.' }}</span>
                        <span class="mt-2 block text-xs text-gray-500"><span class="font-semibold text-gray-900" x-text="counts.email ?? '…'"></span> avec un email</span>
                    </label>
                </div>
            </div>
        </div>

        {{-- Aperçu : les 3 canaux défilent en boucle --}}
        @php
            $commSettings = app(\App\Services\Communication\CommunicationSettings::class);
            $smsSender = $commSettings->get('sms.sender_name') ?: 'JESUSSAUVE';
            $mailFrom = $commSettings->get('mail.from_name') ?: 'Jésus Sauve';
        @endphp
        <aside class="lg:flex lg:flex-col">
            <div class="card p-4 lg:sticky lg:top-20" @mouseenter="paused = true" @mouseleave="paused = false">

                {{-- Onglets avec barre de progression --}}
                <div class="mb-4 grid grid-cols-3 gap-1.5">
                    <template x-for="(tab, i) in previews" :key="tab.key">
                        <button type="button" @click="showPreview(i)" class="group text-left">
                            <span class="flex items-center gap-1 text-xs font-medium transition-colors"
                                  :class="slide === i ? 'text-gray-900' : 'text-gray-400 group-hover:text-gray-600'">
                                <span x-text="tab.label"></span>
                                <svg x-show="tab.key === 'push' || channels.includes(tab.key)" class="h-3 w-3 text-brand-700" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                            </span>
                            <span class="mt-1.5 block h-0.5 overflow-hidden rounded-full bg-gray-100">
                                <span class="block h-full rounded-full bg-brand-800" :style="`width: ${slide === i ? progress : (slide > i ? 100 : 0)}%`"></span>
                            </span>
                        </button>
                    </template>
                </div>

                {{-- Téléphone --}}
                <div class="relative mx-auto aspect-[9/19.5] h-[34rem] max-w-full rounded-[2.75rem] bg-gray-950 p-[0.55rem] shadow-xl ring-1 ring-gray-800 lg:aspect-auto lg:h-[min(39rem,calc(100vh-12rem))] lg:min-h-[24rem] lg:w-[18.5rem]">
                    {{-- Boutons latéraux --}}
                    <span class="absolute -left-[3px] top-[18%] h-[6%] w-[3px] rounded-l bg-gray-800"></span>
                    <span class="absolute -left-[3px] top-[27%] h-[10%] w-[3px] rounded-l bg-gray-800"></span>
                    <span class="absolute -right-[3px] top-[24%] h-[13%] w-[3px] rounded-r bg-gray-800"></span>
                    <div class="relative h-full w-full overflow-hidden rounded-[2.25rem] bg-white">
                        {{-- Barre d'état + encoche --}}
                        <div class="absolute inset-x-0 top-0 z-20 flex h-9 items-center justify-between px-6 text-[11px] font-semibold"
                             :class="slide === 0 ? 'text-white' : 'text-gray-900'">
                            <span x-text="previewTime()"></span>
                            <span class="flex items-center gap-1">
                                <svg class="h-2.5 w-4" viewBox="0 0 18 12" fill="currentColor"><rect x="0" y="8" width="3" height="4" rx="1"/><rect x="5" y="5" width="3" height="7" rx="1"/><rect x="10" y="2.5" width="3" height="9.5" rx="1"/><rect x="15" y="0" width="3" height="12" rx="1"/></svg>
                                <svg class="h-3 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M2 8.5a15 15 0 0120 0M5.5 12.5a10 10 0 0113 0M9 16.5a5 5 0 016 0"/><circle cx="12" cy="20" r="1" fill="currentColor"/></svg>
                                <span class="relative ml-0.5 flex h-2.5 w-5 items-center rounded-[3px] border border-current p-[1px] opacity-90"><span class="h-full w-3/4 rounded-[1px] bg-current"></span></span>
                            </span>
                        </div>
                        <span class="absolute left-1/2 top-2 z-30 h-[1.35rem] w-[5.5rem] -translate-x-1/2 rounded-full bg-gray-950"></span>
                        {{-- Barre d'accueil --}}
                        <span class="absolute bottom-1.5 left-1/2 z-30 h-1 w-24 -translate-x-1/2 rounded-full" :class="slide === 0 ? 'bg-white/80' : 'bg-gray-900/80'"></span>

                        {{-- 1. Notification sur l'écran verrouillé --}}
                        <div x-show="slide === 0" x-transition:enter="transition duration-500 ease-out" x-transition:enter-start="opacity-0 translate-x-6"
                             x-transition:leave="transition duration-300 ease-in absolute inset-0" x-transition:leave-end="opacity-0 -translate-x-6"
                             class="absolute inset-0 flex flex-col bg-brand-900 px-3 pt-14 text-white">
                            <p class="text-center text-[11px] font-medium text-white/70" x-text="previewDate()"></p>
                            <p class="text-center text-5xl font-light tracking-tight" x-text="previewTime()"></p>
                            <div class="mt-8 rounded-2xl bg-white/90 p-3 text-gray-900 shadow-lg backdrop-blur">
                                <div class="flex items-center gap-2 text-[10px] uppercase tracking-wide text-gray-500">
                                    <img src="{{ asset('icon-192.png') }}" class="h-4 w-4 rounded" alt=""> Jésus Sauve <span class="ml-auto normal-case tracking-normal">maintenant</span>
                                </div>
                                <p class="mt-1.5 text-[13px] font-semibold leading-snug" x-text="title || 'Titre du message'"></p>
                                <p class="mt-0.5 line-clamp-4 whitespace-pre-line text-[13px] leading-snug text-gray-700" x-text="body || 'Votre message apparaîtra ici.'"></p>
                            </div>
                            <p class="mt-auto pb-6 text-center text-[10px] text-white/50">Toucher pour ouvrir l'application</p>
                        </div>

                        {{-- 2. SMS --}}
                        <div x-show="slide === 1" x-cloak x-transition:enter="transition duration-500 ease-out" x-transition:enter-start="opacity-0 translate-x-6"
                             x-transition:leave="transition duration-300 ease-in absolute inset-0" x-transition:leave-end="opacity-0 -translate-x-6"
                             class="absolute inset-0 flex flex-col bg-white">
                            <div class="border-b border-gray-100 bg-gray-50 px-3 pb-2.5 pt-11 text-center">
                                <span class="mx-auto flex h-9 w-9 items-center justify-center rounded-full bg-gray-300 text-xs font-semibold text-white">{{ mb_strtoupper(mb_substr($smsSender, 0, 2)) }}</span>
                                <p class="mt-1 text-[11px] font-medium text-gray-900">{{ $smsSender }}</p>
                            </div>
                            <div class="flex-1 overflow-hidden px-3 py-3">
                                <p class="mb-2 text-center text-[10px] text-gray-400">SMS · <span x-text="'Aujourd\'hui ' + previewTime()"></span></p>
                                <div class="max-w-[85%] rounded-2xl rounded-bl-md bg-gray-100 px-3 py-2 text-[13px] leading-snug text-gray-900">
                                    <span class="line-clamp-[9] whitespace-pre-line" x-text="(title || 'Titre du message') + ' : ' + (body || 'Votre message apparaîtra ici.')"></span>
                                </div>
                                <p class="mt-1.5 text-[10px] text-gray-400" x-text="smsSegments() + ' SMS par destinataire'"></p>
                            </div>
                            <p x-show="!channels.includes('sms')" class="mx-3 mb-5 rounded-lg bg-amber-50 px-2.5 py-1.5 text-center text-[11px] text-amber-800">Non coché pour cet envoi</p>
                        </div>

                        {{-- 3. Email --}}
                        <div x-show="slide === 2" x-cloak x-transition:enter="transition duration-500 ease-out" x-transition:enter-start="opacity-0 translate-x-6"
                             x-transition:leave="transition duration-300 ease-in absolute inset-0" x-transition:leave-end="opacity-0 -translate-x-6"
                             class="absolute inset-0 flex flex-col bg-gray-100">
                            <div class="bg-white px-4 pb-2.5 pt-11">
                                <p class="truncate text-[13px] font-semibold text-gray-900" x-text="title || 'Titre du message'"></p>
                                <p class="mt-0.5 text-[10px] text-gray-500">De : {{ $mailFrom }}</p>
                            </div>
                            <div class="m-2.5 flex-1 overflow-hidden rounded-xl bg-white shadow-sm">
                                <div class="flex items-center gap-2 bg-brand-900 px-3 py-2.5">
                                    <img src="{{ asset('icon-192.png') }}" class="h-5 w-5 rounded bg-white" alt="">
                                    <span class="text-[11px] font-semibold text-white">Jésus Sauve</span>
                                </div>
                                <div class="px-3 py-3">
                                    <p class="text-[13px] font-semibold text-gray-900" x-text="title || 'Titre du message'"></p>
                                    <p class="mt-1 line-clamp-6 whitespace-pre-line text-[12px] leading-relaxed text-gray-600" x-text="body || 'Votre message apparaîtra ici.'"></p>
                                    <span class="mt-3 inline-block rounded-md bg-brand-800 px-2.5 py-1.5 text-[10px] font-semibold text-white">Ouvrir dans l'application</span>
                                </div>
                            </div>
                            <p x-show="!channels.includes('email')" class="mx-3 mb-5 rounded-lg bg-amber-50 px-2.5 py-1.5 text-center text-[11px] text-amber-800">Non coché pour cet envoi</p>
                        </div>
                    </div>
                </div>
            </div>
            {{-- Bouton d'envoi : flotte en bas de l'écran (collant) puis se pose à la fin du formulaire ; barre fixe sur mobile --}}
            <div class="fixed inset-x-0 bottom-0 z-30 border-t border-gray-200 bg-white/95 px-4 py-3 backdrop-blur lg:sticky lg:bottom-20 lg:z-20 lg:mt-auto lg:border-0 lg:bg-transparent lg:p-0 lg:pt-6 lg:backdrop-blur-none">
                <button type="submit" class="btn-primary w-full disabled:bg-gray-400 disabled:opacity-100 lg:py-3 lg:shadow-lg lg:shadow-brand-900/25" :disabled="!counts.total">
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/></svg>
                    <span x-text="'Envoyer à ' + (counts.total ?? '…') + ' personne' + (counts.total > 1 ? 's' : '')"></span>
                </button>
                <p class="mt-1.5 text-center text-xs text-gray-500 lg:hidden">
                    Notification<span x-show="channels.includes('sms')"> + SMS</span><span x-show="channels.includes('email')"> + email</span>
                </p>
            </div>
        </aside>
    </form>

    <script>
        function composer(lists, urls) {
            // Caractères de l'alphabet SMS standard (GSM 03.38) : au-delà, un SMS ne contient que 70 caractères.
            const gsm = /^[@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !"#¤%&'()*+,\-./0-9:;<=>?¡A-ZÄÖÑÜ§¿a-zäöñüà^{}\\\[~\]|€]*$/;
            return {
                lists, type: 'all', filter: '', selected: { sites: [], departments: [], roles: [] },
                q: '', results: [], people: [], title: '', body: '', channels: [], counts: {},
                previews: [{ key: 'push', label: 'Notification' }, { key: 'sms', label: 'SMS' }, { key: 'email', label: 'Email' }],
                slide: 0, progress: 0, paused: false, now: new Date(),
                init() {
                    this.refreshCounts();
                    // Défilement en boucle des 3 aperçus (4 s chacun), en pause au survol.
                    setInterval(() => {
                        this.now = new Date();
                        if (this.paused) return;
                        this.progress += 100 / 80;
                        if (this.progress >= 100) this.showPreview((this.slide + 1) % this.previews.length);
                    }, 50);
                },
                showPreview(i) { this.slide = i; this.progress = 0; },
                previewTime() { return this.now.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }); },
                previewDate() { const d = this.now.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' }); return d.charAt(0).toUpperCase() + d.slice(1); },
                setType(t) { this.type = t; this.filter = ''; this.refreshCounts(); },
                currentIds() { return this.type === 'users' ? this.people.map((p) => p.id) : (this.type === 'all' ? [] : this.selected[this.type]); },
                async refreshCounts() {
                    clearTimeout(this._t);
                    this._t = setTimeout(async () => {
                        const params = new URLSearchParams({ audience_type: this.type });
                        this.currentIds().forEach((id) => params.append('audience_ids[]', id));
                        if (this.type !== 'all' && !this.currentIds().length) { this.counts = { total: 0, push: 0, phone: 0, email: 0 }; return; }
                        const res = await fetch(`${urls.preview}?${params}`, { headers: { Accept: 'application/json' } });
                        if (res.ok) this.counts = await res.json();
                    }, 200);
                },
                async searchPeople() {
                    if (this.q.trim().length < 2) { this.results = []; return; }
                    const res = await fetch(`${urls.people}?q=${encodeURIComponent(this.q)}`, { headers: { Accept: 'application/json' } });
                    if (res.ok) this.results = (await res.json()).filter((p) => !this.people.some((x) => x.id === p.id));
                },
                addPerson(p) { this.people.push(p); this.results = []; this.q = ''; this.refreshCounts(); },
                removePerson(id) { this.people = this.people.filter((p) => p.id !== id); this.refreshCounts(); },
                smsSegments() {
                    const text = `${this.title} : ${this.body}`;
                    const unicode = !gsm.test(text);
                    const single = unicode ? 70 : 160, multi = unicode ? 67 : 153;
                    return text.length <= single ? 1 : Math.ceil(text.length / multi);
                },
                confirmSend(e) {
                    if (!this.channels.includes('sms')) return;
                    const total = (this.counts.phone ?? 0) * this.smsSegments();
                    if (!confirm(`Cet envoi va consommer environ ${total} SMS. Continuer ?`)) e.preventDefault();
                },
            };
        }
    </script>
</x-app-layout>
