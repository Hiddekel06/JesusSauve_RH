{{-- Proposition d'activer les notifications sur cet appareil (affichée seulement si c'est utile). --}}
<div x-data="pushToggle()" x-init="init()" x-show="state === 'default' || state === 'denied' || state === 'insecure'" x-cloak {{ $attributes->merge(['class' => 'card flex flex-wrap items-center gap-4 p-5']) }}>
    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-800">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
    </span>
    <div class="min-w-0 flex-1">
        <p class="text-sm font-semibold text-gray-900">Recevoir les notifications sur cet appareil</p>
        <p class="text-xs text-gray-500" x-show="state === 'default'">Vous serez prévenu même quand l'application est fermée.</p>
        <p class="text-xs text-gray-500" x-show="state === 'denied'">Les notifications sont bloquées par le navigateur : autorisez-les dans les réglages du site.</p>
        <p class="text-xs text-gray-500" x-show="state === 'insecure'">Disponible uniquement sur l'adresse sécurisée (https) de l'application.</p>
    </div>
    <button type="button" x-show="state === 'default'" @click="enable()" :disabled="busy" class="btn-primary btn-sm">Activer</button>
</div>
