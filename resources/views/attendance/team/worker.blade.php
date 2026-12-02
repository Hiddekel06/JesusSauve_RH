<x-app-layout>
    <a href="{{ route('attendance.history', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="inline-flex items-center gap-2 text-sm font-bold text-emerald-600 hover:text-emerald-700 mb-4">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7 7-7"/></svg>
        Retour à l'historique
    </a>

    <x-attendance.nav :title="$worker->full_name" :subtitle="$worker->departments->map(fn ($d) => $d->name.' ('.$d->site->name.')')->join(' · ')" />

    @include('attendance.partials.period-filter', ['sites' => null, 'departments' => null])
    @include('attendance.partials.timeline', ['canCorrect' => true])

    @include('attendance.team.partials.manual-form', ['defaultDate' => $to->min(now())->toDateString(), 'workers' => collect([$worker])])
</x-app-layout>
