@php
    $classes = [
        'to_review' => 'bg-amber-50 text-amber-700 border-amber-200',
        'validated' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'archived' => 'bg-slate-100 text-slate-600 border-slate-200',
    ][$status] ?? 'bg-gray-50 text-gray-600 border-gray-200';
@endphp
<span class="inline-flex items-center px-2.5 py-1 rounded-full border text-[10px] font-black uppercase tracking-wider whitespace-nowrap {{ $classes }}">
    {{ config('testimonies.statuses.'.$status, $status) }}
</span>
