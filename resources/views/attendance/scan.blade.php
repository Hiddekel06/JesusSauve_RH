<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#065f46">
    <title>Pointage · {{ $site->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="font-sans antialiased bg-gradient-to-b from-emerald-800 to-emerald-950 min-h-screen text-gray-900">
<div class="min-h-screen flex flex-col items-center px-4 py-6"
     x-data="attendanceScan({
        url: @js(route('attendance.scan.store', $site->attendance_token)),
        action: @js($action),
     })" x-cloak>

    <div class="flex items-center gap-3 text-white mb-6">
        <div class="w-11 h-11 bg-white/10 rounded-xl flex items-center justify-center">
            <img src="{{ asset('images/LogoJS.png') }}" class="w-8 h-8 object-contain brightness-0 invert" alt="JS">
        </div>
        <div>
            <p class="text-xs uppercase tracking-widest text-emerald-200">Pointage</p>
            <p class="font-bold text-lg leading-tight">{{ $site->name }}</p>
        </div>
    </div>

    <div class="w-full max-w-sm bg-white rounded-3xl shadow-2xl p-6 space-y-5">
        <div class="text-center">
            <p class="text-sm text-gray-500">Bonjour</p>
            <p class="text-xl font-bold">{{ $user->full_name }}</p>
            <p class="text-sm text-gray-500 mt-1">{{ now($site->tz())->locale('fr')->isoFormat('dddd D MMMM YYYY') }}</p>
        </div>

        @if(! $canScan)
            <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-2xl p-4 text-sm text-center">
                Vous n'êtes rattaché à aucun département de ce site : le pointage n'est pas possible.
                Demandez à votre responsable de vous ajouter à votre département.
            </div>
        @else
            {{-- État actuel --}}
            <div class="rounded-2xl p-4 text-center" :class="action === 'out' ? 'bg-emerald-50' : 'bg-gray-50'">
                <template x-if="action === 'out'">
                    <p class="text-emerald-800 font-semibold">
                        Vous êtes présent
                        @if($open && $open->site_id === $site->id)
                            depuis {{ $open->localTime($open->check_in_at) }}
                        @endif
                    </p>
                </template>
                <template x-if="action === 'in'">
                    <p class="text-gray-700 font-semibold">Vous n'avez pas encore pointé votre entrée</p>
                </template>
            </div>

            {{-- Résultat --}}
            <div x-show="result" x-transition class="rounded-2xl p-4 text-center"
                 :class="result?.status === 'refused' ? 'bg-red-50 border border-red-200 text-red-700' : 'bg-emerald-50 border border-emerald-200 text-emerald-800'">
                <div class="flex justify-center mb-2">
                    <svg x-show="result?.status !== 'refused'" class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <svg x-show="result?.status === 'refused'" class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <p class="font-semibold" x-text="result?.message"></p>
            </div>

            <div x-show="!window.isSecureContext" class="bg-amber-50 border border-amber-200 text-amber-800 rounded-2xl p-3 text-xs text-center">
                La localisation ne fonctionne qu'en connexion sécurisée (https). Prévenez l'administrateur.
            </div>

            {{-- Bouton principal --}}
            <button type="button" @click="submit()" :disabled="loading || done"
                    class="w-full py-5 rounded-2xl text-lg font-bold text-white shadow-lg transition-all disabled:opacity-60 active:scale-[0.98]"
                    :class="action === 'out' ? 'bg-amber-500 hover:bg-amber-600' : 'bg-emerald-600 hover:bg-emerald-700'">
                <span x-show="!loading && !done" x-text="action === 'out' ? 'Pointer ma sortie' : 'Pointer mon entrée'"></span>
                <span x-show="loading" x-text="step"></span>
                <span x-show="done && !loading">C'est enregistré ✓</span>
            </button>

            <p class="text-xs text-gray-400 text-center">
                Votre position est vérifiée au moment du pointage uniquement : vous devez être sur le site.
            </p>
        @endif

        @if($today->isNotEmpty())
            <div class="border-t border-gray-100 pt-4">
                <p class="text-xs font-bold uppercase tracking-widest text-gray-400 mb-2">Aujourd'hui</p>
                <ul class="space-y-1 text-sm">
                    @foreach($today as $a)
                        <li class="flex justify-between">
                            <span>Entrée {{ $a->localTime($a->check_in_at) }}</span>
                            <span class="text-gray-500">{{ $a->check_out_at ? 'Sortie '.$a->localTime($a->check_out_at) : ($a->isOpen() ? 'en cours' : $a->checkOutLabel()) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <a href="{{ route('attendance.mine') }}" class="mt-6 text-emerald-100 text-sm font-semibold underline underline-offset-4">Voir mon historique</a>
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
