<?php

use App\Http\Controllers\MemberController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\IntercessionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Testimonies;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::get('/members', [MemberController::class, 'index'])->name('members.index');
    Route::post('/members', [MemberController::class, 'store'])->name('members.store');
    Route::get('/members/export', [MemberController::class, 'export'])->name('members.export');
    Route::post('/members/import-preview', [MemberController::class, 'importPreview'])->name('members.import-preview');
    Route::post('/members/import-store', [MemberController::class, 'importStore'])->name('members.import-store');
    Route::get('/members/{member}', [MemberController::class, 'show'])->name('members.show');
    Route::put('/members/{member}', [MemberController::class, 'update'])->name('members.update');

    Route::get('/sites', [SiteController::class, 'index'])->name('sites.index');
    Route::post('/sites', [SiteController::class, 'store'])->name('sites.store');
    Route::get('/sites/{site}', [SiteController::class, 'show'])->name('sites.show');
    Route::put('/sites/{site}', [SiteController::class, 'update'])->name('sites.update');

    Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');

    // Module Intercession
    Route::get('/intercession/{department}', [IntercessionController::class, 'index'])->name('intercession.index');
    Route::post('/intercession/{department}', [IntercessionController::class, 'store'])->name('intercession.store');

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
