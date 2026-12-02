---
title: "Leveranciers en hun contactpersonen vastleggen"
description: "Leveranciers aanmaken met adres, contactpersonen en hoofdcontactpersoon, bepalen bij welke meldingen ze te kiezen zijn en zien waar een leverancier bij betrokken is."
source: "relaties-leveranciers-en-contactpersonen"
---

# Leveranciers en hun contactpersonen vastleggen

Een **leverancier** is een externe partij waar je mee samenwerkt, zoals je internetprovider, de leverancier van je printers of een softwarebedrijf. Leg je leveranciers vast, dan kun je een melding aan een leverancier koppelen, zie je per leverancier welke meldingen, problemen en wijzigingen er lopen, en heb je de contactgegevens altijd bij de hand.

## Voordat je begint

- Je hebt het recht **Leveranciers** nodig (rechtengroep, onderdeel Relaties). Dat geldt ook voor de contactpersonen van leveranciers. Met *Aanmaken* maak je nieuwe kaarten, met *Schrijven* pas je bestaande aan.
- Veel leveranciers tegelijk vastleggen? Importeer ze uit Excel of CSV. Zie [Personen, organisaties, vestigingen, leveranciers en assets importeren uit Excel of CSV](/nl/administration/import-from-excel).

## Waar vind je het

- Aanmaken: Hoofdmenu (TicketFox-logo) → **Nieuw ▸ Relaties** → *Leverancier*.
- Overzicht: Hoofdmenu → **Overzicht ▸ Relaties** → *Leveranciers*, of Hoofdmenu → **Modules → Ondersteunende bestanden**.
- Alle contactpersonen van alle leveranciers: Hoofdmenu → **Modules → Ondersteunende bestanden** → *Contactpersonen (leveranciers)*.
- Contactpersonen: op de leverancierskaart, tabblad **Contactpersonen**.

## Stap voor stap

1. Kies Hoofdmenu → **Nieuw ▸ Relaties** → *Leverancier*.
2. Vul de **Naam** in (verplicht). Vul verder in wat je nodig hebt: **Specificatie** (wat de leverancier levert, bijvoorbeeld *Printers en kopieerapparaten*), **Debiteurennummer**, telefoon, adres, **Postadres** en bij **Internet** het e-mailadres en de website. **Land** staat standaard op Nederland.
3. Kies bij **Taken** waarvoor je de leverancier gebruikt (zie hieronder).
4. Klik op **Opslaan**.
5. Ga naar het tabblad **Contactpersonen** en klik op **Nieuw**. De kaart *Leverancierscontactpersoon* opent met de leverancier al ingevuld. Vul minimaal de **Achternaam** in, en verder voornaam, functie, telefoon, mobiel nummer en e-mail. Onder **Diversen** en op het tabblad **Aantekeningen** is ruimte voor notities. Sla de contactpersoon op.
6. Terug op de leverancierskaart kies je in het blok **Hoofdcontactpersoon** de vaste contactpersoon en sla je opnieuw op.

De hoofdcontactpersoon staat in het overzicht van leveranciers als kolom en in het voorbeeld onderin, met telefoon en e-mail.

## Taken: waar de leverancier te kiezen is

| Taak | Standaard | Wat doet het |
| --- | --- | --- |
| Leverancier eerstelijns melding | Aan | De leverancier staat in de keuzelijst **Leverancier** op eerstelijns meldingen. |
| Leverancier tweedelijns melding | Aan | De leverancier staat in de keuzelijst **Leverancier** op tweedelijns meldingen. |
| Leverancier wijzigingen | Aan | De leverancier staat in de keuzelijst **Leverancier** op wijzigingen. |
| Dienstleverancier | Uit | Kenmerk voor leveranciers die een dienst leveren (bv. hosting of onderhoud). Je filtert er het overzicht op. |

In het overzicht van leveranciers kies je bij **Taak** bijvoorbeeld *Dienstleverancier* of *Leverancier wijzigingen* om alleen die leveranciers te zien.

Het veld **Leverancier** staat alleen op een melding als er minstens één leverancier voor die lijn is, of als er al een leverancier is ingevuld. Met het puntjesmenu naast het veld kies je *Zoeken…* om in alle leveranciers te zoeken, of *Leverancier openen* om de kaart te openen.

## Tabbladen op de leverancierskaart

- **Contactpersonen** – alle actieve contactpersonen van deze leverancier. Met *Nieuw* maak je er een, met *Koppelen* verplaats je een bestaande contactpersoon naar deze leverancier.
- **Koppelingen** → **Meldingen**, **Problemen** en **Wijzigingen** – waar deze leverancier bij is ingevuld.
- **Contracten** – de contracten met deze leverancier. Alleen als Contractbeheer aan staat en je contracten mag inzien.
- **Aantekeningen** en **Geschiedenis** – vrije notities en alle wijzigingen op de kaart.

## Veelvoorkomende problemen

- **Hoofdcontactpersoon is niet te kiezen** – de keuzelijst toont alleen contactpersonen van deze leverancier. Bij een nieuwe leverancier sla je eerst op en maak je op het tabblad *Contactpersonen* een contactpersoon aan; daarna kun je hem kiezen.
- **De leverancier staat niet in de keuzelijst op een melding** – de taak voor die lijn (eerstelijns of tweedelijns) staat uit, of de leverancier is gearchiveerd. Via *Zoeken…* in het puntjesmenu vind je wel alle actieve leveranciers.
- **Een contactpersoon is niet te vinden** – contactpersonen staan niet in het hoofdmenu. Open de leverancier en kijk op het tabblad Contactpersonen, of zoek met Zoeken (Ctrl+K).

## Zie ook

- [Personen, organisaties en vestigingen aanmaken](/nl/people/people-organisations-sites)
- [Personen, organisaties, vestigingen, leveranciers en assets importeren uit Excel of CSV](/nl/administration/import-from-excel)
- [Kaarten archiveren, de-archiveren of verwijderen](/nl/people/archive-and-delete)
- [Rechtengroepen: bepalen wie wat mag](/nl/people/permission-groups)
