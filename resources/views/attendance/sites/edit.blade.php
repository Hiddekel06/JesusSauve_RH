<x-app-layout>
    <a href="{{ route('attendance.sites') }}" class="inline-flex items-center gap-2 text-sm font-bold text-emerald-600 hover:text-emerald-700 mb-4">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7 7-7"/></svg>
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
                            this.circle = L.circle([this.lat, this.lng], { radius: Number(this.radius), color: '#059669' }).addTo(this.map);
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

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        {{-- Position et règles --}}
        <form method="POST" action="{{ route('attendance.sites.update', $site) }}" class="xl:col-span-2 bg-white rounded-3xl border border-gray-100 shadow-sm p-6 space-y-5"
              x-data="siteLocation({ lat: @js($site->latitude), lng: @js($site->longitude), radius: @js(old('attendance_radius', $site->attendance_radius)) })">
            @csrf @method('PUT')
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-bold text-gray-900">Position du site</h2>
                <button type="button" @click="useMyPosition()" class="px-4 py-2 bg-emerald-50 text-emerald-700 rounded-xl text-sm font-semibold hover:bg-emerald-100">
                    <span x-show="!locating">📍 Utiliser ma position actuelle</span>
                    <span x-show="locating">Localisation…</span>
                </button>
            </div>
            <p class="text-sm text-gray-500">Cliquez sur la carte (ou déplacez le repère) à l'endroit de l'entrée du site. Le cercle vert montre la zone où le pointage est accepté.</p>
            <p x-show="error" x-text="error" class="text-sm text-red-600"></p>

            <div x-ref="map" class="h-80 rounded-2xl border border-gray-100 z-0"></div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <label class="text-xs font-semibold text-gray-500">Latitude
                    <input type="text" name="latitude" x-model="lat" @change="lat && lng && place(Number(lat), Number(lng))" class="mt-1 block w-full rounded-xl border-gray-200 text-sm">
                </label>
                <label class="text-xs font-semibold text-gray-500">Longitude
                    <input type="text" name="longitude" x-model="lng" @change="lat && lng && place(Number(lat), Number(lng))" class="mt-1 block w-full rounded-xl border-gray-200 text-sm">
                </label>
                <label class="text-xs font-semibold text-gray-500">Rayon autorisé (mètres)
                    <input type="number" name="attendance_radius" x-model="radius" min="20" max="5000" required class="mt-1 block w-full rounded-xl border-gray-200 text-sm">
                    <span class="font-normal text-gray-400">Conseillé : 100 à 200 m (le GPS des téléphones peut se tromper de quelques dizaines de mètres).</span>
                </label>
                <label class="text-xs font-semibold text-gray-500">Précision GPS maximale acceptée (mètres)
                    <input type="number" name="attendance_max_accuracy" value="{{ old('attendance_max_accuracy', $site->attendance_max_accuracy) }}" min="10" max="5000" required class="mt-1 block w-full rounded-xl border-gray-200 text-sm">
                    <span class="font-normal text-gray-400">Au-delà, le pointage est refusé car la position n'est pas fiable.</span>
                </label>
                <label class="text-xs font-semibold text-gray-500">Fuseau horaire
                    <select name="timezone" class="mt-1 block w-full rounded-xl border-gray-200 text-sm">
                        <option value="">Par défaut ({{ config('attendance.default_timezone') }})</option>
                        @foreach($timezones as $tz)
                            <option value="{{ $tz }}" @selected(old('timezone', $site->timezone) === $tz)>{{ $tz }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex items-center gap-3 text-sm font-semibold text-gray-700 mt-5">
                    <input type="hidden" name="attendance_enabled" value="0">
                    <input type="checkbox" name="attendance_enabled" value="1" @checked(old('attendance_enabled', $site->attendance_enabled)) class="rounded border-gray-300 text-emerald-600">
                    Pointage activé sur ce site
                </label>
            </div>

            <div class="flex justify-end">
                <button class="px-5 py-2.5 bg-emerald-600 text-white rounded-xl text-sm font-semibold shadow-sm hover:bg-emerald-700">Enregistrer</button>
            </div>
        </form>

        {{-- QR code --}}
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 space-y-4">
            <h2 class="text-lg font-bold text-gray-900">QR code du site</h2>
            <div class="flex justify-center bg-white p-2 rounded-2xl border border-gray-100">{!! $qr !!}</div>
            @if($isLocalUrl)
                <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-3 text-xs">
                    Ce QR code pointe vers une adresse locale ({{ parse_url($site->scanUrl(), PHP_URL_HOST) }}) : il ne marchera pas sur les téléphones.
                    Imprimez l'affiche depuis l'adresse de production (en https).
                </div>
            @endif
            <a href="{{ route('attendance.sites.poster', $site) }}" target="_blank" class="block text-center px-4 py-2.5 bg-emerald-600 text-white rounded-xl text-sm font-semibold hover:bg-emerald-700">Imprimer l'affiche</a>
            <form method="POST" action="{{ route('attendance.sites.regenerate', $site) }}"
                  onsubmit="return confirm('L\'ancien QR code ne fonctionnera plus. Il faudra réimprimer l\'affiche. Continuer ?')">
                @csrf
                <button class="w-full px-4 py-2 border border-gray-200 rounded-xl text-sm font-semibold text-gray-600 hover:bg-gray-50">Générer un nouveau QR code</button>
            </form>
            <p class="text-xs text-gray-400">À faire si une photo du QR code circule : l'ancien code sera refusé.</p>
        </div>
    </div>

    {{-- Horaires --}}
    <div class="mt-6 bg-white rounded-3xl border border-gray-100 shadow-sm p-6">
        <h2 class="text-lg font-bold text-gray-900">Horaires attendus</h2>
        <p class="text-sm text-gray-500 mb-4">Ils servent à signaler les retards et les absences. Un horaire sans département concerne tous les ouvriers du site.</p>

        @php $weekdays = config('attendance.weekdays'); @endphp
        <div class="space-y-2">
            @forelse($site->attendanceSchedules as $schedule)
                <form method="POST" action="{{ route('attendance.schedules.update', $schedule) }}" class="flex flex-wrap gap-2 items-end bg-gray-50 rounded-2xl p-3 {{ $schedule->is_active ? '' : 'opacity-60' }}">
                    @csrf @method('PUT')
                    @include('attendance.sites.partials.schedule-fields', ['schedule' => $schedule])
                    <div class="flex gap-1 ml-auto">
                        <button class="px-3 py-2 bg-emerald-600 text-white rounded-xl text-xs font-semibold">OK</button>
                        <button type="submit" form="delete-schedule-{{ $schedule->id }}" class="px-3 py-2 bg-white border border-red-200 text-red-600 rounded-xl text-xs font-semibold">✕</button>
                    </div>
                </form>
                <form id="delete-schedule-{{ $schedule->id }}" method="POST" action="{{ route('attendance.schedules.destroy', $schedule) }}" onsubmit="return confirm('Supprimer cet horaire ?')">
                    @csrf @method('DELETE')
                </form>
            @empty
                <p class="text-sm text-gray-400">Aucun horaire : les pointages sont enregistrés, sans calcul de retard ni d'absence.</p>
            @endforelse
        </div>

        <h3 class="text-sm font-bold text-gray-700 mt-6 mb-2">Ajouter un horaire</h3>
        <form method="POST" action="{{ route('attendance.schedules.store', $site) }}" class="flex flex-wrap gap-2 items-end border border-dashed border-emerald-200 rounded-2xl p-3">
            @csrf
            @include('attendance.sites.partials.schedule-fields', ['schedule' => null])
            <div class="flex ml-auto">
                <button class="px-3 py-2 bg-emerald-600 text-white rounded-xl text-xs font-semibold">Ajouter</button>
            </div>
        </form>
    </div>
</x-app-layout>
