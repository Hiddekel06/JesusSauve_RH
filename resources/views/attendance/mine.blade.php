<x-app-layout title="Mon pointage">
    <x-attendance.nav title="Mon pointage" subtitle="Vos entrées, sorties, retards et absences." />

    @if(! $isWorker)
        <div class="alert-warning mb-6">
            Vous n'êtes rattaché à aucun département : le pointage concerne les ouvriers des départements.
        </div>
    @else
        <div class="card mb-6 flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full {{ $open ? 'bg-brand-50 text-brand-600' : 'bg-gray-100 text-gray-400' }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div class="flex-1">
                @if($open)
                    <p class="text-sm font-medium text-gray-900">Vous êtes présent à {{ $open->site->name }} depuis {{ $open->localTime($open->check_in_at) }}</p>
                    <p class="mt-0.5 text-sm text-gray-500">En partant, scannez de nouveau le QR code pour pointer votre sortie.</p>
                @else
                    <p class="text-sm font-medium text-gray-900">Pour pointer, scannez le QR code affiché à l'entrée de votre site</p>
                    <p class="mt-0.5 text-sm text-gray-500">Ouvrez l'appareil photo de votre téléphone, visez le QR code et touchez le lien. Autorisez la localisation.</p>
                @endif
            </div>
        </div>
    @endif

    @include('attendance.partials.period-filter')
    @include('attendance.partials.timeline', ['canCorrect' => false])
</x-app-layout>
