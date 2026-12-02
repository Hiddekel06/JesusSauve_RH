<?php

use App\Http\Controllers\MemberController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\IntercessionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Attendance\MyAttendanceController;
use App\Http\Controllers\Attendance\ScanController;
use App\Http\Controllers\Attendance\SiteSettingsController;
use App\Http\Controllers\Attendance\TeamAttendanceController;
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
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
