<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#fafafa">
    <title>Pointage · {{ $site->name }}</title>
    @include('partials.favicons')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50 font-sans">
<div class="flex min-h-screen flex-col items-center px-4 py-8"
     x-data="attendanceScan({
        url: @js(route('attendance.scan.store', $site->attendance_token)),
        action: @js($action),
     })" x-cloak>

    <div class="mb-6 flex items-center gap-3">
        <img src="{{ asset('images/LogoJS.png') }}" class="h-10 w-10 object-contain" alt="Jésus Sauve">
        <div>
            <p class="text-xs text-gray-500">Pointage</p>
            <p class="font-semibold leading-tight text-gray-900">{{ $site->name }}</p>
        </div>
    </div>

    <div class="card w-full max-w-sm space-y-5 p-6">
        <div class="text-center">
            <span class="avatar avatar-lg mx-auto bg-brand-50 text-brand-700">{{ $user->initials() }}</span>
            <p class="mt-3 text-lg font-semibold text-gray-900">{{ $user->full_name }}</p>
            <p class="text-sm text-gray-500">{{ ucfirst(now($site->tz())->locale('fr')->isoFormat('dddd D MMMM YYYY')) }}</p>
        </div>

        @if(! $canScan)
            <div class="alert-warning text-center">
                Vous n'êtes rattaché à aucun département de ce site : le pointage n'est pas possible.
                Demandez à votre responsable de vous ajouter à votre département.
            </div>
        @else
            {{-- État actuel --}}
            <div class="flex items-center justify-center gap-2 rounded-lg bg-gray-50 px-4 py-3 text-sm">
                <template x-if="action === 'out'">
                    <p class="flex items-center gap-2 text-gray-700">
                        <span class="dot bg-brand-500"></span>
                        Vous êtes présent
                        @if($open && $open->site_id === $site->id)
                            depuis <strong class="font-medium text-gray-900">{{ $open->localTime($open->check_in_at) }}</strong>
                        @endif
                    </p>
                </template>
                <template x-if="action === 'in'">
                    <p class="flex items-center gap-2 text-gray-600"><span class="dot bg-gray-300"></span>Entrée pas encore pointée</p>
                </template>
            </div>

            {{-- Résultat --}}
            <div x-show="result" x-transition.opacity class="rounded-lg border p-4 text-center"
                 :class="result?.status === 'refused' ? 'border-red-200 bg-red-50 text-red-700' : 'border-brand-200 bg-brand-50 text-brand-800'">
                <div class="mb-2 flex justify-center">
                    <svg x-show="result?.status !== 'refused'" class="h-10 w-10" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <svg x-show="result?.status === 'refused'" class="h-10 w-10" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <p class="text-sm font-medium" x-text="result?.message"></p>
            </div>

            <div x-show="!window.isSecureContext" class="alert-warning text-xs">
                La localisation ne fonctionne qu'en connexion sécurisée (https). Prévenez l'administrateur.
            </div>

            {{-- Bouton principal --}}
            <button type="button" @click="submit()" :disabled="loading || done"
                    class="w-full rounded-xl py-4 text-base font-semibold text-white shadow-sm transition active:scale-[0.99] disabled:opacity-60"
                    :class="action === 'out' ? 'bg-gray-900 hover:bg-gray-800' : 'bg-brand-600 hover:bg-brand-700'">
                <span x-show="!loading && !done" x-text="action === 'out' ? 'Pointer ma sortie' : 'Pointer mon entrée'">{{ $action === 'out' ? 'Pointer ma sortie' : 'Pointer mon entrée' }}</span>
                <span x-show="loading" x-text="step"></span>
                <span x-show="done && !loading">C'est enregistré ✓</span>
            </button>

            <p class="text-center text-xs text-gray-400">
                Votre position est vérifiée uniquement au moment du pointage : vous devez être sur le site.
            </p>
        @endif

        @if($today->isNotEmpty())
            <div class="border-t border-gray-100 pt-4">
                <p class="mb-2 text-xs font-medium text-gray-500">Aujourd'hui</p>
                <ul class="space-y-1.5 text-sm">
                    @foreach($today as $a)
                        <li class="flex justify-between">
                            <span class="text-gray-700">Entrée {{ $a->localTime($a->check_in_at) }}</span>
                            <span class="text-gray-500">{{ $a->check_out_at ? 'Sortie '.$a->localTime($a->check_out_at) : ($a->isOpen() ? 'en cours' : $a->checkOutLabel()) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <a href="{{ route('attendance.mine') }}" class="link mt-6 text-sm">Voir mon historique</a>
</div>

<script>
    function attendanceScan({ url, action }) {
        return {
            url, action,
            loading: false, done: false, step: '', result: null,

            position() {
                return new Promise((resolve) => {
                    if (!navigator.geolocation) return resolve(null);
                    navigator.geolocation.getCurrentPosition(
                        (p) => resolve(p.coords),
                        () => resolve(null),
                        { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 },
                    );
                });
            },

            async submit() {
                this.loading = true;
                this.result = null;
                this.step = 'Localisation en cours…';
                const coords = await this.position();
                this.step = 'Enregistrement…';

                try {
                    const response = await fetch(this.url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        },
                        body: JSON.stringify({
                            action: this.action,
                            latitude: coords?.latitude ?? null,
                            longitude: coords?.longitude ?? null,
                            accuracy: coords?.accuracy ?? null,
                        }),
                    });
                    if (response.status === 419) {
                        this.result = { status: 'refused', message: 'Session expirée : rechargez la page.' };
                    } else if (response.status === 429) {
                        this.result = { status: 'refused', message: 'Trop de tentatives, patientez une minute.' };
                    } else {
                        this.result = await response.json();
                    }
                    if (this.result.status === 'done') {
                        this.done = true;
                        if (navigator.vibrate) navigator.vibrate(200);
                    }
                    if (this.result.status === 'noop') {
                        setTimeout(() => window.location.reload(), 1500);
                    }
                } catch (e) {
                    this.result = { status: 'refused', message: 'Connexion impossible. Vérifiez votre réseau et réessayez.' };
                }
                this.loading = false;
            },
        };
    }
</script>
</body>
</html>
