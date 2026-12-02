<?php

use App\Http\Controllers\MobileController;
use App\Http\Middleware\MobileEnabled;
use Illuminate\Support\Facades\Route;

/*
 * TicketFox Mobiel (/m): app voor behandelaars op locatie. Meldingen en assets; opslaan van meldingen, bijlagen
 * en toewijzingen gaat via de gewone endpoints (dezelfde rechten en regels als de werkplek).
 * Binnen de auth-groep van routes/tenant.php (met MobileDeviceLock).
 */
Route::prefix('m')->middleware(MobileEnabled::class)->group(function () {
    Route::get('/', [MobileController::class, 'index'])->name('mobile.index');
    Route::post('weergaven', [MobileController::class, 'saveFilter'])->name('mobile.filters.save');
    Route::delete('weergaven/{id}', [MobileController::class, 'deleteFilter'])->where('id', '[a-z0-9]{1,20}')->name('mobile.filters.delete');
    Route::get('zoeken', [MobileController::class, 'search'])->name('mobile.search');
    Route::get('zoeken/resultaten', [MobileController::class, 'searchResults'])->middleware('throttle:240,1')->name('mobile.search.results');
    Route::get('meldingen/nieuw', [MobileController::class, 'create'])->name('mobile.tickets.create');
    Route::post('meldingen', [MobileController::class, 'store'])->name('mobile.tickets.store');
    Route::get('meldingen/{ticket}', [MobileController::class, 'show'])->whereNumber('ticket')->name('mobile.tickets.show');
    Route::post('meldingen/{ticket}/snel', [MobileController::class, 'quick'])->whereNumber('ticket')->name('mobile.tickets.quick');
    Route::get('meldingen/{ticket}/mail', [MobileController::class, 'mail'])->whereNumber('ticket')->name('mobile.tickets.mail');
    Route::get('taken/{task}', [MobileController::class, 'task'])->whereNumber('task')->name('mobile.tasks.show');
    Route::post('taken/{task}', [MobileController::class, 'saveTask'])->whereNumber('task')->name('mobile.tasks.save');
    Route::get('personen/{person}', [MobileController::class, 'person'])->whereNumber('person')->name('mobile.persons.show');
    Route::get('assets', [MobileController::class, 'assets'])->name('mobile.assets');
    Route::get('assets/nieuw', [MobileController::class, 'createAsset'])->name('mobile.assets.create');
    Route::post('assets', [MobileController::class, 'storeAsset'])->name('mobile.assets.store');
    Route::get('assets/{asset}', [MobileController::class, 'asset'])->whereNumber('asset')->name('mobile.assets.show');
    Route::get('scan', [MobileController::class, 'scan'])->middleware('throttle:120,1')->name('mobile.scan');
    Route::get('notificaties', [MobileController::class, 'notifications'])->name('mobile.notifications');
    Route::get('meer', [MobileController::class, 'more'])->name('mobile.more');
    Route::get('planbord', [MobileController::class, 'planning'])->name('mobile.planning');
    // Pushmeldingen op deze telefoon
    Route::get('push', [MobileController::class, 'pushState'])->name('mobile.push');
    Route::post('push', [MobileController::class, 'pushSubscribe'])->middleware('throttle:30,1')->name('mobile.push.subscribe');
    Route::delete('push', [MobileController::class, 'pushUnsubscribe'])->name('mobile.push.unsubscribe');
    Route::put('push/instellingen', [MobileController::class, 'pushSettings'])->name('mobile.push.settings');
    Route::post('push/test', [MobileController::class, 'pushTest'])->middleware('throttle:6,1')->name('mobile.push.test');

    // Eigen of gedeeld apparaat, pincode (MobileDeviceLock laat deze routes door)
    Route::get('apparaat', [MobileController::class, 'device'])->name('mobile.device');
    Route::post('apparaat', [MobileController::class, 'storeDevice'])->middleware('throttle:20,1')->name('mobile.device.store');
    Route::post('apparaat/vergeten', [MobileController::class, 'forgetDevice'])->name('mobile.device.forget');
    Route::get('ontgrendelen', [MobileController::class, 'unlock'])->name('mobile.unlock');
    Route::post('vergrendelen', [MobileController::class, 'lock'])->name('mobile.unlock.lock');
    Route::post('ontgrendelen', [MobileController::class, 'storeUnlock'])->middleware('throttle:20,1')->name('mobile.unlock.store');
});
Route::get('start', [MobileController::class, 'start'])->name('mobile.start');
Route::get('weergave/{view}', [MobileController::class, 'view'])->whereIn('view', ['mobiel', 'desktop'])->name('mobile.view');
