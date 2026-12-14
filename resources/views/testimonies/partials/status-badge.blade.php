@php
    $class = [
        'to_review' => 'badge-amber',
        'validated' => 'badge-brand',
        'archived' => 'badge-gray',
    ][$status] ?? 'badge-gray';
@endphp
<span class="{{ $class }}">{{ config('testimonies.statuses.'.$status, $status) }}</span>
