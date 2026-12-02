<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QR code invalide</title>
    @vite(['resources/css/app.css'])
</head>
<body class="font-sans antialiased bg-gradient-to-b from-emerald-800 to-emerald-950 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-sm bg-white rounded-3xl shadow-2xl p-6 text-center space-y-3">
        <p class="text-4xl">⚠️</p>
        <h1 class="text-xl font-bold text-gray-900">QR code invalide</h1>
        <p class="text-sm text-gray-600">Ce QR code n'est plus valable (il a peut-être été remplacé). Scannez l'affiche officielle à l'entrée du site ou prévenez votre responsable.</p>
        <a href="{{ route('attendance.mine') }}" class="inline-block mt-2 px-4 py-2 bg-emerald-600 text-white rounded-xl text-sm font-semibold">Mon pointage</a>
    </div>
</body>
</html>
