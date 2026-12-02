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

<div class="space-y-4 mb-6">
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
        <div>
            <h1 class="text-2xl md:text-3xl font-bold text-gray-900">{{ $title }}</h1>
            @if($subtitle)
                <p class="text-sm text-gray-500 mt-1">{{ $subtitle }}</p>
            @endif
        </div>
        @isset($actions)
            <div class="flex flex-wrap gap-2">{{ $actions }}</div>
        @endisset
    </div>

    @if(count($tabs) > 1)
        <nav class="flex gap-1 overflow-x-auto bg-white border border-gray-100 rounded-2xl p-1 shadow-sm w-fit max-w-full">
            @foreach($tabs as [$route, $label, $pattern])
                @php $active = collect(explode('|', $pattern))->contains(fn ($p) => request()->routeIs($p)); @endphp
                <a href="{{ route($route) }}"
                   class="px-4 py-2 rounded-xl text-sm font-semibold whitespace-nowrap transition-all {{ $active ? 'bg-emerald-600 text-white shadow-sm' : 'text-gray-600 hover:bg-emerald-50 hover:text-emerald-700' }}">
                    {{ $label }}
                </a>
            @endforeach
        </nav>
    @endif

    @if (session('status'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)"
             class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-sm">
            {{ session('status') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
