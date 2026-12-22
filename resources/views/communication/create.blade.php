@php
    $lists = [
        'sites' => $sites->map(fn ($s) => ['id' => (string) $s->id, 'name' => $s->name])->values(),
        'departments' => $departments->map(fn ($d) => ['id' => (string) $d->id, 'name' => $d->name, 'hint' => $d->site?->name])->values(),
        'roles' => $roles->map(fn ($r) => ['id' => $r->slug, 'name' => $r->name])->values(),
    ];
@endphp
<x-app-layout title="Nouveau message">
    <x-page-header title="Nouveau message" subtitle="La notification part sur l'application ; ajoutez un SMS ou un email si besoin.">
        <x-slot name="actions">
            <a href="{{ route('communication.index') }}" class="btn-secondary">Annuler</a>
        </x-slot>
    </x-page-header>

    <x-flash />

    <form method="POST" action="{{ route('communication.store') }}" x-data="composer(@js($lists), @js(['preview' => route('communication.preview'), 'people' => route('communication.people')]))"
          x-init="init()" @submit="confirmSend($event)" class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        @csrf
        <input type="hidden" name="audience_type" :value="type">
        <template x-for="id in currentIds()" :key="id"><input type="hidden" name="audience_ids[]" :value="id"></template>

        <div class="space-y-6">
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

        {{-- Aperçu --}}
        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
            <div class="card p-5">
                <p class="section-title mb-3">Aperçu de la notification</p>
                <div class="rounded-2xl bg-gray-900 p-3">
                    <div class="rounded-xl bg-white/95 p-3 shadow">
                        <div class="flex items-center gap-2 text-[11px] text-gray-500">
                            <img src="{{ asset('icon-192.png') }}" class="h-4 w-4 rounded" alt=""> Jésus Sauve · maintenant
                        </div>
                        <p class="mt-1.5 text-sm font-semibold text-gray-900" x-text="title || 'Titre du message'"></p>
                        <p class="mt-0.5 line-clamp-4 whitespace-pre-line text-sm text-gray-700" x-text="body || 'Votre message apparaîtra ici.'"></p>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn-primary w-full" :disabled="!counts.total">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/></svg>
                <span x-text="'Envoyer à ' + (counts.total ?? '…') + ' personne' + (counts.total > 1 ? 's' : '')"></span>
            </button>
        </aside>
    </form>

    <script>
        function composer(lists, urls) {
            // Caractères de l'alphabet SMS standard (GSM 03.38) : au-delà, un SMS ne contient que 70 caractères.
            const gsm = /^[@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !"#¤%&'()*+,\-./0-9:;<=>?¡A-ZÄÖÑÜ§¿a-zäöñüà^{}\\\[~\]|€]*$/;
            return {
                lists, type: 'all', filter: '', selected: { sites: [], departments: [], roles: [] },
                q: '', results: [], people: [], title: '', body: '', channels: [], counts: {},
                init() { this.refreshCounts(); },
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
