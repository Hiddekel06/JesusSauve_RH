<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pointage : les entrées restées ouvertes la veille passent en « sortie oubliée ».
// (C'est aussi fait automatiquement à chaque scan et à l'ouverture des écrans.)
Artisan::command('pointage:fermer-oublis', function (App\Services\Attendance\AttendanceService $service) {
    $this->info($service->closeForgotten().' pointage(s) fermé(s) en « sortie oubliée ».');
})->purpose('Ferme les pointages sans sortie des jours précédents');

Illuminate\Support\Facades\Schedule::command('pointage:fermer-oublis')->hourly();
