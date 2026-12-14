<x-app-layout title="Sites & QR codes">
    <x-attendance.nav title="Sites & QR codes" subtitle="Position GPS, rayon autorisé, QR code à afficher et horaires de chaque site." />

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach($sites as $site)
            <a href="{{ route('attendance.sites.edit', $site) }}" class="card group block p-5 transition-colors hover:border-gray-300">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="truncate font-medium text-gray-900 group-hover:text-brand-700">{{ $site->name }}</h3>
                        <p class="mt-0.5 truncate text-sm text-gray-500">{{ $site->address ?: 'Adresse non renseignée' }}</p>
                    </div>
                    @if(! $site->attendance_enabled)
                        <span class="badge-gray">Désactivé</span>
                    @elseif($site->isLocated())
                        <span class="badge-brand">Prêt</span>
                    @else
                        <span class="badge-amber">Position à définir</span>
                    @endif
                </div>
                <div class="mt-4 flex gap-6 border-t border-gray-100 pt-4 text-sm text-gray-500">
                    <span>Rayon <span class="font-medium text-gray-900">{{ $site->attendance_radius }} m</span></span>
                    <span>Horaires <span class="font-medium text-gray-900">{{ $site->attendance_schedules_count }}</span></span>
                </div>
            </a>
        @endforeach
    </div>
</x-app-layout>
