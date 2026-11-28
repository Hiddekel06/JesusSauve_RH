@php
    $classes = [
        'pending' => 'bg-gray-50 text-gray-600 border-gray-200',
        'processing' => 'bg-sky-50 text-sky-700 border-sky-200',
        'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'failed' => 'bg-red-50 text-red-700 border-red-200',
    ][$import->status] ?? 'bg-gray-50 text-gray-600 border-gray-200';
@endphp
<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-[10px] font-black uppercase tracking-wider whitespace-nowrap {{ $classes }}">
    @if (in_array($import->status, ['pending', 'processing']))
        <span class="w-1.5 h-1.5 rounded-full bg-current animate-pulse"></span>
    @endif
    {{ $import->statusLabel() }}
</span>
