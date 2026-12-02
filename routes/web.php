<?php

/*
| Centrale routes (buiten een omgeving). De app zelf staat in routes/tenant.php.
| TicketFox Cloud voegt hier de website en het beheerportaal aan toe (zie cloud/routes).
*/

// Eigen installatie: installatiewizard zolang er nog geen organisatie is
if (config('ticketfox.single')) {
    require __DIR__.'/setup.php';
    // Beheerpagina (eigen poort)
    require __DIR__.'/manager.php';
}
