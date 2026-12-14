<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Affiche pointage · {{ $site->name }}</title>
    @include('partials.favicons')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4; margin: 12mm; }
        @media print { .no-print { display: none; } body { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
        .qr svg { width: 100%; height: auto; }
    </style>
</head>
<body class="bg-white font-sans text-gray-900">
    <div class="no-print flex justify-center border-b border-gray-200 bg-gray-50 py-3">
        <button onclick="window.print()" class="btn-primary">Imprimer</button>
    </div>

    <div class="mx-auto max-w-2xl px-6 py-10 text-center">
        <img src="{{ asset('images/LogoJS.png') }}" class="mx-auto h-16 w-16 object-contain" alt="Jésus Sauve">
        <p class="mt-5 text-sm font-medium uppercase tracking-[0.25em] text-gray-500">Pointage des ouvriers</p>
        <h1 class="mt-2 text-4xl font-bold tracking-tight">{{ $site->name }}</h1>
        <div class="mx-auto mt-4 h-1 w-16 rounded-full bg-brand-600"></div>

        <div class="qr mx-auto mt-8 w-[420px] max-w-full rounded-2xl border-2 border-gray-900 p-5">{!! $qr !!}</div>

        <ol class="mt-8 inline-block space-y-3 text-left text-lg">
            <li class="flex gap-3"><span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-gray-900 text-sm font-semibold text-white">1</span>Ouvrez l'appareil photo de votre téléphone et visez ce code.</li>
            <li class="flex gap-3"><span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-gray-900 text-sm font-semibold text-white">2</span>Touchez le lien, connectez-vous si besoin.</li>
            <li class="flex gap-3"><span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-gray-900 text-sm font-semibold text-white">3</span><span>Autorisez la localisation et appuyez sur <strong>Pointer</strong>.</span></li>
        </ol>
        <p class="mt-8 text-gray-500">À l'arrivée <strong class="text-gray-900">et</strong> au départ. Le pointage n'est possible que sur place.</p>
    </div>
</body>
</html>
