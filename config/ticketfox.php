<?php

return [
    /*
     * Hoofddomein. Omgevingen: <slug>.<domain>.
     */
    'domain' => env('TICKETFOX_DOMAIN', 'ticketfox.localhost'),

    /*
     * Eigen installatie met één organisatie (zelf hosten): elk adres hoort bij die ene organisatie, geen subdomeinen.
     * Uit (standaard) = meerdere omgevingen op <naam>.<domain> (TicketFox Cloud, ontwikkelen).
     */
    'single' => (bool) env('TICKETFOX_SINGLE', false),

    /*
     * Poorten van een eigen installatie (binnen de container; Caddy of een proxy zet ze naar buiten door):
     * productie, acceptatie en de beheerpagina. De app kiest op de poort waarop het verzoek binnenkomt.
     */
    'ports' => [
        'production' => (int) env('TICKETFOX_PORT_PRODUCTION', 8080),
        'acceptance' => (int) env('TICKETFOX_PORT_ACCEPTANCE', 8081),
        'manager' => (int) env('TICKETFOX_PORT_MANAGER', 9090),
    ],
    // Adressen zoals de buitenwereld ze ziet (links in mails van de acceptatieomgeving, knoppen op de beheerpagina)
    'acceptance_url' => env('TICKETFOX_ACCEPTANCE_URL'),
    'manager_url' => env('TICKETFOX_MANAGER_URL'),
    // Wachtwoord van de beheerpagina (bcrypt-hash, gemaakt door de installer)
    'manager_password' => env('TICKETFOX_MANAGER_PASSWORD'),
    // Back-ups: wachtwoord waarmee ze versleuteld worden, en hoeveel dagen ze bewaard blijven
    'backup_password' => env('TICKETFOX_BACKUP_PASSWORD'),
    'backup_keep_days' => (int) env('TICKETFOX_BACKUP_KEEP_DAYS', 14),

    // Waar de beheerpagina naar nieuwe versies kijkt (GitHub-releases van de publieke repo)
    'releases_url' => env('TICKETFOX_RELEASES_URL', 'https://api.github.com/repos/Foxsoftnl/ticketfox-oss/releases/latest'),

    // Eenmalige code voor de installatiewizard (/setup), getoond door de installer
    'setup_code' => env('TICKETFOX_SETUP_CODE'),

    /*
     * Versie (Help → Over TicketFox). De build (commit en datum) komt uit git of TICKETFOX_BUILD.
     */
    'version' => env('TICKETFOX_VERSION', '2026.11'),

    /*
     * Fout melden bij de leverancier: de knop "Melden bij …" op de foutpagina opent hier een nieuwe melding
     * (selfserviceportal), vooraf ingevuld met de foutgegevens. Leeg = geen knop (standaard bij een eigen installatie).
     */
    'report_url' => env('TICKETFOX_REPORT_URL'),
    'report_name' => env('TICKETFOX_REPORT_NAME'),
    // Waar het bugformulier staat (tekst op de foutpagina) en welk veld de foutgegevens krijgt
    'report_where' => env('TICKETFOX_REPORT_WHERE'),
    'report_field' => env('TICKETFOX_REPORT_FIELD', 'foutgegevens'),

    /*
     * Naam van wie de standaard-mailserver van deze installatie beheert (bv. de hostingpartij). Leeg = "deze installatie".
     */
    'mail_provider_name' => env('TICKETFOX_MAIL_PROVIDER_NAME'),
    // Overige velden die de knop vooraf invult (veldsleutel => waarde), zodat het veld Foutgegevens zichtbaar is
    'report_extra' => ['heeftcode' => 'Ja'],
];
