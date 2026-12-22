{{-- Globe 3D : où l'église est implantée. Les continents apparaissent en pointillés, puis le globe se remplit. --}}
@php
    $globeSites = $sites->filter->isLocated()->map(fn ($s) => [
        'name' => $s->name,
        'lat' => $s->latitude,
        'lng' => $s->longitude,
        'country' => $s->country->name ?? null,
        'hq' => $s->is_headquarters,
        'url' => route('sites.show', $s),
    ])->values();
    $unplaced = $sites->count() - $globeSites->count();
@endphp
<section class="relative overflow-hidden rounded-3xl bg-[#0b1c15] text-white"
         x-data="sitesGlobe(@js($globeSites))" x-init="watchVisible()">
    <div class="pointer-events-none absolute inset-0 opacity-[0.06]" style="background-image: radial-gradient(#fff 1px, transparent 1px); background-size: 18px 18px;"></div>

    <div class="relative h-[calc(100vh-18.5rem)] min-h-[480px]">
        <div x-ref="globe" class="absolute inset-0 cursor-grab active:cursor-grabbing"></div>

        {{-- Titre --}}
        <div class="pointer-events-none absolute left-6 top-6 sm:left-8 sm:top-8">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-300/80">Nos implantations</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">
                {{ $stats['countries'] }} pays · {{ $stats['sites'] }} {{ $stats['sites'] > 1 ? 'sites' : 'site' }}
            </p>
            @if($unplaced > 0)
                <p class="mt-1 text-xs text-white/45">{{ $unplaced }} {{ $unplaced > 1 ? 'sites ne sont' : 'site n\'est' }} pas encore {{ $unplaced > 1 ? 'placés' : 'placé' }} sur la carte.</p>
            @endif
        </div>

        {{-- Liste des sites : un clic fait tourner le globe jusqu'au site --}}
        @if($globeSites->isNotEmpty())
            <div x-show="ready" x-cloak x-transition.opacity.duration.700ms
                 class="no-scrollbar absolute bottom-6 left-6 right-6 flex gap-2 overflow-x-auto pb-1 sm:left-8 lg:bottom-auto lg:left-auto lg:right-8 lg:top-8 lg:w-64 lg:flex-col lg:overflow-visible">
                @foreach($globeSites as $i => $gs)
                    <button type="button" @click="focusSite({{ $i }})"
                            :class="active === {{ $i }} ? 'bg-white/15 ring-emerald-300/50' : 'bg-white/[0.06] ring-white/10 hover:bg-white/10'"
                            class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-left ring-1 backdrop-blur transition">
                        <span class="h-2 w-2 shrink-0 rounded-full {{ $gs['hq'] ? 'bg-amber-200 shadow-[0_0_10px_rgba(253,230,138,.9)]' : 'bg-emerald-200 shadow-[0_0_10px_rgba(110,231,183,.9)]' }}"></span>
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-medium">{{ $gs['name'] }}</span>
                            <span class="block truncate text-[11px] text-white/50">{{ $gs['country'] ?? '' }}{{ $gs['hq'] ? ' · Siège' : '' }}</span>
                        </span>
                    </button>
                @endforeach
            </div>
        @endif

        <p x-show="!ready && !failed && started" class="absolute inset-0 flex items-center justify-center text-xs text-white/40">Chargement de la carte…</p>
        <p x-show="failed" x-cloak class="absolute inset-0 flex items-center justify-center px-8 text-center text-xs text-white/50">La carte n'a pas pu s'afficher sur cet appareil.</p>
        <p x-show="ready" x-cloak class="pointer-events-none absolute bottom-3 left-1/2 hidden -translate-x-1/2 text-[11px] text-white/35 lg:block">Faites glisser pour tourner · molette pour zoomer</p>
    </div>
</section>

@once
    <script src="https://unpkg.com/globe.gl@2.46.2/dist/globe.gl.min.js"></script>
    <script src="https://unpkg.com/topojson-client@3.1.0/dist/topojson-client.min.js"></script>
    <script>
        function sitesGlobe(sites) {
            return {
                sites, ready: false, failed: false, started: false, globe: null, labels: [], active: null,
                // Le globe ne se dessine qu'une fois visible (ouverture de l'onglet « La carte »).
                watchVisible() {
                    const io = new IntersectionObserver((entries) => {
                        if (entries[0].isIntersecting && !this.started) { this.started = true; io.disconnect(); this.start(); }
                    });
                    io.observe(this.$refs.globe);
                },
                focusSite(i) {
                    const s = this.sites[i];
                    if (!this.globe || !s) return;
                    this.active = i;
                    this.globe.controls().autoRotate = false;
                    clearTimeout(this._resume);
                    this.globe.pointOfView({ lat: s.lat, lng: s.lng, altitude: 0.9 }, 1800);
                    this._resume = setTimeout(() => { this.globe.controls().autoRotate = true; this.active = null; }, 9000);
                },
                async start() {
                    if (typeof Globe === 'undefined') { this.failed = true; return; }
                    const el = this.$refs.globe;
                    let world;
                    try {
                        world = await (await fetch('https://cdn.jsdelivr.net/npm/world-atlas@2/countries-110m.json')).json();
                    } catch (e) { this.failed = true; return; }
                    const countries = topojson.feature(world, world.objects.countries).features
                        .filter((f) => f.properties.name !== 'Antarctica')
                        .map((f) => this.cleanGeometry(f));

                    // Point de départ de la caméra : le siège, sinon le premier site, sinon l'Afrique de l'Ouest.
                    const focus = this.sites.find((s) => s.hq) || this.sites[0] || { lat: 14.7, lng: -17.4 };

                    let globe;
                    try {
                        globe = Globe({ animateIn: true })(el);
                    } catch (e) { this.failed = true; return; }
                    this.globe = globe;

                    globe.width(el.clientWidth).height(el.clientHeight)
                        .backgroundColor('rgba(0,0,0,0)')
                        .showAtmosphere(true).atmosphereColor('#6ee7b7').atmosphereAltitude(0.16)
                        .pointOfView({ lat: focus.lat - 10, lng: focus.lng + 40, altitude: 2.6 });

                    // 1. Le globe est d'abord invisible : seuls les pointillés des continents apparaissent.
                    const material = globe.globeMaterial();
                    material.color.set('#0f2e22');
                    material.emissive?.set('#06140e');
                    material.shininess = 6;
                    material.transparent = true;
                    material.opacity = 0;
                    material.depthWrite = false; // les pointillés de l'autre face restent visibles : effet de sphère en pointillés

                    globe.hexPolygonsData(countries)
                        .hexPolygonResolution(3)
                        .hexPolygonMargin(0.55)
                        .hexPolygonUseDots(true)
                        .hexPolygonColor(() => 'rgba(167, 243, 208, 0.75)')
                        .hexPolygonsTransitionDuration(1800)
                        .hexPolygonLabel(() => '');

                    // Rotation automatique douce, qui s'arrête dès qu'on manipule le globe.
                    const controls = globe.controls();
                    controls.autoRotate = true;
                    controls.autoRotateSpeed = 0.45;
                    controls.enableZoom = true;
                    controls.minDistance = 160;
                    controls.maxDistance = 420;
                    controls.addEventListener('start', () => { controls.autoRotate = false; clearTimeout(this._resume); });
                    controls.addEventListener('end', () => { this._resume = setTimeout(() => controls.autoRotate = true, 6000); });
                    controls.addEventListener('change', () => this.updateLabels());

                    this.ready = true;

                    // 2. Le globe se remplit sous les pointillés.
                    setTimeout(() => this.fadeIn(material), 2600);

                    // 3. Les sites apparaissent, avec des ondes qui pulsent, et la caméra se place.
                    setTimeout(() => {
                        globe.ringsData(this.sites)
                            .ringLat('lat').ringLng('lng')
                            .ringColor(() => (t) => `rgba(110, 231, 183, ${1 - t})`)
                            .ringMaxRadius(4).ringPropagationSpeed(2.2).ringRepeatPeriod(1100)
                            .ringAltitude(0.004);
                        this.markClusters();
                        globe.htmlElementsData(this.sites)
                            .htmlLat('lat').htmlLng('lng').htmlAltitude(0.012)
                            .htmlElement((s) => this.label(s));
                        globe.pointOfView({ lat: focus.lat, lng: focus.lng, altitude: el.clientWidth < 640 ? 3 : 2.05 }, 2200);
                        setTimeout(() => this.updateLabels(), 50);
                    }, 3900);

                    new ResizeObserver(() => globe.width(el.clientWidth).height(el.clientHeight)).observe(el);
                },
                fadeIn(material) {
                    const start = performance.now();
                    const step = (now) => {
                        const t = Math.min(1, (now - start) / 1600);
                        material.opacity = t * t * (3 - 2 * t);
                        if (t > 0.5) material.depthWrite = true;
                        if (t < 1) requestAnimationFrame(step);
                        else material.transparent = false;
                    };
                    requestAnimationFrame(step);
                },
                // Étiquette d'un site sur le globe : un point lumineux et son nom ; un clic rapproche la caméra.
                label(s) {
                    const el = document.createElement('button');
                    el.type = 'button';
                    el.className = 'globe-label';
                    el.innerHTML = `<span class="globe-dot${s.hq ? ' is-hq' : ''}"></span><span class="globe-name${s.grouped ? ' is-grouped' : ''}"></span>`;
                    el.title = s.name;
                    el.querySelector('.globe-name').textContent = s.name;
                    el.style.pointerEvents = 'auto';
                    el.addEventListener('click', () => {
                        const current = this.globe.pointOfView();
                        if (Math.abs(current.lat - s.lat) < 1 && Math.abs(current.lng - s.lng) < 1 && current.altitude < 0.8) {
                            window.location = s.url;
                            return;
                        }
                        this.globe.controls().autoRotate = false;
                        this.globe.pointOfView({ lat: s.lat, lng: s.lng, altitude: 0.6 }, 1600);
                    });
                    el._site = s;
                    this.labels.push(el);
                    return el;
                },
                // Sites très proches (ex. Dakar et Thiès) : un seul nom affiché, les autres au survol.
                markClusters() {
                    const ordered = [...this.sites].sort((a, b) => (b.hq ? 1 : 0) - (a.hq ? 1 : 0));
                    const shown = [];
                    for (const s of ordered) {
                        s.grouped = shown.some((o) => Math.abs(o.lat - s.lat) < 3 && Math.abs(o.lng - s.lng) < 3);
                        if (!s.grouped) shown.push(s);
                    }
                },
                // Nettoie les contours des pays : retire les points en double et les formes trop petites,
                // que le découpage en pointillés ne sait pas traiter (ex. Corée du Nord).
                cleanGeometry(f) {
                    const g = f.geometry;
                    if (!g) return f;
                    const ring = (r) => {
                        const out = [];
                        for (const [x, y] of r) {
                            const p = [Math.round(x * 100) / 100, Math.round(y * 100) / 100];
                            const last = out[out.length - 1];
                            if (!last || last[0] !== p[0] || last[1] !== p[1]) out.push(p);
                        }
                        const first = out[0], last = out[out.length - 1];
                        if (first && (first[0] !== last[0] || first[1] !== last[1])) out.push(first);
                        return out;
                    };
                    const polys = (g.type === 'Polygon' ? [g.coordinates] : g.coordinates)
                        .map((poly) => poly.map(ring).filter((r) => r.length >= 4))
                        .filter((poly) => poly.length);
                    return { ...f, geometry: { type: 'MultiPolygon', coordinates: polys } };
                },
                // Masque les étiquettes des sites situés de l'autre côté du globe.
                updateLabels() {
                    if (!this.labels.length) return;
                    const pov = this.globe.pointOfView();
                    const rad = Math.PI / 180;
                    for (const el of this.labels) {
                        const s = el._site;
                        const cos = Math.sin(pov.lat * rad) * Math.sin(s.lat * rad)
                            + Math.cos(pov.lat * rad) * Math.cos(s.lat * rad) * Math.cos((pov.lng - s.lng) * rad);
                        el.style.opacity = cos > 0.15 ? '1' : '0';
                        el.style.pointerEvents = cos > 0.15 ? 'auto' : 'none';
                    }
                },
            };
        }
    </script>
    <style>
        .globe-label { display: flex; align-items: center; gap: 6px; transform: translate(-7px, -50%); transition: opacity .3s; cursor: pointer; background: none; border: 0; padding: 0; }
        .globe-dot { width: 10px; height: 10px; border-radius: 9999px; background: #a7f3d0; box-shadow: 0 0 0 3px rgba(167, 243, 208, .25), 0 0 12px rgba(110, 231, 183, .9); flex-shrink: 0; }
        .globe-dot.is-hq { background: #fde68a; box-shadow: 0 0 0 3px rgba(253, 230, 138, .25), 0 0 14px rgba(253, 230, 138, .9); }
        .globe-name { font: 600 11px/1.2 Inter, ui-sans-serif, system-ui, sans-serif; color: #fff; white-space: nowrap; padding: 3px 8px; border-radius: 9999px; background: rgba(11, 28, 21, .75); border: 1px solid rgba(255, 255, 255, .15); backdrop-filter: blur(4px); }
        .globe-label:hover .globe-name { background: rgba(26, 61, 46, .95); }
        .globe-name.is-grouped { display: none; }
        .globe-label:hover .globe-name.is-grouped { display: inline; }
    </style>
@endonce
