{{-- Carte « Mon pointage » du tableau de bord. Variables : $user, $personal --}}
@php $s = $personal['summary']; $open = $personal['open']; @endphp
<div class="card flex flex-col">
    <div class="card-header">
        <h2 class="card-title">Mon pointage</h2>
        <a href="{{ route('attendance.mine') }}" class="text-sm link">Historique</a>
    </div>
    <div class="card-body flex-1 space-y-5">
        @if($user->departments->isEmpty())
            <p class="text-sm text-gray-500">Le pointage concerne les ouvriers des départements.</p>
        @elseif($open)
            <div class="flex items-center gap-3">
                <span class="relative flex h-2.5 w-2.5"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-brand-400 opacity-60"></span><span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-brand-700"></span></span>
                <p class="text-sm text-gray-700">Présent à <strong class="font-medium text-gray-900">{{ $open->site->name }}</strong> depuis {{ $open->localTime($open->check_in_at) }}</p>
            </div>
        @else
            <p class="text-sm text-gray-600">Pour pointer, scannez le QR code affiché à l'entrée de votre site.</p>
        @endif

        @if($user->departments->isNotEmpty())
            <div>
                <p class="mb-3 text-xs text-gray-500">Ce mois-ci</p>
                <dl class="grid grid-cols-2 gap-4">
                    <div><dt class="text-xs text-gray-500">Jours présents</dt><dd class="text-lg font-semibold">{{ $s['days'] }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Heures</dt><dd class="text-lg font-semibold">{{ \App\Models\Attendance::formatMinutes($s['minutes']) }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Retards</dt><dd class="text-lg font-semibold {{ $s['late'] ? 'text-amber-600' : '' }}">{{ $s['late'] }}</dd></div>
                    <div><dt class="text-xs text-gray-500">Absences</dt><dd class="text-lg font-semibold {{ $s['absences'] ? 'text-red-600' : '' }}">{{ $s['absences'] }}</dd></div>
                </dl>
            </div>
        @endif
    </div>
</div>
