<?php

use App\Http\Controllers\PortalDesignerController;
use App\Http\Controllers\PortalServiceController;
use Illuminate\Support\Facades\Route;

// Selfserviceportal-diensten: herstellen en verwijderen (binnen de tenant- en auth-middleware van routes/tenant.php)
Route::post('portaaldiensten/{service}/herstellen', [PortalServiceController::class, 'restore'])->whereNumber('service')->name('portal-services.restore');
Route::delete('portaaldiensten/{service}', [PortalServiceController::class, 'destroy'])->whereNumber('service')->name('portal-services.destroy');

// SSP-designer: tegels van de startpagina en subpagina's
Route::get('portaaldesigner', [PortalDesignerController::class, 'index'])->name('portal-designer');
// Indelingen: concept in één keer opslaan, nieuwe indeling (kopie), live zetten, verwijderen
Route::post('portaaldesigner/indelingen', [PortalDesignerController::class, 'create'])->name('portal-designer.create');
Route::put('portaaldesigner/indelingen/{layout}', [PortalDesignerController::class, 'save'])->whereNumber('layout')->name('portal-designer.save');
Route::post('portaaldesigner/indelingen/{layout}/live', [PortalDesignerController::class, 'publish'])->whereNumber('layout')->name('portal-designer.publish');
Route::delete('portaaldesigner/indelingen/{layout}', [PortalDesignerController::class, 'destroy'])->whereNumber('layout')->name('portal-designer.destroy');
Route::post('portaaldesigner/afbeeldingen', [PortalDesignerController::class, 'upload'])->middleware('throttle:60,1')->name('portal-designer.upload');
