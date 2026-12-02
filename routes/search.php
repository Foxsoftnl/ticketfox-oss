<?php

use App\Http\Controllers\CardSearchController;
use App\Http\Controllers\TicketSearchController;
use Illuminate\Support\Facades\Route;

// "Melding zoeken" in de zoekbalk (binnen de tenant- en auth-middleware van routes/tenant.php)
Route::get('zoeken/meldingen', TicketSearchController::class)->middleware('throttle:120,1')->name('search.tickets');
// Uitgebreid zoeken (formulier) en Zoekresultaten (meldingenoverzicht met de treffers)
Route::get('meldingen/zoeken', [TicketSearchController::class, 'advanced'])->name('search.tickets.advanced');
Route::get('meldingen/zoekresultaten', [TicketSearchController::class, 'results'])->name('search.tickets.results');
// Wijziging zoeken / Probleem zoeken in de zoekbalk
Route::get('zoeken/kaarten/{kind}', CardSearchController::class)->whereIn('kind', ['wijzigingen', 'problemen'])->middleware('throttle:120,1')->name('search.cards');
// Uitgebreid zoeken voor alle kaartsoorten (meldingen met zoekvelden; de rest opent het overzicht met de zoektekst)
Route::get('zoeken/uitgebreid', [TicketSearchController::class, 'advanced'])->name('search.advanced');
Route::get('zoeken/uitgebreid/{kind}/resultaten', [TicketSearchController::class, 'advancedResults'])
    ->whereIn('kind', ['wijzigingen', 'problemen', 'assets', 'kennis', 'personen', 'organisaties', 'vestigingen', 'behandelaars', 'leveranciers'])->name('search.advanced.results');
