<x-app-layout>
    <x-attendance.nav title="Sites & QR codes" subtitle="Position GPS, rayon autorisé, QR code à afficher et horaires de chaque site." />

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach($sites as $site)
            <a href="{{ route('attendance.sites.edit', $site) }}" class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 hover:border-emerald-200 transition-all block">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-bold text-gray-900">{{ $site->name }}</h3>
                        <p class="text-xs text-gray-500 mt-1">{{ $site->address ?: 'Adresse non renseignée' }}</p>
                    </div>
                    @if(! $site->attendance_enabled)
                        <span class="px-2 py-0.5 rounded-lg text-xs font-bold bg-gray-100 text-gray-500">Désactivé</span>
                    @elseif($site->isLocated())
                        <span class="px-2 py-0.5 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700">Prêt</span>
                    @else
                        <span class="px-2 py-0.5 rounded-lg text-xs font-bold bg-amber-50 text-amber-700">Position à définir</span>
                    @endif
                </div>
                <div class="mt-4 pt-4 border-t border-gray-50 flex gap-4 text-xs text-gray-500">
                    <span>Rayon : <strong class="text-gray-800">{{ $site->attendance_radius }} m</strong></span>
                    <span>Horaires : <strong class="text-gray-800">{{ $site->attendance_schedules_count }}</strong></span>
                </div>
            </a>
        @endforeach
    </div>
</x-app-layout>
