{{-- Badge neutre avec une pastille de la couleur choisie (classes écrites en entier pour Tailwind). --}}
@php
    $dots = [
        'emerald' => 'bg-emerald-500',
        'indigo' => 'bg-indigo-500',
        'amber' => 'bg-amber-500',
        'rose' => 'bg-rose-500',
        'sky' => 'bg-sky-500',
        'violet' => 'bg-violet-500',
        'slate' => 'bg-slate-500',
        'gray' => 'bg-gray-400',
    ];
@endphp
@if ($category)
    <span class="badge-gray"><span class="dot {{ $dots[$category->color] ?? $dots['gray'] }}"></span>{{ $category->name }}</span>
@else
    <span class="text-xs text-gray-400">Sans catégorie</span>
@endif
