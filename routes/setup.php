<?php

use App\Http\Controllers\SetupController;
use App\Http\Middleware\ApplyLocale;
use App\Http\Middleware\EnsureNotInstalled;
use Illuminate\Support\Facades\Route;

/*
| Installatiewizard van een eigen installatie (TICKETFOX_SINGLE). Bestaat alleen zolang er nog geen organisatie is;
| daarna stuurt elk verzoek naar de app zelf.
*/

Route::middleware(['web', ApplyLocale::class, EnsureNotInstalled::class])->prefix('setup')->group(function () {
    Route::get('/', [SetupController::class, 'show'])->name('setup');
    Route::post('code', [SetupController::class, 'unlock'])->middleware('throttle:10,1')->name('setup.unlock');
    Route::post('/', [SetupController::class, 'store'])->middleware('throttle:10,1')->name('setup.store');
    Route::post('importeren', [SetupController::class, 'import'])->middleware('throttle:5,1')->name('setup.import');
});
