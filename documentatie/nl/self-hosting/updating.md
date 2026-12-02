---
title: "Bijwerken"
description: "Een zelf gehoste TicketFox-installatie actueel houden, via de beheerpagina of handmatig."
---

# Bijwerken

Foxsoft brengt regelmatig nieuwe versies van TicketFox uit, met nieuwe functies, verbeteringen en beveiligingsupdates. Bij een zelf gehoste installatie bepaal je zelf wanneer je ze installeert. Wat er per versie nieuw is, staat op [ticketfox.cloud/updates](https://ticketfox.cloud/updates).

## Via de beheerpagina

1. Open de [beheerpagina](/nl/self-hosting/management-page) en log in.
2. Klik op het tabblad **Back-ups** op **Nu een back-up maken** en wacht tot de back-up klaar is.
3. Ga naar het tabblad **Updates**. Je ziet de geïnstalleerde versie en de **Nieuwste versie**, met de wijzigingen.
4. Klik op **Nu installeren** en bevestig.

Het update-hulpje haalt de nieuwe versie op, herstart TicketFox en werkt de database bij. Tijdens het bijwerken is TicketFox even niet bereikbaar. Wie een tabblad open heeft, ziet TicketFox weer zodra het terug is. Het logboek van de update staat op het tabblad **Updates**.

## Handmatig

Je kunt ook vanaf de opdrachtregel bijwerken, bijvoorbeeld in een script:

1. Log in op de server.
2. Maak eerst een back-up, via de beheerpagina of door `/opt/ticketfox` te kopiëren. Een snapshot van de virtuele machine kan ook.
3. Voer uit:

```bash
cd /opt/ticketfox
docker compose pull
docker compose up -d
docker compose exec app php artisan migrate --force
docker compose exec app php artisan tenants:migrate --force
```

Koos je bij de installatie voor de webserver met automatisch HTTPS? Zet dan `--profile https` bij `pull` en `up`:

```bash
docker compose --profile https pull
docker compose --profile https up -d
```

## Een bepaalde versie

Standaard volgt de installatie de nieuwste versie. Wil je handmatig een bepaalde versie installeren, zet dan in `/opt/ticketfox/.env` `TICKETFOX_TAG` op die versie, bijvoorbeeld `TICKETFOX_TAG=v2026.12.1`, en voer de stappen hierboven uit.

## Goed om te weten

- Werk regelmatig bij, zodat je beveiligingsupdates op tijd hebt.
- Een export van een nieuwere TicketFox-versie kun je niet importeren in een oudere installatie. Werk de server eerst bij. Zie [Een omgeving exporteren en importeren](/nl/administration/export-import-environment).

## Zie ook

- [Beheerpagina](/nl/self-hosting/management-page)
- [Installatie (zelf hosten)](/nl/self-hosting/installation)
- [Updates en gepland onderhoud](/nl/administration/updates-and-maintenance)
