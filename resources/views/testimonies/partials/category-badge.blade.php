{{-- Classes écrites en entier pour que Tailwind les génère. --}}
@php
    $palette = [
        'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'indigo' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'amber' => 'bg-amber-50 text-amber-700 border-amber-200',
        'rose' => 'bg-rose-50 text-rose-700 border-rose-200',
        'sky' => 'bg-sky-50 text-sky-700 border-sky-200',
        'violet' => 'bg-violet-50 text-violet-700 border-violet-200',
        'slate' => 'bg-slate-100 text-slate-700 border-slate-200',
        'gray' => 'bg-gray-50 text-gray-600 border-gray-200',
    ];
@endphp
@if ($category)
    <span class="inline-flex items-center px-2.5 py-1 rounded-full border text-[10px] font-bold whitespace-nowrap {{ $palette[$category->color] ?? $palette['gray'] }}">{{ $category->name }}</span>
@else
    <span class="text-[10px] text-gray-400 font-medium">Sans catégorie</span>
@endif
