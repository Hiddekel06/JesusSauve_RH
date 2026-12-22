<x-app-layout :title="$worker->full_name">
    <a href="{{ route('attendance.history', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="back-link">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
        Retour à l'historique
    </a>

    <x-attendance.nav :title="$worker->full_name" :subtitle="$worker->departments->map(fn ($d) => $d->name.' ('.$d->site->name.')')->join(' · ')" />

    @include('attendance.partials.period-filter', ['sites' => null, 'departments' => null])
    @include('attendance.partials.timeline', ['canCorrect' => Gate::allows('attendance.correct', $worker)])

    @can('attendance.correct', $worker)
    @include('attendance.team.partials.manual-form', ['defaultDate' => $to->min(now())->toDateString(), 'workers' => collect([$worker])])
    @endcan
</x-app-layout>
