@php
    $class = [
        'pending' => 'badge-gray',
        'processing' => 'badge-blue',
        'completed' => 'badge-brand',
        'failed' => 'badge-red',
    ][$import->status] ?? 'badge-gray';
@endphp
<span class="{{ $class }}">
    @if (in_array($import->status, ['pending', 'processing']))
        <span class="dot bg-current animate-pulse"></span>
    @endif
    {{ $import->statusLabel() }}
</span>
