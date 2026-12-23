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

// Communication : rappel la veille des activités du calendrier, à l'heure choisie dans les paramètres d'envoi.
Artisan::command('communication:rappels {--force : Envoyer maintenant, quelle que soit l\'heure réglée}', function (App\Services\Communication\PtaNotifier $notifier, App\Services\Communication\CommunicationSettings $settings) {
    App\Models\AppSetting::flushCache();
    $hour = (int) $settings->get('auto.reminder_hour', 18);
    if (! $this->option('force') && (int) now(config('attendance.default_timezone'))->format('G') !== $hour) {
        return;
    }
    $this->info($notifier->remindTomorrow().' rappel(s) envoyé(s).');
})->purpose('Envoie les rappels des activités du lendemain');

Illuminate\Support\Facades\Schedule::command('communication:rappels')->hourly();

// Journal d'activité : purge des lignes plus anciennes que la durée de conservation (config/audit.php).
Illuminate\Support\Facades\Schedule::command('model:prune', ['--model' => [App\Models\AuditLog::class]])->dailyAt('03:00');
