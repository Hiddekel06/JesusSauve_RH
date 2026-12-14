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

<div class="mb-6">
    <div class="page-header mb-5">
        <div class="min-w-0">
            <h1 class="page-title truncate">{{ $title }}</h1>
            <p class="page-subtitle">{{ $subtitle ?? 'Témoignages · '.$department->name }}</p>
        </div>
        @isset($actions)
            <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>

    <nav class="tabs">
        @foreach ($tabs as $tab)
            @php $active = request()->routeIs(...(array) $tab['match']); @endphp
            <a href="{{ route($tab['route'], $department) }}" class="tab inline-flex items-center gap-2 {{ $active ? 'tab-active' : '' }}">
                {{ $tab['label'] }}
                @if (!empty($tab['badge']))
                    <span class="badge-amber px-1.5 py-0">{{ $tab['badge'] }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    @if (session('status') || session('warning') || $errors->any())
    <div class="mt-6 space-y-3">
        @if (session('status'))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)" x-transition.opacity class="alert-success">
                <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span class="flex-1">{{ session('status') }}</span>
                <button type="button" @click="show = false" class="text-brand-700/60 hover:text-brand-800" aria-label="Fermer">✕</button>
            </div>
        @endif
        @if (session('warning'))
            <div class="alert-warning">{{ session('warning') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert-error">
                <ul class="flex-1 space-y-0.5">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif
    </div>
    @endif
</div>
