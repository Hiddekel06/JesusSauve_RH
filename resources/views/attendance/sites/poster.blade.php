<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Affiche pointage · {{ $site->name }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4; margin: 12mm; }
        @media print { .no-print { display: none; } body { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
        .qr svg { width: 100%; height: auto; }
    </style>
</head>
<body class="font-sans bg-white text-gray-900">
    <div class="no-print text-center py-4 bg-gray-50 border-b">
        <button onclick="window.print()" class="px-5 py-2 bg-emerald-600 text-white rounded-xl font-semibold">Imprimer</button>
    </div>

    <div class="max-w-2xl mx-auto text-center px-6 py-10">
        <img src="{{ asset('images/LogoJS.png') }}" class="w-20 h-20 mx-auto object-contain" alt="Jésus Sauve">
        <p class="mt-4 text-sm uppercase tracking-[0.3em] text-emerald-700 font-bold">Pointage des ouvriers</p>
        <h1 class="text-4xl font-black mt-2">{{ $site->name }}</h1>

        <div class="qr mx-auto mt-8 w-[420px] max-w-full border-8 border-emerald-700 rounded-3xl p-4">{!! $qr !!}</div>

        <ol class="mt-8 text-left inline-block text-lg space-y-2">
            <li><strong>1.</strong> Ouvrez l'appareil photo de votre téléphone et visez ce code.</li>
            <li><strong>2.</strong> Touchez le lien, connectez-vous si besoin.</li>
            <li><strong>3.</strong> Autorisez la localisation et appuyez sur <strong>Pointer</strong>.</li>
        </ol>
        <p class="mt-6 text-gray-500">À l'arrivée <strong>et</strong> au départ. Le pointage n'est possible que sur place.</p>
    </div>
</body>
</html>
