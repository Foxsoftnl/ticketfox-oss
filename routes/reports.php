<?php

use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

// Rapportages (binnen de tenant- en auth-middleware van routes/tenant.php)
Route::get('rapportages', [ReportController::class, 'index'])->name('reports.index');
Route::get('rapportages/nieuw', [ReportController::class, 'create'])->name('reports.create');
Route::get('rapportages/standaard/{key}', [ReportController::class, 'standard'])->where('key', '[a-z0-9-]+')->name('reports.standard');
Route::post('rapportages/uitvoeren', [ReportController::class, 'run'])->name('reports.run');
Route::get('rapportages/opties', [ReportController::class, 'options'])->name('reports.options');
Route::get('rapportages/details', [ReportController::class, 'details'])->name('reports.details');
Route::get('rapportages/exporteren', [ReportController::class, 'export'])->name('reports.export');
Route::post('rapportages', [ReportController::class, 'store'])->name('reports.store');
Route::get('rapportages/{report}', [ReportController::class, 'show'])->whereNumber('report')->name('reports.show');
Route::put('rapportages/{report}', [ReportController::class, 'update'])->whereNumber('report')->name('reports.update');
Route::delete('rapportages/{report}', [ReportController::class, 'destroy'])->whereNumber('report')->name('reports.destroy');
