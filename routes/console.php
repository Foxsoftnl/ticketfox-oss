<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Elke nacht: gereedgemelde meldingen na de ingestelde termijn afmelden (alle omgevingen)
Schedule::command('tickets:auto-close')->dailyAt('02:00')->withoutOverlapping();
// Verantwoord datagebruik: anonimiseren en bewaartermijnen
Schedule::command('privacy:run')->dailyAt('03:00')->withoutOverlapping();
// Kennisbeheer: lang niet bijgewerkte kennisitems markeren voor controle
Schedule::command('knowledge:review')->dailyAt('03:30')->withoutOverlapping();

// Actiebeheer: kaartdatum-gebeurtenissen (bv. "7 dagen na gereed" → mail)
Schedule::command('actions:date-events')->everyFiveMinutes()->withoutOverlapping();

// Takenreeksen: taken vooruit aanmaken (standaard een jaar, nooit dubbel)
Schedule::command('tasks:series')->dailyAt('01:30')->withoutOverlapping(30);

// Contractbeheer: automatisch verlengen en herinneringsmeldingen (nooit dubbel)
Schedule::command('contracts:run')->everyFifteenMinutes()->withoutOverlapping(10);

// Mailimport: mailboxen ophalen en omzetten in meldingen/acties
Schedule::command('mail:import')->everyMinute()->withoutOverlapping(10);

// Eigen installatie: belasting van de server meten voor de beheerpagina (Prestaties)
if (config('ticketfox.single')) {
    Schedule::command('ticketfox:metrics')->everyFiveSeconds()->withoutOverlapping(1);
}

// Eigen installatie: elke nacht een back-up (als er een back-upwachtwoord is ingesteld)
if (config('ticketfox.single') && config('ticketfox.backup_password')) {
    Schedule::command('ticketfox:backup')->dailyAt('02:30')->withoutOverlapping(120);
}
