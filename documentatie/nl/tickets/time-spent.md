---
title: "Bestede tijd registreren en laten vragen"
description: "Bestede tijd vastleggen op meldingen, TicketFox er automatisch om laten vragen bij escaleren, gereedmelden of een statuswijziging, en de tijd terugzien in rapporten."
source: "bestede-tijd"
---

# Bestede tijd registreren en laten vragen

Met tijdregistratie leg je vast hoeveel tijd er aan een melding is besteed. Dat is handig voor facturatie of om te zien waar de tijd naartoe gaat. Je kunt de tijd zelf bij een actie invullen, of TicketFox er op vaste momenten om laten vragen.

## Voordat je begint

- Je hebt het recht **Instellingen meldingenbeheer** (schrijven) nodig om de instellingen te wijzigen.
- Tijdregistratie moet aan staan: **Instellingen → Module-instellingen → Meldingenbeheer → Algemeen**, vinkje **Tijdregistratie gebruiken (bestede tijd bij acties)**.

## Tijd invullen bij een actie

Staat tijdregistratie aan, dan staat bij het actieveld van een melding een veld voor de bestede tijd in minuten. Vul het in en sla de melding op. De tijd komt bij de actie in de tijdlijn en telt mee in het totaal van de melding.

## Automatisch naar de tijd laten vragen

1. Open **Instellingen → Module-instellingen → Meldingenbeheer → Algemeen**.
2. Zoek het blok **Bestede tijd**. Het staat er alleen als tijdregistratie aan staat.
3. Vink aan op welke momenten TicketFox moet vragen (zie de tabel).
4. Kies of de tijd verplicht is en of er een reden bij moet.
5. Klik op **Opslaan**.

| Instelling | Wat het doet |
| --- | --- |
| Bij escaleren en de-escaleren | Vragen als de melding naar de andere lijn gaat. |
| Bij gereedmelden | Vragen als de melding gereed wordt gemeld. |
| Bij wijzigen van de status | Vragen als de status van de melding verandert. |
| Bestede tijd verplicht (opslaan kan pas na invullen) | De melding wordt pas opgeslagen als de tijd is ingevuld. |
| Reden vragen (korte toelichting bij de tijd) | Naast de minuten een korte toelichting vragen, bijvoorbeeld "Op afstand meegekeken". |

Standaard staat alles uit.

## Wat de behandelaar ziet

Slaat een behandelaar een melding op op een van de aangevinkte momenten, en is er bij die opslag nog geen tijd ingevuld, dan opent het venster **Bestede tijd**:

- Kies **5 min**, **15 min**, **30 min** of **60 min**, of vul zelf het aantal **minuten** in.
- Kies bij **Reden** een reden uit de lijst en vul eventueel een **Toelichting (optioneel)** in, als daarom gevraagd wordt. De redenen beheer je in de opzoeklijst *Reden voor tijdregistratie*; is die lijst leeg, dan is de reden een vrije tekst.
- Klik op **Opslaan**. De melding wordt opgeslagen, met de tijd als actie in de tijdlijn.
- Met **Overslaan** sla je op zonder tijd. Die knop staat er niet als de tijd verplicht is.
- Met **Annuleren** ga je terug naar de melding; er wordt dan niets opgeslagen.

Heeft de behandelaar de tijd al bij de actie ingevuld, dan verschijnt het venster niet. Bij een nieuwe melding en bij acties op meerdere meldingen tegelijk vanuit het overzicht wordt niet gevraagd.

De reden staat in de tijdlijn naast de minuten, bijvoorbeeld *20 min · Op afstand meegekeken*.

## Rapporten

Onder **Hoofdmenu → Overzicht ▸ Rapportages → Standaardrapporten** staan drie rapporten over bestede tijd:

- **Bestede tijd per organisatie** – de tijd per organisatie van de aanmelder.
- **Bestede tijd per behandelaar** – de tijd per behandelaar die hem heeft geregistreerd.
- **Bestede tijd per maand** – de tijd per maand, gesplitst per behandelaar.

In een eigen rapport op de bron **Bestede tijd (meldingen)** kun je ook groeperen op **Reden** en **Toelichting**.

Deze rapporten tellen elke registratie op de dag dat hij is gedaan en bij de behandelaar die hem deed. Kies bovenaan de periode, bijvoorbeeld **Vorige maand**. Onderaan staat het totaal en met **Exporteren** download je het resultaat als CSV-bestand. Ook tijd op gearchiveerde meldingen telt mee.

## Veelvoorkomende problemen

- **Het blok Bestede tijd ontbreekt** – tijdregistratie staat uit. Zet eerst **Tijdregistratie gebruiken (bestede tijd bij acties)** aan en sla op.
- **"Vul de bestede tijd in."** – de tijd is verplicht op dit moment. Vul het aantal minuten in.
- **Er wordt niet gevraagd** – bij deze opslag was al tijd ingevuld, of het moment staat niet aangevinkt.

## Zie ook

- [Rapportages maken en exporteren](/nl/reports/reports)
- [Rechtengroepen: bepalen wie wat mag](/nl/people/permission-groups)
