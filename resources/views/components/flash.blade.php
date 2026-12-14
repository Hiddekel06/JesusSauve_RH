@props(['messages' => []])

{{-- Messages de confirmation et d'erreur.
     $messages : correspondance entre un code de session('status') et le texte à afficher
     (un status qui n'est pas un code connu est affiché tel quel). --}}
@php
    $status = session('status');
    $text = $status ? ($messages[$status] ?? (str_contains($status, ' ') ? $status : null)) : null;
@endphp

@if($text || session('error') || $errors->any())
<div class="mb-6 space-y-3">
    @if($text)
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)" x-transition.opacity class="alert-success">
            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span class="flex-1">{{ $text }}</span>
            <button type="button" @click="show = false" class="text-brand-700/60 hover:text-brand-800" aria-label="Fermer">✕</button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert-error">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert-error">
            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
            <ul class="flex-1 space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
@endif
