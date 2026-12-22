@props(['title', 'subtitle' => null])

@php
    $tabs = [
        ['pta.calendar', 'Calendrier', 'pta.calendar'],
        ['pta.tracking', 'Suivi prévu / réalisé', 'pta.tracking'],
    ];
    if (auth()->user()->hasPermission('pta.categories')) {
        $tabs[] = ['pta.categories.index', 'Catégories', 'pta.categories.*'];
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

    <nav class="tabs mb-6">
        @foreach($tabs as [$route, $label, $pattern])
            <a href="{{ route($route) }}" class="tab {{ request()->routeIs($pattern) ? 'tab-active' : '' }}">{{ $label }}</a>
        @endforeach
    </nav>

    <x-flash />
</div>
