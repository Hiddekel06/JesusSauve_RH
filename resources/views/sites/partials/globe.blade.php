{{-- Globe 3D : où l'église est implantée. Au chargement, des particules venues des bords forment la Terre, puis le globe bleu apparaît. --}}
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
<section class="relative overflow-hidden rounded-3xl text-[#2a2d36] ring-1 ring-black/5"
         style="background: linear-gradient(180deg, #f7faff 0%, #e6eef9 100%);"
         x-data="sitesGlobe(@js($globeSites))" x-init="watchVisible()">
    <div class="relative h-[calc(100vh-18.5rem)] min-h-[480px]">
        {{-- Halo doré derrière le globe --}}
        <div class="globe-halo" :class="formed && 'is-on'"></div>
        <div class="globe-wave" :class="formed && 'is-on'"></div>

        <div x-ref="globe" class="absolute inset-0 cursor-grab opacity-0 transition-opacity duration-1000 active:cursor-grabbing" :class="formed && 'opacity-100'"></div>
        {{-- Particules qui forment les continents au chargement --}}
        <canvas x-ref="particles" class="pointer-events-none absolute inset-0 h-full w-full"></canvas>

        {{-- Titre --}}
        <div class="pointer-events-none absolute left-6 top-6 sm:left-8 sm:top-8">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[#1d5fa8]">Nos implantations</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">
                {{ $stats['countries'] }} pays · {{ $stats['sites'] }} {{ $stats['sites'] > 1 ? 'sites' : 'site' }}
            </p>
            @if($unplaced > 0)
                <p class="mt-1 text-xs text-[#2a2d36]/50">{{ $unplaced }} {{ $unplaced > 1 ? 'sites ne sont' : 'site n\'est' }} pas encore {{ $unplaced > 1 ? 'placés' : 'placé' }} sur la carte.</p>
            @endif
        </div>

        {{-- Liste des sites : un clic fait tourner le globe jusqu'au site --}}
        @if($globeSites->isNotEmpty())
            <div x-show="ready" x-cloak x-transition.opacity.duration.700ms
                 class="no-scrollbar absolute bottom-6 left-6 right-6 flex gap-2 overflow-x-auto pb-1 sm:left-8 lg:bottom-8 lg:left-auto lg:right-8 lg:top-8 lg:w-64 lg:flex-col lg:overflow-y-auto lg:overflow-x-visible lg:pb-0 lg:pr-1">
                @foreach($globeSites as $i => $gs)
                    <button type="button" @click="focusSite({{ $i }})"
                            :class="active === {{ $i }} ? 'bg-white ring-[#1d5fa8]/50 shadow-md' : 'bg-white/70 ring-black/5 hover:bg-white'"
                            class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-left shadow-sm ring-1 backdrop-blur transition">
                        <span class="h-2 w-2 shrink-0 rounded-full {{ $gs['hq'] ? 'bg-[#f0b429] shadow-[0_0_10px_rgba(240,180,41,.8)]' : 'bg-[#1d5fa8]' }}"></span>
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-medium">{{ $gs['name'] }}</span>
                            <span class="block truncate text-[11px] text-[#2a2d36]/50">{{ $gs['country'] ?? '' }}{{ $gs['hq'] ? ' · Siège' : '' }}</span>
                        </span>
                    </button>
                @endforeach
            </div>
        @endif

        <p x-show="!ready && !failed && started && !forming" class="absolute inset-0 flex items-center justify-center text-xs text-[#2a2d36]/40">Chargement de la carte…</p>
        <p x-show="failed" x-cloak class="absolute inset-0 flex items-center justify-center px-8 text-center text-xs text-[#2a2d36]/50">La carte n'a pas pu s'afficher sur cet appareil.</p>
        <p x-show="ready" x-cloak class="pointer-events-none absolute bottom-3 left-1/2 hidden -translate-x-1/2 text-[11px] text-[#2a2d36]/40 lg:block">Faites glisser pour tourner · molette pour zoomer</p>
    </div>
</section>

@once
    <script src="https://unpkg.com/globe.gl@2.46.2/dist/globe.gl.min.js"></script>
    <script src="https://unpkg.com/topojson-client@3.1.0/dist/topojson-client.min.js"></script>
    <script>
        function sitesGlobe(sites) {
            return {
                sites, ready: false, failed: false, started: false, forming: false, formed: false, globe: null, labels: [], active: null,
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
                    // Couleurs naturelles de la Terre, adoucies : plaines, savanes, déserts.
                    const palette = ['#b9cc9b', '#cfd5a6', '#e2d6ae', '#c6c99a', '#aec493', '#d9cba0'];
                    const countries = topojson.feature(world, world.objects.countries).features
                        .filter((f) => f.properties.name !== 'Antarctica')
                        .map((f, i) => ({ ...this.cleanGeometry(f), color: palette[i % palette.length] }));

                    // Vue de départ : le siège, sinon le premier site, sinon l'Afrique de l'Ouest.
                    const focus = this.sites.find((s) => s.hq) || this.sites[0] || { lat: 14.7, lng: -17.4 };
                    const altitude = el.clientWidth < 640 ? 3 : 2.05;

                    let globe;
                    try {
                        globe = Globe({ animateIn: false })(el);
                    } catch (e) { this.failed = true; return; }
                    this.globe = globe;

                    globe.width(el.clientWidth).height(el.clientHeight)
                        .backgroundColor('rgba(0,0,0,0)')
                        .showAtmosphere(true).atmosphereColor('#7cc4ff').atmosphereAltitude(0.16)
                        .pointOfView({ lat: focus.lat, lng: focus.lng, altitude });

                    // Océans bleus, continents aux couleurs naturelles.
                    const material = globe.globeMaterial();
                    material.color.set('#3f86cc');
                    material.emissive?.set('#123d6b');
                    material.emissiveIntensity = 0.35;
                    material.shininess = 12;

                    globe.polygonsData(countries)
                        .polygonCapColor((f) => f.color)
                        .polygonSideColor(() => 'rgba(0,0,0,0)')
                        .polygonStrokeColor(() => 'rgba(255, 255, 255, 0.55)')
                        .polygonAltitude(0.006)
                        .polygonsTransitionDuration(0)
                        .polygonLabel(() => '');

                    const controls = globe.controls();
                    // Pas de manipulation pendant la formation (les contrôles restent actifs pour orienter la caméra).
                    controls.enableRotate = false;
                    controls.enableZoom = false;
                    controls.autoRotate = false;
                    controls.autoRotateSpeed = 0.45;
                    controls.minDistance = 160;
                    controls.maxDistance = 420;
                    controls.addEventListener('start', () => { controls.autoRotate = false; clearTimeout(this._resume); });
                    controls.addEventListener('end', () => { this._resume = setTimeout(() => controls.autoRotate = true, 6000); });
                    controls.addEventListener('change', () => this.updateLabels());
                    new ResizeObserver(() => globe.width(el.clientWidth).height(el.clientHeight)).observe(el);

                    // Attendre que la caméra soit en place pour calculer où chaque particule doit arriver.
                    for (let i = 0; i < 6; i++) await new Promise((r) => requestAnimationFrame(r));
                    controls.update();
                    globe.camera().updateMatrixWorld();
                    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
                    if (!reduce) {
                        this.forming = true;
                        await this.formParticles(countries, focus, el.clientWidth < 640);
                    }
                    this.reveal();
                },
                // Les particules partent des bords et convergent en courbes vers les continents (comme un logo qui se forme).
                formParticles(countries, focus, small) {
                    const canvas = this.$refs.particles, globe = this.globe;
                    const w = canvas.clientWidth, h = canvas.clientHeight, dpr = Math.min(window.devicePixelRatio || 1, 2);
                    canvas.width = w * dpr; canvas.height = h * dpr;
                    const ctx = canvas.getContext('2d');
                    ctx.scale(dpr, dpr);

                    const rad = Math.PI / 180;
                    const view = [Math.cos(focus.lat * rad) * Math.cos(focus.lng * rad), Math.cos(focus.lat * rad) * Math.sin(focus.lng * rad), Math.sin(focus.lat * rad)];
                    const polys = [];
                    for (const f of countries) for (const poly of f.geometry.coordinates) {
                        let x0 = 180, x1 = -180, y0 = 90, y1 = -90;
                        for (const [x, y] of poly[0]) { x0 = Math.min(x0, x); x1 = Math.max(x1, x); y0 = Math.min(y0, y); y1 = Math.max(y1, y); }
                        polys.push({ poly, color: f.color, x0, x1, y0, y1 });
                    }
                    const inRing = (r, x, y) => {
                        let c = false;
                        for (let i = 0, j = r.length - 1; i < r.length; j = i++) {
                            if ((r[i][1] > y) !== (r[j][1] > y) && x < (r[j][0] - r[i][0]) * (y - r[i][1]) / (r[j][1] - r[i][1]) + r[i][0]) c = !c;
                        }
                        return c;
                    };
                    const landColor = (lng, lat) => {
                        for (const p of polys) {
                            if (lng < p.x0 || lng > p.x1 || lat < p.y0 || lat > p.y1) continue;
                            if (inRing(p.poly[0], lng, lat) && !p.poly.slice(1).some((r) => inRing(r, lng, lat))) return p.color;
                        }
                        return null;
                    };

                    // Points d'arrivée : continents de la face visible, et quelques points d'océan pour dessiner la sphère.
                    const wantLand = small ? 1500 : 2800, wantSea = small ? 700 : 1300;
                    const pts = [];
                    let land = 0, sea = 0;
                    for (let k = 0; k < 120000 && (land < wantLand || sea < wantSea); k++) {
                        const lat = Math.asin(2 * Math.random() - 1) / rad, lng = Math.random() * 360 - 180;
                        const v = [Math.cos(lat * rad) * Math.cos(lng * rad), Math.cos(lat * rad) * Math.sin(lng * rad), Math.sin(lat * rad)];
                        // Tirage proportionnel à l'inclinaison : répartition régulière à l'écran, sans amas sur le bord.
                        const facing = v[0] * view[0] + v[1] * view[1] + v[2] * view[2];
                        if (facing < 0.08 || Math.random() > facing) continue;
                        const color = landColor(lng, lat);
                        if (color ? land >= wantLand : sea >= wantSea) continue;
                        const sc = globe.getScreenCoords(lat, lng, 0.006);
                        if (!sc || !isFinite(sc.x)) continue;
                        color ? land++ : sea++;
                        pts.push({ tx: sc.x, ty: sc.y, color: color || '#4a90d9', a: color ? 0.95 : 0.7 });
                    }
                    if (!pts.length) return Promise.resolve();

                    const cx = w / 2, cy = h / 2, reach = Math.hypot(w, h) * 0.55;
                    for (const p of pts) {
                        const ang = Math.random() * Math.PI * 2, r = reach * (0.75 + Math.pow(Math.random(), 0.6) * 0.9);
                        p.sx = cx + Math.cos(ang) * r; p.sy = cy + Math.sin(ang) * r;
                        const dx = p.tx - p.sx, dy = p.ty - p.sy, bend = (Math.random() - 0.5) * 0.7;
                        p.cx = (p.sx + p.tx) / 2 - dy * bend; p.cy = (p.sy + p.ty) / 2 + dx * bend;
                        p.d = Math.random() * 0.42; p.size = 1.1 + Math.random() * 1.3;
                        p.ph = Math.random() * 6.28;
                    }

                    const duration = 3600;
                    const ease = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
                    return new Promise((done) => {
                        const t0 = performance.now();
                        let revealed = false;
                        const frame = (now) => {
                            const T = (now - t0) / duration;
                            const fade = T > 1.15 ? Math.max(0, 1 - (T - 1.15) / 0.3) : 1;
                            ctx.clearRect(0, 0, w, h);
                            for (const p of pts) {
                                const q = Math.min(1, Math.max(0, (T - p.d) / 0.58)), e = ease(q), u = 1 - e;
                                const drift = (1 - e) * 6;
                                const x = u * u * p.sx + 2 * u * e * p.cx + e * e * p.tx + Math.sin(now / 900 + p.ph) * drift;
                                const y = u * u * p.sy + 2 * u * e * p.cy + e * e * p.ty + Math.cos(now / 1100 + p.ph) * drift;
                                ctx.globalAlpha = p.a * (0.25 + 0.75 * e) * fade;
                                ctx.fillStyle = p.color;
                                ctx.fillRect(x - p.size / 2, y - p.size / 2, p.size, p.size);
                            }
                            if (T > 1.12 && !revealed) { revealed = true; done(); }
                            if (fade > 0) requestAnimationFrame(frame);
                            else ctx.clearRect(0, 0, w, h);
                        };
                        requestAnimationFrame(frame);
                    });
                },
                // Le globe apparaît net à la place des particules, puis les sites s'allument.
                reveal() {
                    const globe = this.globe;
                    this.formed = true;
                    setTimeout(() => {
                        globe.ringsData(this.sites)
                            .ringLat('lat').ringLng('lng')
                            .ringColor(() => (t) => `rgba(240, 180, 41, ${1 - t})`)
                            .ringMaxRadius(4).ringPropagationSpeed(2.2).ringRepeatPeriod(1300)
                            .ringAltitude(0.008);
                        this.markClusters();
                        globe.htmlElementsData(this.sites)
                            .htmlLat('lat').htmlLng('lng').htmlAltitude(0.014)
                            .htmlElement((s) => this.label(s));
                        setTimeout(() => this.updateLabels(), 50);
                        this.ready = true;
                    }, 900);
                    setTimeout(() => {
                        const controls = globe.controls();
                        controls.enableRotate = true;
                        controls.enableZoom = true;
                        controls.autoRotate = true;
                    }, 1800);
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
                    // Beaucoup de sites : seul le siège garde son nom affiché, les autres au survol.
                    if (this.sites.length > 8) { this.sites.forEach((s) => (s.grouped = !s.hq)); return; }
                    const ordered = [...this.sites].sort((a, b) => (b.hq ? 1 : 0) - (a.hq ? 1 : 0));
                    const shown = [];
                    for (const s of ordered) {
                        s.grouped = shown.some((o) => Math.abs(o.lat - s.lat) < 3 && Math.abs(o.lng - s.lng) < 3);
                        if (!s.grouped) shown.push(s);
                    }
                },
                // Nettoie les contours des pays : retire les points en double et les formes trop petites (ex. Corée du Nord).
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
        .globe-halo { position: absolute; left: 50%; top: 50%; width: min(78vh, 85%); aspect-ratio: 1; transform: translate(-50%, -50%) scale(.6); border-radius: 9999px; pointer-events: none;
            background: radial-gradient(circle, rgba(150, 205, 255, .75) 0%, rgba(125, 190, 255, .3) 38%, rgba(125, 190, 255, 0) 68%); opacity: .35; transition: opacity 1.4s ease, transform 1.8s cubic-bezier(.2, .8, .2, 1); }
        .globe-halo.is-on { opacity: 1; transform: translate(-50%, -50%) scale(1); }
        .globe-wave { position: absolute; left: 50%; top: 50%; width: min(60vh, 70%); aspect-ratio: 1; transform: translate(-50%, -50%) scale(.7); border-radius: 9999px; pointer-events: none; opacity: 0;
            background: radial-gradient(circle, rgba(90, 160, 235, 0) 62%, rgba(90, 160, 235, .35) 70%, rgba(90, 160, 235, 0) 74%); }
        .globe-wave.is-on { animation: globe-wave 1.8s ease-out; }
        @keyframes globe-wave { 0% { opacity: .9; transform: translate(-50%, -50%) scale(.75); } 100% { opacity: 0; transform: translate(-50%, -50%) scale(1.35); } }
        .globe-label { display: flex; align-items: center; gap: 6px; transform: translate(-7px, -50%); transition: opacity .3s; cursor: pointer; background: none; border: 0; padding: 0; }
        .globe-dot { width: 10px; height: 10px; border-radius: 9999px; background: #0f2d52; box-shadow: 0 0 0 3px rgba(255, 255, 255, .85), 0 1px 4px rgba(0, 0, 0, .25); flex-shrink: 0; }
        .globe-dot.is-hq { background: #f0b429; box-shadow: 0 0 0 3px rgba(255, 255, 255, .9), 0 0 14px rgba(240, 180, 41, .9); }
        .globe-name { font: 600 11px/1.2 Inter, ui-sans-serif, system-ui, sans-serif; color: #2a2d36; white-space: nowrap; padding: 3px 8px; border-radius: 9999px; background: rgba(255, 255, 255, .92); border: 1px solid rgba(15, 45, 82, .12); box-shadow: 0 2px 8px rgba(15, 45, 82, .15); }
        .globe-label:hover .globe-name { background: #fff; color: #1d5fa8; }
        .globe-name.is-grouped { display: none; }
        .globe-label:hover .globe-name.is-grouped { display: inline; }
    </style>
@endonce
