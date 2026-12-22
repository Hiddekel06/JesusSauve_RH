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
    $countryNames = $sites->pluck('country.name')->filter()->unique()->sort()->values();
    $unplaced = $sites->count() - $globeSites->count();
@endphp
<section class="relative mb-8 overflow-hidden rounded-3xl bg-[#0b1c15] text-white"
         x-data="sitesGlobe(@js($globeSites))" x-init="init()">
    <div class="pointer-events-none absolute inset-0 opacity-[0.06]" style="background-image: radial-gradient(#fff 1px, transparent 1px); background-size: 18px 18px;"></div>

    <div class="relative grid grid-cols-1 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)]">
        {{-- Texte et chiffres --}}
        <div class="flex flex-col justify-center px-6 pb-2 pt-8 sm:px-10 lg:py-12">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-300/80">Notre présence</p>
            <h2 class="mt-3 text-3xl font-semibold leading-tight tracking-tight sm:text-4xl">
                Implantés dans {{ $stats['countries'] }} pays,<br class="hidden sm:block">
                <span class="text-emerald-200/90">{{ $stats['sites'] }} {{ $stats['sites'] > 1 ? 'sites' : 'site' }}</span> au service de l'Évangile.
            </h2>
            @if($countryNames->isNotEmpty())
                <div class="mt-5 flex flex-wrap gap-2">
                    @foreach($countryNames as $name)
                        <span class="rounded-full bg-white/[0.08] px-3 py-1 text-xs font-medium text-white/85 ring-1 ring-white/10">{{ $name }}</span>
                    @endforeach
                </div>
            @endif

            <dl class="mt-8 grid grid-cols-3 gap-4 border-t border-white/10 pt-6">
                @foreach([['Sites', $stats['sites']], ['Membres', $stats['members']], ['Départements', $stats['departments']]] as [$label, $value])
                    <div>
                        <dd class="text-2xl font-semibold tracking-tight">{{ number_format($value, 0, ',', ' ') }}</dd>
                        <dt class="mt-0.5 text-[11px] font-medium uppercase tracking-wider text-white/50">{{ $label }}</dt>
                    </div>
                @endforeach
            </dl>

            @if($unplaced > 0)
                <p class="mt-6 text-xs text-white/50">
                    {{ $unplaced }} {{ $unplaced > 1 ? 'sites ne sont' : 'site n\'est' }} pas encore {{ $unplaced > 1 ? 'placés' : 'placé' }} sur la carte.
                </p>
            @endif
        </div>

        {{-- Globe --}}
        <div class="relative h-[340px] sm:h-[420px] lg:h-[460px]">
            <div x-ref="globe" class="absolute inset-0 cursor-grab active:cursor-grabbing"></div>
            <p x-show="!ready && !failed" class="absolute inset-0 flex items-center justify-center text-xs text-white/40">Chargement du globe…</p>
            <p x-show="failed" x-cloak class="absolute inset-0 flex items-center justify-center px-8 text-center text-xs text-white/50">Le globe n'a pas pu s'afficher sur cet appareil.</p>
            <p x-show="ready" x-cloak class="pointer-events-none absolute bottom-4 right-5 text-[11px] text-white/35">Faites glisser pour tourner le globe</p>
        </div>
    </div>
</section>

@once
    <script src="https://unpkg.com/globe.gl@2.46.2/dist/globe.gl.min.js"></script>
    <script src="https://unpkg.com/topojson-client@3.1.0/dist/topojson-client.min.js"></script>
    <script>
        function sitesGlobe(sites) {
            return {
                sites, ready: false, failed: false, globe: null, labels: [],
                async init() {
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
                        globe.pointOfView({ lat: focus.lat, lng: focus.lng, altitude: 2.25 }, 2200);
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
