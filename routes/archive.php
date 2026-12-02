<?php

use App\Http\Controllers\ActionManagementController;
use App\Http\Controllers\ChangeTemplateController;
use App\Http\Controllers\KnowledgeController;
use App\Http\Controllers\StandardSolutionController;
use Illuminate\Support\Facades\Route;

// Gearchiveerde kaarten herstellen (binnen de tenant- en auth-middleware van routes/tenant.php)
Route::post('standaardoplossingen/{solution}/herstellen', [StandardSolutionController::class, 'restore'])->whereNumber('solution')->name('solutions.restore');
Route::post('wijzigingssjablonen/{template}/herstellen', [ChangeTemplateController::class, 'restore'])->whereNumber('template')->name('change-templates.restore');
Route::post('actiebeheer/acties/{action}/herstellen', [ActionManagementController::class, 'restoreAction'])->whereNumber('action')->name('actions.mail.restore');
Route::post('actiebeheer/gebeurtenissen/{event}/herstellen', [ActionManagementController::class, 'restoreEvent'])->whereNumber('event')->name('actions.events.restore');
Route::post('kennis/mappen/{folder}/herstellen', [KnowledgeController::class, 'restoreFolder'])->whereNumber('folder')->name('knowledge.folders.restore');
