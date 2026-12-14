@props(['title', 'subtitle' => null])

@php
    $tabs = [['attendance.mine', 'Mon pointage', 'attendance.mine']];
    if (Gate::allows('attendance.team')) {
        $tabs[] = ['attendance.team', "Aujourd'hui", 'attendance.team'];
        $tabs[] = ['attendance.history', 'Historique', 'attendance.history|attendance.worker'];
        $tabs[] = ['attendance.attempts', 'Refus', 'attendance.attempts'];
    }
    if (Gate::allows('attendance.sites')) {
        $tabs[] = ['attendance.sites', 'Sites & QR codes', 'attendance.sites*|attendance.schedules*'];
    }
@endphp

<div class="mb-6">
    <div class="page-header mb-5">
        <div class="min-w-0">
            <h1 class="page-title truncate">{{ $title }}</h1>
            @if($subtitle)
                <p class="page-subtitle">{{ $subtitle }}</p>
            @endif
        </div>
        @isset($actions)
            <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>

    @if(count($tabs) > 1)
        <nav class="tabs mb-6">
            @foreach($tabs as [$route, $label, $pattern])
                @php $active = collect(explode('|', $pattern))->contains(fn ($p) => request()->routeIs($p)); @endphp
                <a href="{{ route($route) }}" class="tab {{ $active ? 'tab-active' : '' }}">{{ $label }}</a>
            @endforeach
        </nav>
    @endif

    <x-flash />
</div>
