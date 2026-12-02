<?php

use App\Console\Commands\MetricsCommand;
use App\Http\Controllers\ManagerController;
use App\Http\Middleware\ApplyLocale;
use App\Http\Middleware\ManagerAccess;
use App\Support\SystemInfo;
use Illuminate\Support\Facades\Route;

/*
| Beheerpagina van een eigen installatie (alleen op de beheerpoort, zie config ticketfox.ports.manager).
*/

Route::middleware(['web', ApplyLocale::class])->prefix('beheer')->name('manager.')->group(function () {
    Route::middleware(ManagerAccess::class.':guest')->group(function () {
        Route::get('inloggen', [ManagerController::class, 'login'])->name('login');
        Route::post('inloggen', [ManagerController::class, 'authenticate'])->middleware('throttle:5,1')->name('authenticate');
    });
    Route::middleware(ManagerAccess::class)->group(function () {
        Route::get('/', [ManagerController::class, 'index'])->name('index');
        Route::get('prestaties', fn () => response()->json(SystemInfo::live() + ['at' => now()->getTimestamp()]))->name('performance');
        Route::get('prestaties/geschiedenis', fn () => response()->json(MetricsCommand::history(10)))->name('performance.history');
        Route::post('uitloggen', [ManagerController::class, 'logout'])->name('logout');
        Route::post('taak', [ManagerController::class, 'task'])->middleware('throttle:10,1')->name('task');
        Route::post('updates/controleren', [ManagerController::class, 'checkUpdates'])->middleware('throttle:10,1')->name('updates.check');
        Route::post('updates', [ManagerController::class, 'update'])->middleware('throttle:5,1')->name('update');
        Route::get('back-ups/{backup}', [ManagerController::class, 'download'])->name('backups.download');
        Route::delete('back-ups/{backup}', [ManagerController::class, 'deleteBackup'])->name('backups.delete');
    });
});
