@props(['title', 'subtitle' => null, 'back' => null, 'backLabel' => 'Retour'])

{{-- En-tête standard d'une page : titre, sous-titre, lien retour et actions à droite. --}}
<div {{ $attributes->merge(['class' => 'page-header']) }}>
    <div class="min-w-0">
        @if($back)
            <a href="{{ $back }}" class="back-link">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
                {{ $backLabel }}
            </a>
        @endif
        <h1 class="page-title truncate">{{ $title }}</h1>
        @if($subtitle)
            <p class="page-subtitle">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
