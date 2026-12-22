{{-- Carte opérationnelle de Dakar : les 53 communes de la région, celles où l'église est présente et celles à atteindre. --}}
@php
    $dakarSites = $sites->filter->isLocated()->map(fn ($s) => [
        'id' => $s->id,
        'name' => $s->name,
        'lat' => $s->latitude,
        'lng' => $s->longitude,
        'hq' => $s->is_headquarters,
        'members' => $s->users_count ?? 0,
        'url' => route('sites.show', $s),
    ])->values();
    $senegalId = $countries->firstWhere('code', 'SN')?->id;
@endphp
<div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_340px]"
     x-data="dakarMap(@js($dakarSites), @js($senegalId), @js($canCreate))" x-init="watchVisible()">

    {{-- Carte --}}
    <div class="relative overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-black/5">
        <div x-ref="map" class="dakar-map isolate h-[calc(100vh-18.5rem)] min-h-[480px]" :class="streets ? 'site-map' : 'is-flat'"></div>

        {{-- Plan des rues à la demande --}}
        <button x-show="loaded" x-cloak type="button" @click="toggleStreets()"
                :class="streets ? 'bg-[#0f2d52] text-white' : 'bg-white/95 text-gray-700 hover:text-gray-900'"
                class="absolute right-4 top-[5.5rem] z-[500] flex items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-medium shadow-md ring-1 ring-black/5 transition">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 00-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z"/></svg>
            Plan des rues
        </button>

        {{-- Filtre d'affichage --}}
        <div x-show="loaded" x-cloak class="absolute left-4 top-4 z-[500] inline-flex rounded-xl bg-white/95 p-1 text-xs font-medium shadow-md ring-1 ring-black/5 backdrop-blur">
            <template x-for="f in [['all', 'Toutes'], ['covered', 'Où nous sommes'], ['todo', 'À atteindre']]" :key="f[0]">
                <button type="button" @click="setFilter(f[0])" x-text="f[1]"
                        :class="filter === f[0] ? 'bg-[#1d5fa8] text-white' : 'text-gray-600 hover:text-gray-900'"
                        class="rounded-lg px-3 py-1.5 transition"></button>
            </template>
        </div>

        {{-- Légende --}}
        <div x-show="loaded" x-cloak class="absolute bottom-6 left-4 z-[500] space-y-1.5 rounded-xl bg-white/95 px-3 py-2.5 text-[11px] text-gray-600 shadow-md ring-1 ring-black/5">
            <p class="flex items-center gap-2"><span class="h-3 w-4 rounded-sm bg-[#6f9fd4]"></span> Commune où l'église est présente</p>
            <p class="flex items-center gap-2"><span class="h-3 w-4 rounded-sm bg-[#f3efe6] ring-1 ring-black/10"></span> Commune à atteindre</p>
            <p class="flex items-center gap-2"><span class="h-3 w-3 rounded-full bg-[#0f2d52] ring-2 ring-white"></span> Site de l'église</p>
        </div>

        <p x-show="!loaded && !failed" class="absolute inset-0 z-[400] flex items-center justify-center text-xs text-gray-400">Chargement de la carte de Dakar…</p>
        <p x-show="failed" x-cloak class="absolute inset-0 z-[400] flex items-center justify-center px-8 text-center text-xs text-gray-500">La carte de Dakar n'a pas pu se charger. Vérifiez la connexion internet.</p>
    </div>

    {{-- Panneau de pilotage --}}
    <aside class="space-y-4">
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-black/5">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#1d5fa8]">Région de Dakar</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight text-gray-900">
                <span x-text="coveredCount"></span> <span class="text-base font-medium text-gray-400">/ <span x-text="communes.length || 53"></span> communes</span>
            </p>
            <p class="text-sm text-gray-500">où l'église est présente</p>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-gray-100">
                <div class="h-full rounded-full bg-[#1d5fa8] transition-all duration-700" :style="`width: ${communes.length ? coveredCount / communes.length * 100 : 0}%`"></div>
            </div>

            <div class="mt-5 space-y-1">
                <template x-for="d in departements" :key="d.name">
                    <button type="button" @click="zoomDepartement(d)"
                            :class="activeDep === d.name ? 'bg-[#1d5fa8]/[0.07]' : 'hover:bg-gray-50'"
                            class="w-full rounded-lg px-2 py-2 text-left transition">
                        <span class="flex items-center justify-between text-sm">
                            <span class="font-medium text-gray-800" x-text="d.name"></span>
                            <span class="text-xs text-gray-500"><span x-text="d.covered"></span> / <span x-text="d.total"></span></span>
                        </span>
                        <span class="mt-1.5 block h-1 overflow-hidden rounded-full bg-gray-100">
                            <span class="block h-full rounded-full bg-[#1d5fa8]/70" :style="`width: ${d.covered / d.total * 100}%`"></span>
                        </span>
                    </button>
                </template>
            </div>
        </div>

        {{-- Recherche d'une commune --}}
        <div class="relative">
            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
            <input type="search" x-model="search" placeholder="Chercher une commune…" class="input pl-9">
            <div x-show="search.length > 1" x-cloak @click.outside="search = ''"
                 class="absolute z-[600] mt-1 max-h-64 w-full overflow-y-auto rounded-xl bg-white py-1 shadow-lg ring-1 ring-black/5">
                <template x-for="c in searchResults" :key="c.name">
                    <button type="button" @click="select(c); search = ''" class="flex w-full items-center justify-between px-3 py-2 text-left text-sm hover:bg-gray-50">
                        <span x-text="c.name"></span>
                        <span class="text-xs text-gray-400" x-text="c.departement"></span>
                    </button>
                </template>
                <p x-show="!searchResults.length" class="px-3 py-2 text-sm text-gray-500">Aucune commune trouvée.</p>
            </div>
        </div>

        {{-- Commune choisie --}}
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-black/5">
            <template x-if="!selected">
                <p class="text-sm text-gray-500">Cliquez sur une commune pour voir nos sites, ou en ajouter un.</p>
            </template>
            <template x-if="selected">
                <div>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-lg font-semibold text-gray-900" x-text="selected.name"></p>
                            <p class="text-xs text-gray-500">Département de <span x-text="selected.departement"></span></p>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium"
                              :class="selected.sites.length ? 'bg-[#1d5fa8]/10 text-[#1d5fa8]' : 'bg-amber-50 text-amber-700'"
                              x-text="selected.sites.length ? 'Présents' : 'À atteindre'"></span>
                    </div>

                    <div x-show="selected.sites.length" class="mt-4 space-y-2">
                        <template x-for="s in selected.sites" :key="s.id">
                            <a :href="s.url" class="flex items-center justify-between rounded-xl border border-gray-100 px-3 py-2.5 transition hover:border-[#1d5fa8]/30 hover:bg-[#1d5fa8]/[0.03]">
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-medium text-gray-800" x-text="s.name"></span>
                                    <span class="text-xs text-gray-500"><span x-text="s.members"></span> <span x-text="s.members > 1 ? 'membres' : 'membre'"></span><span x-show="s.hq"> · Siège</span></span>
                                </span>
                                <svg class="h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                            </a>
                        </template>
                    </div>
                    <p x-show="!selected.sites.length" class="mt-3 text-sm text-gray-500">L'église n'a pas encore de site dans cette commune.</p>

                    <button x-show="canCreate" type="button" @click="addHere()" class="btn-primary mt-4 w-full justify-center">
                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        Ajouter un site ici
                    </button>
                    <p x-show="canCreate" class="mt-2 text-center text-[11px] text-gray-400">Le site sera placé à l'endroit cliqué, modifiable ensuite.</p>
                </div>
            </template>
        </div>
    </aside>
</div>

@once
    <script>
        function dakarMap(sites, countryId, canCreate) {
            // Objets Leaflet gardés hors de l'état réactif d'Alpine.
            let map = null, regionBounds = null, tiles = null, hovered = null;
            const layers = new Map(), labels = new Map(), depLayers = {};
            return {
                sites, countryId, canCreate,
                started: false, loaded: false, failed: false,
                communes: [], departements: [], filter: 'all', activeDep: null, streets: false,
                selected: null, clickPoint: null, search: '',
                get coveredCount() { return this.communes.filter((c) => c.sites.length).length; },
                get searchResults() {
                    const q = this.normalize(this.search);
                    return this.communes.filter((c) => this.normalize(c.name).includes(q)).slice(0, 8);
                },
                normalize(t) { return (t || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(); },

                // La carte ne se construit qu'une fois l'onglet ouvert (Leaflet a besoin de connaître sa taille).
                watchVisible() {
                    const io = new IntersectionObserver((entries) => {
                        if (entries[0].isIntersecting && !this.started) { this.started = true; io.disconnect(); this.start(); }
                    });
                    io.observe(this.$refs.map);
                },
                async start() {
                    let communes, deps;
                    try {
                        [communes, deps] = await Promise.all([
                            fetch(@js(asset('geo/dakar-communes.geojson'))).then((r) => r.json()),
                            fetch(@js(asset('geo/dakar-departements.geojson'))).then((r) => r.json()),
                        ]);
                    } catch (e) { this.failed = true; return; }
                    if (typeof L === 'undefined') { this.failed = true; return; }

                    map = L.map(this.$refs.map, { zoomControl: false, minZoom: 10, zoomSnap: 0.25 }).setView([14.75, -17.35], 11);
                    L.control.zoom({ position: 'topright' }).addTo(map);
                    // Fond : la mer en bleu pâle ; le plan des rues OpenStreetMap s'affiche à la demande.
                    tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 });
                    map.attributionControl.setPrefix(false);
                    map.attributionControl.addAttribution('Limites &copy; contributeurs <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>');

                    // Communes : on rattache chaque site à la commune qui le contient.
                    const list = [];
                    for (const f of communes.features) {
                        const c = { name: f.properties.name, departement: f.properties.departement,
                            sites: this.sites.filter((s) => this.contains(f.geometry, s.lng, s.lat)) };
                        const layer = L.geoJSON(f, { style: () => this.style(c) }).addTo(map);
                        layer.bindTooltip(() => `<strong>${this.escape(c.name)}</strong><br>${c.sites.length ? c.sites.length + (c.sites.length > 1 ? ' sites' : ' site') : 'À atteindre'}`, { sticky: true, className: 'dakar-tip' });
                        layer.on('mouseover', () => { hovered = c.name; layer.setStyle(this.style(c)); });
                        layer.on('mouseout', () => { hovered = null; layer.setStyle(this.style(c)); });
                        layer.on('click', (e) => this.select(c, e.latlng));
                        layers.set(c.name, layer);
                        labels.set(c.name, L.tooltip({ permanent: true, direction: 'center', className: 'commune-label', interactive: false })
                            .setContent(this.escape(c.name)).setLatLng(layer.getBounds().getCenter()));
                        list.push(c);
                    }
                    this.communes = list;

                    // Départements : traits plus épais, au-dessus des communes.
                    for (const f of deps.features) {
                        const layer = L.geoJSON(f, { interactive: false, style: { color: '#8c8473', weight: 1.4, fill: false, opacity: 0.55 } }).addTo(map);
                        depLayers[f.properties.name] = layer;
                    }
                    this.departements = deps.features.map((f) => {
                        const list = this.communes.filter((c) => c.departement === f.properties.name);
                        return { name: f.properties.name, total: list.length, covered: list.filter((c) => c.sites.length).length };
                    }).sort((a, b) => b.covered - a.covered || a.name.localeCompare(b.name));

                    // Nos sites.
                    for (const s of this.sites) {
                        L.circleMarker([s.lat, s.lng], { radius: s.hq ? 7 : 6, color: '#ffffff', weight: 2.5, fillColor: s.hq ? '#f0b429' : '#0f2d52', fillOpacity: 1 }).addTo(map)
                            .bindPopup(`<strong>${this.escape(s.name)}</strong><br>${s.members} ${s.members > 1 ? 'membres' : 'membre'}<br><a href="${s.url}">Ouvrir le site →</a>`);
                    }

                    regionBounds = L.featureGroup(Object.values(depLayers)).getBounds();
                    map.fitBounds(regionBounds, { padding: [20, 20] });
                    map.on('zoomend', () => this.toggleLabels());
                    this.toggleLabels();
                    new ResizeObserver(() => map.invalidateSize()).observe(this.$refs.map);
                    this.loaded = true;
                },
                // Aplats doux séparés par de fins traits blancs ; la commune choisie passe en doré.
                style(c) {
                    const covered = c.sites.length > 0;
                    const isSel = this.selected?.name === c.name, isHover = hovered === c.name;
                    let fill;
                    if (isSel) fill = '#f0c869';
                    else if (covered) fill = this.filter === 'todo' ? '#e6ebf1' : (isHover ? '#5b8fca' : '#6f9fd4');
                    else if (this.filter === 'todo') fill = isHover ? '#f3cf96' : '#f7ddb0';
                    else fill = this.filter === 'covered' ? '#efece6' : (isHover ? '#e8e1d2' : '#f3efe6');
                    return { color: '#ffffff', weight: isSel ? 2.5 : 1.2, opacity: 1, fillColor: fill, fillOpacity: this.streets ? 0.5 : 1 };
                },
                toggleStreets() {
                    this.streets = !this.streets;
                    this.streets ? tiles.addTo(map).bringToBack() : tiles.remove();
                    this.restyle();
                },
                restyle() { this.communes.forEach((c) => layers.get(c.name).setStyle(this.style(c))); },
                setFilter(f) { this.filter = f; this.restyle(); },
                toggleLabels() {
                    const show = map.getZoom() >= 11.5;
                    labels.forEach((label) => (show ? label.addTo(map) : label.remove()));
                },
                select(c, latlng) {
                    const layer = layers.get(c.name);
                    this.selected = c;
                    const p = latlng || layer.getBounds().getCenter();
                    this.clickPoint = { lat: p.lat, lng: p.lng };
                    this.restyle();
                    layer.bringToFront();
                    Object.values(depLayers).forEach((l) => l.bringToFront());
                    if (!latlng) map.fitBounds(layer.getBounds(), { padding: [60, 60], maxZoom: 15 });
                },
                zoomDepartement(d) {
                    if (this.activeDep === d.name) {
                        this.activeDep = null;
                        map.fitBounds(regionBounds, { padding: [20, 20] });
                        return;
                    }
                    this.activeDep = d.name;
                    map.fitBounds(depLayers[d.name].getBounds(), { padding: [30, 30] });
                },
                addHere() {
                    if (!this.selected) return;
                    const p = this.clickPoint;
                    this.openCreateAt(p.lat, p.lng, `${this.selected.name}, Dakar`, this.countryId ? String(this.countryId) : '');
                },
                contains(g, x, y) {
                    const inRing = (r) => {
                        let c = false;
                        for (let i = 0, j = r.length - 1; i < r.length; j = i++) {
                            if ((r[i][1] > y) !== (r[j][1] > y) && x < (r[j][0] - r[i][0]) * (y - r[i][1]) / (r[j][1] - r[i][1]) + r[i][0]) c = !c;
                        }
                        return c;
                    };
                    const polys = g.type === 'Polygon' ? [g.coordinates] : g.coordinates;
                    return polys.some((p) => inRing(p[0]) && !p.slice(1).some(inRing));
                },
                escape(t) { const d = document.createElement('div'); d.textContent = t ?? ''; return d.innerHTML; },
            };
        }
    </script>
    <style>
        .dakar-map { background: #dbe8f3; }
        .dakar-map .leaflet-tile-pane { filter: saturate(.35) brightness(1.05); }
        .dakar-tip { font-size: 12px; border-radius: 8px; border: 0; box-shadow: 0 4px 14px rgba(15, 45, 82, .18); }
        .commune-label { background: transparent; border: 0; box-shadow: none; padding: 0; font-size: 10.5px; font-weight: 600; color: #3d3a33; letter-spacing: .01em; text-shadow: 0 0 3px #fff, 0 0 3px #fff, 0 0 3px #fff; white-space: nowrap; }
        .commune-label::before { display: none; }
    </style>
@endonce
