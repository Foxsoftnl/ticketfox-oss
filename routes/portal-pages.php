<?php

use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

// Selfserviceportal: subpagina's uit de SSP-designer (binnen de portaal-middleware van routes/tenant.php)
Route::get('pagina/{tile}', [PortalController::class, 'page'])->whereNumber('tile')->name('portal.page');
// Subpagina in een ontwerp voor een organisatie of persoonsgroep
Route::get('ontwerp/{layout}/{uid}', [PortalController::class, 'designPage'])->whereNumber('layout')->where('uid', '[A-Za-z0-9]{6,32}')->name('portal.design-page');
