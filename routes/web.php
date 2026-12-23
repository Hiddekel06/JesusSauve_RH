<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\IntercessionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\Attendance\MyAttendanceController;
use App\Http\Controllers\Attendance\ScanController;
use App\Http\Controllers\Attendance\SiteSettingsController;
use App\Http\Controllers\Attendance\TeamAttendanceController;
use App\Http\Controllers\Communication;
use App\Http\Controllers\Pta;
use App\Http\Controllers\Testimonies;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Membres : chaque action demande sa permission ; le périmètre du rôle limite les fiches visibles.
    Route::get('/members', [MemberController::class, 'index'])->middleware('permission:members.view')->name('members.index');
    Route::post('/members', [MemberController::class, 'store'])->middleware('permission:members.create')->name('members.store');
    Route::get('/members/export', [MemberController::class, 'export'])->middleware('permission:members.export')->name('members.export');
    Route::get('/members/import-template', [MemberController::class, 'importTemplate'])->middleware('permission:members.import')->name('members.import-template');
    Route::post('/members/import-preview', [MemberController::class, 'importPreview'])->middleware('permission:members.import')->name('members.import-preview');
    Route::post('/members/import-store', [MemberController::class, 'importStore'])->middleware('permission:members.import')->name('members.import-store');
    Route::get('/members/{member}', [MemberController::class, 'show'])->middleware('permission:members.view')->name('members.show');
    Route::put('/members/{member}', [MemberController::class, 'update'])->middleware('permission:members.edit')->name('members.update');

    Route::get('/sites', [SiteController::class, 'index'])->middleware('permission:sites.view')->name('sites.index');
    Route::post('/sites', [SiteController::class, 'store'])->middleware('permission:sites.manage')->name('sites.store');
    Route::get('/sites/{site}', [SiteController::class, 'show'])->middleware('permission:sites.view')->name('sites.show');
    Route::put('/sites/{site}', [SiteController::class, 'update'])->middleware('permission:sites.manage')->name('sites.update');

    Route::post('/departments', [DepartmentController::class, 'store'])->middleware('permission:departments.manage')->name('departments.store');

    // Rôles et permissions : super admin uniquement.
    Route::middleware('can:roles.manage')->prefix('roles')->name('roles.')->group(function () {
        Route::get('/', [RoleController::class, 'index'])->name('index');
        Route::get('/nouveau', [RoleController::class, 'create'])->name('create');
        Route::post('/', [RoleController::class, 'store'])->name('store');
        Route::get('/{role}', [RoleController::class, 'edit'])->name('edit');
        Route::put('/{role}', [RoleController::class, 'update'])->name('update');
        Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
    });

    // Journal d'activité (connexions, refus, actions sensibles).
    Route::middleware('can:audit.view')->group(function () {
        Route::get('/journal', [AuditController::class, 'index'])->name('audit.index');
        Route::get('/journal/export', [AuditController::class, 'export'])->name('audit.export');
    });

    // Module Intercession
    Route::get('/intercession/{department}', [IntercessionController::class, 'index'])->name('intercession.index');
    Route::post('/intercession/{department}', [IntercessionController::class, 'store'])->name('intercession.store');

    // Module Pointage
    Route::prefix('pointage')->name('attendance.')->group(function () {
        Route::get('/', [MyAttendanceController::class, 'index'])->name('mine');
        Route::get('/scan/{token}', [ScanController::class, 'show'])->name('scan');
        Route::post('/scan/{token}', [ScanController::class, 'store'])->middleware('throttle:20,1')->name('scan.store');

        Route::get('/equipe', [TeamAttendanceController::class, 'today'])->name('team');
        Route::get('/historique', [TeamAttendanceController::class, 'history'])->name('history');
        Route::get('/ouvriers/{worker}', [TeamAttendanceController::class, 'worker'])->name('worker');
        Route::get('/refus', [TeamAttendanceController::class, 'attempts'])->name('attempts');
        Route::get('/export', [TeamAttendanceController::class, 'export'])->name('export');
        Route::post('/manuel', [TeamAttendanceController::class, 'store'])->name('store');
        Route::patch('/pointages/{attendance}', [TeamAttendanceController::class, 'update'])->name('update');

        Route::get('/sites', [SiteSettingsController::class, 'index'])->name('sites');
        Route::get('/sites/{site}', [SiteSettingsController::class, 'edit'])->name('sites.edit');
        Route::put('/sites/{site}', [SiteSettingsController::class, 'update'])->name('sites.update');
        Route::post('/sites/{site}/qr', [SiteSettingsController::class, 'regenerate'])->name('sites.regenerate');
        Route::get('/sites/{site}/affiche', [SiteSettingsController::class, 'poster'])->name('sites.poster');
        Route::post('/sites/{site}/horaires', [SiteSettingsController::class, 'storeSchedule'])->name('schedules.store');
        Route::put('/horaires/{schedule}', [SiteSettingsController::class, 'updateSchedule'])->name('schedules.update');
        Route::delete('/horaires/{schedule}', [SiteSettingsController::class, 'destroySchedule'])->name('schedules.destroy');
    });
    // Module PTA (Plan de Travail Annuel) : calendrier visible par tous, modifications selon les permissions.
    Route::prefix('pta')->name('pta.')->group(function () {
        Route::get('/', [Pta\CalendarController::class, 'index'])->name('calendar');
        Route::get('/evenements', [Pta\CalendarController::class, 'events'])->name('events');
        Route::get('/suivi', Pta\TrackingController::class)->name('tracking');
        Route::post('/activites', [Pta\CalendarController::class, 'store'])->middleware('permission:pta.manage')->name('store');
        Route::put('/activites/{activity}', [Pta\CalendarController::class, 'update'])->name('update');
        Route::delete('/activites/{activity}', [Pta\CalendarController::class, 'destroy'])->name('destroy');
        Route::patch('/activites/{activity}/deplacer', [Pta\CalendarController::class, 'move'])->name('move');
        Route::patch('/activites/{activity}/statut', [Pta\CalendarController::class, 'status'])->name('status');
        Route::patch('/statuts', [Pta\CalendarController::class, 'bulkStatus'])->middleware('permission:pta.manage')->name('status.bulk');
        Route::post('/activites/{activity}/pieces-jointes', [Pta\AttachmentController::class, 'store'])->name('attachments.store');
        Route::get('/pieces-jointes/{attachment}', [Pta\AttachmentController::class, 'show'])->name('attachments.show');
        Route::delete('/pieces-jointes/{attachment}', [Pta\AttachmentController::class, 'destroy'])->name('attachments.destroy');

        Route::middleware('permission:pta.categories')->group(function () {
            Route::get('/categories', [Pta\CategoryController::class, 'index'])->name('categories.index');
            Route::post('/categories', [Pta\CategoryController::class, 'store'])->name('categories.store');
            Route::put('/categories/{category}', [Pta\CategoryController::class, 'update'])->name('categories.update');
            Route::delete('/categories/{category}', [Pta\CategoryController::class, 'destroy'])->name('categories.destroy');
        });
    });

    // Communication : messages (notification push + SMS / email au choix), boîte de notifications, abonnements push.
    Route::prefix('communication')->name('communication.')->group(function () {
        Route::middleware('permission:communications.send')->group(function () {
            Route::get('/', [Communication\MessageController::class, 'index'])->name('index');
            Route::get('/nouveau', [Communication\MessageController::class, 'create'])->name('create');
            Route::get('/apercu', [Communication\MessageController::class, 'preview'])->name('preview');
            Route::get('/personnes', [Communication\MessageController::class, 'people'])->name('people');
            Route::post('/', [Communication\MessageController::class, 'store'])->name('store');
            Route::get('/messages/{message}', [Communication\MessageController::class, 'show'])->name('show');
        });
        Route::middleware('can:roles.manage')->group(function () {
            Route::get('/parametres', [Communication\SettingsController::class, 'edit'])->name('settings');
            Route::put('/parametres', [Communication\SettingsController::class, 'update'])->name('settings.update');
            Route::post('/parametres/test-email', [Communication\SettingsController::class, 'testEmail'])->name('settings.test-email');
            Route::post('/parametres/test-sms', [Communication\SettingsController::class, 'testSms'])->name('settings.test-sms');
        });
    });
    Route::get('/notifications', [Communication\NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{message}', [Communication\NotificationController::class, 'show'])->name('notifications.show');
    Route::post('/notifications/tout-lu', [Communication\NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/push/abonnements', [Communication\PushSubscriptionController::class, 'store'])->name('push.subscribe');
    Route::delete('/push/abonnements', [Communication\PushSubscriptionController::class, 'destroy'])->name('push.unsubscribe');

    // Module Témoignages (département Médias) : réservé aux membres du département.
    Route::prefix('temoignages/{department}')
        ->name('testimonies.')
        ->middleware('can:testimonies.access,department')
        ->group(function () {
            Route::get('/', Testimonies\DashboardController::class)->name('dashboard');

            Route::get('/liste', [Testimonies\TestimonyController::class, 'index'])->name('index');
            Route::get('/nouveau', [Testimonies\TestimonyController::class, 'create'])->name('create');
            Route::post('/liste', [Testimonies\TestimonyController::class, 'store'])->name('store');
            Route::scopeBindings()->group(function () {
                Route::get('/t/{testimony}', [Testimonies\TestimonyController::class, 'show'])->name('show');
                Route::put('/t/{testimony}', [Testimonies\TestimonyController::class, 'update'])->name('update');
                Route::patch('/t/{testimony}/statut', [Testimonies\TestimonyController::class, 'updateStatus'])->name('status');
                Route::delete('/t/{testimony}', [Testimonies\TestimonyController::class, 'destroy'])->name('destroy');
                Route::post('/t/{testimony}/audios', [Testimonies\AudioController::class, 'store'])->name('audios.store');

                Route::get('/imports/{whatsappImport}', [Testimonies\ImportController::class, 'show'])->name('imports.show');
                Route::get('/imports/{whatsappImport}/statut', [Testimonies\ImportController::class, 'status'])->name('imports.status');
            });

            Route::get('/imports', [Testimonies\ImportController::class, 'index'])->name('imports.index');
            Route::post('/imports', [Testimonies\ImportController::class, 'store'])->name('imports.store');

            Route::get('/tri', [Testimonies\TriageController::class, 'index'])->name('triage.index');
            Route::post('/tri/temoignage', [Testimonies\TriageController::class, 'createTestimony'])->name('triage.create');
            Route::post('/tri/ignorer', [Testimonies\TriageController::class, 'ignore'])->name('triage.ignore');
            Route::post('/tri/ignorer-non-suggeres', [Testimonies\TriageController::class, 'ignoreNonCandidates'])->name('triage.ignore-rest');
            Route::post('/tri/restaurer', [Testimonies\TriageController::class, 'restore'])->name('triage.restore');
            Route::get('/messages/{message}/media', [Testimonies\TriageController::class, 'media'])->name('messages.media');

            Route::get('/audios/{audio}', [Testimonies\AudioController::class, 'stream'])->name('audios.stream');
            Route::post('/audios/{audio}/transcrire', [Testimonies\AudioController::class, 'transcribe'])->name('audios.transcribe');

            Route::get('/exports/excel', [Testimonies\ExportController::class, 'excel'])->name('exports.excel');
            Route::get('/exports/pdf', [Testimonies\ExportController::class, 'pdf'])->name('exports.pdf');
            Route::get('/exports/audios', [Testimonies\ExportController::class, 'audios'])->name('exports.audios');

            Route::get('/parametres', [Testimonies\SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('/parametres', [Testimonies\SettingsController::class, 'update'])->name('settings.update');
            Route::post('/parametres/categories', [Testimonies\SettingsController::class, 'storeCategory'])->name('categories.store');
            Route::put('/parametres/categories/{category}', [Testimonies\SettingsController::class, 'updateCategory'])->name('categories.update');
            Route::delete('/parametres/categories/{category}', [Testimonies\SettingsController::class, 'destroyCategory'])->name('categories.destroy');
        });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
