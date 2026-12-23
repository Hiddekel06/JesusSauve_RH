<x-app-layout :title="'Pointage · '.$site->name">
    <a href="{{ route('attendance.sites') }}" class="back-link">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
        Tous les sites
    </a>

    <x-attendance.nav :title="'Pointage · '.$site->name" subtitle="Les ouvriers pointent en scannant le QR code de ce site, à l'intérieur du rayon autorisé." />

    @push('scripts')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
            function siteLocation({ lat, lng, radius }) {
                return {
                    lat, lng, radius, map: null, marker: null, circle: null, locating: false, error: '',
                    init() {
                        const center = (this.lat && this.lng) ? [this.lat, this.lng] : [14.7167, -17.4677];
                        this.map = L.map(this.$refs.map).setView(center, (this.lat && this.lng) ? 17 : 12);
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            maxZoom: 19, attribution: '&copy; OpenStreetMap',
                        }).addTo(this.map);
                        if (this.lat && this.lng) this.place(this.lat, this.lng, false);
                        this.map.on('click', (e) => this.place(e.latlng.lat, e.latlng.lng, false));
                        this.$watch('radius', () => this.circle && this.circle.setRadius(Number(this.radius) || 0));
                        // La page est masquée (x-cloak) pendant l'initialisation : recalculer la taille ensuite.
                        [100, 500].forEach((ms) => setTimeout(() => this.map.invalidateSize(), ms));
                        window.addEventListener('resize', () => this.map.invalidateSize());
                    },
                    place(lat, lng, fly = true) {
                        this.lat = Number(lat.toFixed(7));
                        this.lng = Number(lng.toFixed(7));
                        if (!this.marker) {
                            this.marker = L.marker([this.lat, this.lng], { draggable: true }).addTo(this.map);
                            this.marker.on('dragend', (e) => { const p = e.target.getLatLng(); this.place(p.lat, p.lng, false); });
                            this.circle = L.circle([this.lat, this.lng], { radius: Number(this.radius), color: '#214d3a' }).addTo(this.map);
                        }
                        this.marker.setLatLng([this.lat, this.lng]);
                        this.circle.setLatLng([this.lat, this.lng]);
                        if (fly) this.map.setView([this.lat, this.lng], 18);
                    },
                    useMyPosition() {
                        this.error = '';
                        if (!navigator.geolocation) { this.error = 'Localisation non disponible sur cet appareil.'; return; }
                        this.locating = true;
                        navigator.geolocation.getCurrentPosition(
                            (p) => { this.place(p.coords.latitude, p.coords.longitude); this.locating = false; },
                            () => { this.error = "Position refusée ou indisponible (il faut être en https)."; this.locating = false; },
                            { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 },
                        );
                    },
                };
            }
        </script>
    @endpush

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Position et règles --}}
        <form method="POST" action="{{ route('attendance.sites.update', $site) }}" class="card xl:col-span-2"
              x-data="siteLocation({ lat: @js($site->latitude), lng: @js($site->longitude), radius: @js(old('attendance_radius', $site->attendance_radius)) })">
            @csrf @method('PUT')
            <div class="card-header">
                <div>
                    <h2 class="card-title">Position du site</h2>
                    <p class="card-subtitle">Cliquez sur la carte (ou déplacez le repère) à l'entrée du site. Le cercle montre la zone acceptée.</p>
                </div>
                <button type="button" @click="useMyPosition()" class="btn-secondary shrink-0">
                    <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                    <span x-show="!locating">Ma position actuelle</span>
                    <span x-show="locating" x-cloak>Localisation…</span>
                </button>
            </div>

            <div class="card-body space-y-5">
                <p x-show="error" x-cloak x-text="error" class="alert-error"></p>

                <div x-ref="map" class="z-0 h-80 overflow-hidden rounded-lg border border-gray-200"></div>

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div>
                        <label class="label">Latitude</label>
                        <input type="text" name="latitude" x-model="lat" @change="lat && lng && place(Number(lat), Number(lng))" class="input">
                    </div>
                    <div>
                        <label class="label">Longitude</label>
                        <input type="text" name="longitude" x-model="lng" @change="lat && lng && place(Number(lat), Number(lng))" class="input">
                    </div>
                    <div>
                        <label class="label">Rayon autorisé (mètres)</label>
                        <input type="number" name="attendance_radius" x-model="radius" min="20" max="5000" required class="input">
                        <p class="hint">Conseillé : 100 à 200 m. Le GPS des téléphones peut se tromper de quelques dizaines de mètres.</p>
                    </div>
                    <div>
                        <label class="label">Précision GPS maximale acceptée (mètres)</label>
                        <input type="number" name="attendance_max_accuracy" value="{{ old('attendance_max_accuracy', $site->attendance_max_accuracy) }}" min="10" max="5000" required class="input">
                        <p class="hint">Au-delà, le pointage est refusé car la position n'est pas fiable.</p>
                    </div>
                    <div>
                        <label class="label">Fuseau horaire</label>
                        <select name="timezone" class="input">
                            <option value="">Par défaut ({{ config('attendance.default_timezone') }})</option>
                            @foreach($timezones as $tz)
                                <option value="{{ $tz }}" @selected(old('timezone', $site->timezone) === $tz)>{{ $tz }}</option>
                            @endforeach
                        </select>
                    </div>
                    <label class="flex items-center gap-3 self-end pb-2 text-sm font-medium text-gray-700">
                        <input type="hidden" name="attendance_enabled" value="0">
                        <input type="checkbox" name="attendance_enabled" value="1" @checked(old('attendance_enabled', $site->attendance_enabled)) class="checkbox">
                        Pointage activé sur ce site
                    </label>
                </div>
            </div>

            <div class="card-footer flex justify-end">
                <button class="btn-primary">Enregistrer</button>
            </div>
        </form>

        {{-- QR code --}}
        <div class="card self-start">
            <div class="card-header">
                <h2 class="card-title">QR code du site</h2>
            </div>
            <div class="card-body space-y-4">
                <div class="flex justify-center rounded-lg border border-gray-200 bg-white p-3">{!! $qr !!}</div>
                @if($isLocalUrl)
                    <div class="alert-warning text-xs">
                        Ce QR code pointe vers une adresse locale ({{ parse_url($site->scanUrl(), PHP_URL_HOST) }}) : il ne marchera pas sur les téléphones. Imprimez l'affiche depuis l'adresse de production (en https).
                    </div>
                @endif
                <a href="{{ route('attendance.sites.poster', $site) }}" target="_blank" class="btn-primary w-full">
                    <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z"/></svg>
                    Imprimer l'affiche
                </a>
                <form method="POST" action="{{ route('attendance.sites.regenerate', $site) }}"
                      data-confirm-title="Générer un nouveau QR code ?" data-confirm="L'ancien QR code ne fonctionnera plus : il faudra réimprimer l'affiche." data-confirm-button="Générer" data-confirm-tone="warning">
                    @csrf
                    <button class="btn-secondary w-full">Générer un nouveau QR code</button>
                </form>
                <p class="hint">À faire si une photo du QR code circule : l'ancien code sera refusé.</p>
            </div>
        </div>
    </div>

    {{-- Horaires --}}
    <div class="card mt-6">
        <div class="card-header">
            <div>
                <h2 class="card-title">Horaires attendus</h2>
                <p class="card-subtitle">Ils servent à signaler les retards et les absences. Sans département, un horaire concerne tous les ouvriers du site.</p>
            </div>
        </div>

        <div class="card-body space-y-3">
            @forelse($site->attendanceSchedules as $schedule)
                <form method="POST" action="{{ route('attendance.schedules.update', $schedule) }}" class="flex flex-wrap items-end gap-3 rounded-lg border border-gray-200 bg-gray-50/60 p-3 {{ $schedule->is_active ? '' : 'opacity-60' }}">
                    @csrf @method('PUT')
                    @include('attendance.sites.partials.schedule-fields', ['schedule' => $schedule])
                    <div class="ml-auto flex gap-2">
                        <button class="btn-primary btn-sm">Enregistrer</button>
                        <button type="submit" form="delete-schedule-{{ $schedule->id }}" class="btn-danger btn-sm" title="Supprimer">Supprimer</button>
                    </div>
                </form>
                <form id="delete-schedule-{{ $schedule->id }}" method="POST" action="{{ route('attendance.schedules.destroy', $schedule) }}" data-confirm-title="Supprimer cet horaire ?" data-confirm="Les retards et absences ne seront plus calculés avec cet horaire." data-confirm-button="Supprimer" class="hidden">
                    @csrf @method('DELETE')
                </form>
            @empty
                <p class="text-sm text-gray-500">Aucun horaire : les pointages sont enregistrés, sans calcul de retard ni d'absence.</p>
            @endforelse

            <div class="pt-3">
                <h3 class="mb-2 text-sm font-medium text-gray-900">Ajouter un horaire</h3>
                <form method="POST" action="{{ route('attendance.schedules.store', $site) }}" class="flex flex-wrap items-end gap-3 rounded-lg border border-dashed border-gray-300 p-3">
                    @csrf
                    @include('attendance.sites.partials.schedule-fields', ['schedule' => null])
                    <div class="ml-auto flex">
                        <button class="btn-primary btn-sm">Ajouter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
