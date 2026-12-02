---
title: "Takenreeksen: terugkerende taken op een vast schema"
description: "Met een takenreeks maakt TicketFox taken automatisch op een vast schema, bijvoorbeeld elke eerste dinsdag van de maand updates installeren. De taken worden vooruit aangemaakt, zodat ze in je werkvoorraad, op het takenbord en op het planbord staan."
source: "taken-takenreeksen"
---

# Takenreeksen: terugkerende taken op een vast schema

Met een takenreeks maakt TicketFox taken automatisch op een vast schema, bijvoorbeeld elke eerste dinsdag van de maand updates installeren. De taken worden vooruit aangemaakt, zodat ze in je werkvoorraad, op het takenbord en op het planbord staan.

## Voordat je begint

- De functie **Taken** staat aan en je hebt het recht **Takenreeksen (terugkerende taken)**.

## Een reeks maken

1. Kies **Nieuwe takenreeks** in de zijbalk of via Modules → Taken → **Takenreeks**. Vanaf een opgeslagen taak kan het ook met de knop **Terugkerend maken**; op een nieuwe, nog niet opgeslagen taak met **Herhalen…**. De gegevens van de taak worden dan overgenomen en die taak hoort bij de reeks.
2. Vul de **korte omschrijving** in. `{maand}`, `{jaar}`, `{datum}` en `{week}` worden per taak ingevuld met de geplande datum.
3. Vul het **sjabloon van de taak** in: soort, categorie, behandelaarsgroep, behandelaar, status, **Duur (minuten)** en beschrijving. Elke taak krijgt deze gegevens; de einddatum is het begin plus de duur.
4. Kies het **herhalingspatroon**: dagelijks, wekelijks (op welke dagen), maandelijks, per kwartaal of jaarlijks. Bij maandelijks kies je een vaste dag of een weekdag, zoals de eerste dinsdag of de laatste vrijdag. Zet het tijdstip, de begindatum en eventueel een einddatum.
5. Klik op **Opslaan**. De reeks staat nu *In voorbereiding*: er worden nog geen taken gemaakt.
6. Na opslaan kun je op de reeks **objecten** koppelen. Die worden aan elke nieuwe taak gekoppeld.

## Activeren

Klik op **Activeren**. TicketFox maakt direct de taken vanaf vandaag tot de ingestelde periode vooruit, standaard één jaar. Daarna vult TicketFox elke nacht aan, zodat er altijd die periode vooruit gepland staat. Een taak wordt nooit dubbel aangemaakt. Op het tabblad **Taken** van de reeks zie je alle taken van de reeks.

## Een actieve reeks wijzigen

Een actieve reeks blijf je gewoon bewerken. Klik je op **Opslaan**, dan zie je eerst in een venster hoeveel toekomstige taken er veranderen. Daarna:

- Heb je het **herhalingspatroon** gewijzigd (zoals de dag of het tijdstip), dan worden de toekomstige taken die nog niet begonnen zijn opnieuw ingepland volgens het nieuwe patroon.
- Heb je alleen het **sjabloon** gewijzigd (zoals de omschrijving, behandelaarsgroep, behandelaar of duur), dan worden die toekomstige taken bijgewerkt. Ze houden hun nummer.
- Zet je de **einddatum** eerder, bijvoorbeeld op vandaag, dan vervallen de toekomstige taken na die datum.

Taken die al zijn afgerond, waarvan de begindatum voorbij is of waarin al een actie staat, blijven altijd zoals ze zijn.

## Hoe ver vooruit

Via Instellingen → Module-instellingen → Taken → Algemeen → **Taken vooruit aanmaken (maanden)** stel je in hoe ver vooruit de taken worden gemaakt, van 1 tot 36 maanden. Standaard is dat 12 maanden.

## Plaatsaanduidingen in de korte omschrijving

In de korte omschrijving van een reeks kun je plaatsaanduidingen gebruiken. Elke taak die de reeks aanmaakt krijgt dan de juiste waarde voor zijn eigen datum. Zo zie je in een overzicht direct over welke maand of week een taak gaat.

| Plaatsaanduiding | Wordt | Voorbeeld |
| --- | --- | --- |
| `{maand}` | naam van de maand | december |
| `{jaar}` | jaartal | 2026 |
| `{week}` | weeknummer | 49 |
| `{datum}` | datum van de taak | 01-12-2026 |

Voorbeeld: `Updates installeren {maand} {jaar}` wordt voor de taak van december `Updates installeren december 2026`. Plaatsaanduidingen werken alleen in een reeks; in een losse taak blijven ze staan zoals je ze typt.
