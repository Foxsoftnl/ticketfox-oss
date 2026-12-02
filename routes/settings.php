<?php

use App\Http\Controllers\Settings\PreferencesController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('settings/preferences', [PreferencesController::class, 'update'])->name('preferences.update');
    Route::post('settings/weergaven', [PreferencesController::class, 'storeViewTemplate'])->name('preferences.view-templates.store');
    Route::delete('settings/weergaven', [PreferencesController::class, 'destroyViewTemplate'])->name('preferences.view-templates.destroy');
});

Route::middleware(['auth'])->group(function () {

    // Geen extra wachtwoordbevestiging: je bent al ingelogd, en een nieuw wachtwoord vraagt toch je huidige wachtwoord
    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->name('security.edit');

    Route::delete('settings/apparaten/{device}', [SecurityController::class, 'forgetDevice'])->whereNumber('device')->name('security.devices.forget');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
