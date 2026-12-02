<x-app-layout>
    <x-attendance.nav title="Mon pointage" subtitle="Vos entrées, sorties, retards et absences." />

    @if(! $isWorker)
        <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-2xl p-4 text-sm mb-6">
            Vous n'êtes rattaché à aucun département : le pointage concerne les ouvriers des départements.
        </div>
    @else
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5 mb-6 flex flex-col md:flex-row md:items-center gap-4">
            <div class="w-12 h-12 rounded-2xl flex items-center justify-center shrink-0 {{ $open ? 'bg-emerald-50 text-emerald-600' : 'bg-gray-50 text-gray-400' }}">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="flex-1">
                @if($open)
                    <p class="font-bold text-gray-900">Vous êtes présent à {{ $open->site->name }} depuis {{ $open->localTime($open->check_in_at) }}</p>
                    <p class="text-sm text-gray-500">En partant, scannez de nouveau le QR code pour pointer votre sortie.</p>
                @else
                    <p class="font-bold text-gray-900">Pour pointer, scannez le QR code affiché à l'entrée de votre site</p>
                    <p class="text-sm text-gray-500">Ouvrez l'appareil photo de votre téléphone, visez le QR code et touchez le lien. Autorisez la localisation.</p>
                @endif
            </div>
        </div>
    @endif

    @include('attendance.partials.period-filter')
    @include('attendance.partials.timeline', ['canCorrect' => false])
</x-app-layout>
