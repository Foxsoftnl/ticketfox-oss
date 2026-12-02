<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\LoginAttemptsController;
use Illuminate\Support\Facades\Route;

// Accounts (binnen de tenant- en auth-middleware van routes/tenant.php)
Route::post('personen/{person}/inlogpogingen-resetten', [LoginAttemptsController::class, 'person'])->whereNumber('person')->name('persons.login-attempts.reset');
Route::post('behandelaars/{user}/inlogpogingen-resetten', [LoginAttemptsController::class, 'operator'])->whereNumber('user')->name('operators.login-attempts.reset');
Route::post('behandelaars/{user}/tweestapsverificatie-resetten', [LoginAttemptsController::class, 'twoFactor'])->whereNumber('user')->name('operators.two-factor.reset');

// Help → Over TicketFox
Route::get('over-ticketfox', AboutController::class)->name('about');
