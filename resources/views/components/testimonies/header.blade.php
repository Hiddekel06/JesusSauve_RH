@props(['department', 'title', 'subtitle' => null])
{{-- En-tête commun du module Témoignages : titre, onglets, slot "actions", messages flash. --}}
@php
    $pendingTriage = \App\Models\WhatsappMessage::where('department_id', $department->id)
        ->where('triage_status', 'pending')->where('is_candidate', true)->count();
    $canManage = Gate::allows('testimonies.manage', $department);
    $tabs = [
        ['route' => 'testimonies.dashboard', 'match' => 'testimonies.dashboard', 'label' => 'Tableau de bord'],
        ['route' => 'testimonies.triage.index', 'match' => 'testimonies.triage.*', 'label' => 'Tri', 'badge' => $pendingTriage],
        ['route' => 'testimonies.index', 'match' => ['testimonies.index', 'testimonies.show', 'testimonies.create'], 'label' => 'Témoignages'],
        ['route' => 'testimonies.imports.index', 'match' => 'testimonies.imports.*', 'label' => 'Imports WhatsApp'],
    ];
    if ($canManage) {
        $tabs[] = ['route' => 'testimonies.settings.edit', 'match' => 'testimonies.settings.*', 'label' => 'Paramètres'];
    }
@endphp

<div class="space-y-6 mb-8">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 bg-emerald-600 rounded-2xl flex items-center justify-center shadow-lg shadow-emerald-600/20 shrink-0">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"/></svg>
            </div>
            <div>
                <h1 class="text-2xl font-bold text-gray-900">{{ $title }}</h1>
                <p class="text-[10px] text-gray-500 uppercase font-black tracking-widest">{{ $subtitle ?? 'Témoignages · '.$department->name }}</p>
            </div>
        </div>
        @isset($actions)
            <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>

    <nav class="flex gap-1 overflow-x-auto bg-white border border-gray-100 rounded-2xl p-1.5 shadow-sm">
        @foreach ($tabs as $tab)
            @php $active = request()->routeIs(...(array) $tab['match']); @endphp
            <a href="{{ route($tab['route'], $department) }}"
               class="flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all {{ $active ? 'bg-emerald-600 text-white shadow-sm' : 'text-gray-500 hover:bg-emerald-50 hover:text-emerald-700' }}">
                {{ $tab['label'] }}
                @if (!empty($tab['badge']))
                    <span class="min-w-5 h-5 px-1.5 rounded-full text-[10px] font-black flex items-center justify-center {{ $active ? 'bg-white text-emerald-700' : 'bg-amber-100 text-amber-700' }}">{{ $tab['badge'] }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    @if (session('status'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)" class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-2xl text-sm font-medium">
            {{ session('status') }}
        </div>
    @endif
    @if (session('warning'))
        <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-2xl text-sm font-medium">{{ session('warning') }}</div>
    @endif
    @if ($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-2xl text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif
</div>
