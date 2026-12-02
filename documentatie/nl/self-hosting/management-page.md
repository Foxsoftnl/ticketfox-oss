---
title: "Beheerpagina"
description: "De beheerpagina van een zelf gehoste installatie: status en prestaties, updates, back-ups, de acceptatieomgeving en het logboek."
---

# Beheerpagina

Elke zelf gehoste installatie heeft een eigen beheerpagina. Die is bedoeld voor de beheerder van de server, niet voor behandelaars: je installeert er updates, maakt en herstelt back-ups, beheert een acceptatieomgeving en houdt de installatie in de gaten.

## De beheerpagina openen

De beheerpagina heeft een eigen adres en een eigen wachtwoord.

| | Met de ingebouwde HTTPS | Eigen proxy of test |
| --- | --- | --- |
| TicketFox (productie) | `https://<domein>` | `http://<server>:8080` |
| Acceptatieomgeving | `https://<domein>:8443` | `http://<server>:8081` |
| Beheerpagina | `https://<domein>:9443` | `http://<server>:9090` |

1. Open het adres van de beheerpagina. Je ziet **TicketFox-beheer**.
2. Vul het **Wachtwoord** in en klik op **Inloggen**.

Het wachtwoord toonde het installatiescript aan het eind van de installatie. Het staat ook in `/opt/ticketfox/.env`, als `TICKETFOX_MANAGER_PASSWORD`.

## Status

Het tabblad **Status** laat zien hoe het met de installatie gaat.

- **Prestaties** – live cijfers van TicketFox, elke twee seconden ververst, met een grafiek van de laatste twee minuten: **Processor**, **Geheugen**, **Schijf** en **Netwerk (TicketFox)**.
- **Omgevingen** – productie en, als die er is, de acceptatieomgeving, elk met de poort.
- **Server**, **Database**, **Wachtrij** en **Update-hulpje** – of ze draaien, en bij de wachtrij hoeveel taken er wachten of zijn mislukt.
- **Containers** – de Docker-containers van TicketFox en hun toestand.

## Updates

Op het tabblad **Updates** zie je de geïnstalleerde versie naast de **Nieuwste versie** op GitHub, met de wijzigingen in de nieuwe versie. Klik op **Controleren op updates** om opnieuw te kijken.

Een nieuwe versie installeren:

1. Maak eerst een back-up, zie hieronder.
2. Klik op **Nu installeren** en bevestig.

Het update-hulpje haalt de nieuwe versie op, herstart TicketFox en werkt de database bij. Tijdens het bijwerken is TicketFox even niet bereikbaar. Het logboek van de update staat op hetzelfde tabblad. Zie ook [Bijwerken](/nl/self-hosting/updating).

## Back-ups

TicketFox maakt elke nacht om 02:30 automatisch een back-up van productie. Een back-up is volledig – de database en alle bestanden – en versleuteld met het back-upwachtwoord. Back-ups worden 14 dagen bewaard; dat pas je aan met `TICKETFOX_BACKUP_KEEP_DAYS` in `.env`.

Op het tabblad **Back-ups** kun je:

- **Nu een back-up maken**, bijvoorbeeld voor een update of een grote wijziging;
- een back-up **Downloaden**, om een kopie op een andere plek dan de server te bewaren;
- een back-up **Herstellen** – productie wordt dan vervangen door de inhoud van die back-up. Alles wat na het maken van de back-up is gewijzigd, gaat verloren;
- een back-up **Verwijderen**.

De back-ups staan in `/opt/ticketfox/storage/backups`. Om een back-up terug te zetten heb je het back-upwachtwoord nodig (`TICKETFOX_BACKUP_PASSWORD` in `.env`). Bewaar het op een veilige plek buiten de server: zonder kan een back-up niet worden gelezen.

Een back-up op dezelfde server beschermt je niet tegen het verlies van die server. Download back-ups regelmatig, of neem `/opt/ticketfox` mee in de back-up van je server.

## Acceptatieomgeving

Een acceptatieomgeving is een kopie van productie waarin je wijzigingen in instellingen, formulieren of actiebeheer test zonder productie te raken. Zie [Acceptatieomgeving: testen zonder productie te raken](/nl/administration/acceptance-environment).

Op het tabblad **Acceptatieomgeving** kun je:

- **Acceptatieomgeving aanmaken** – productie wordt gekopieerd, met alle gegevens en bestanden;
- **Verversen vanuit productie** – de acceptatieomgeving wordt vervangen door een nieuwe kopie van productie; wat je in acceptatie hebt gewijzigd, gaat verloren;
- de acceptatieomgeving **Verwijderen**.

De acceptatieomgeving is bereikbaar op poort 8443 (ingebouwde HTTPS) of 8081 (eigen proxy of test). In de kopie staat de mailimport uit, zodat mail niet twee keer wordt opgehaald. Uitgaande mail werkt wel; overweeg daarom de mail in de acceptatieomgeving te beperken, zie [Mail beperken in een test- of acceptatieomgeving](/nl/email/restrict-mail).

## Logboek

Het tabblad **Logboek** toont de laatste regels van het logboek van TicketFox. Kies **Alleen fouten** om alleen de fouten te zien, of **Alles** voor alle regels. Hier kijk je als eerste als iets niet werkt.

## Zie ook

- [Installatie (zelf hosten)](/nl/self-hosting/installation)
- [Bijwerken](/nl/self-hosting/updating)
- [Een omgeving exporteren en importeren](/nl/administration/export-import-environment)
