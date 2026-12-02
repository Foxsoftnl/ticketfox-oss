---
title: "Middelsoorten exporteren en importeren naar een andere omgeving"
description: "Middelsoorten met hun kaartindeling, velden, keuzelijsten en datasets in één bestand opslaan en in een andere TicketFox-omgeving inlezen, bijvoorbeeld van acceptatie naar productie."
source: "assets-middelsoorten-exporteren-importeren"
---

# Middelsoorten exporteren en importeren naar een andere omgeving

Heb je middelsoorten (sjablonen) goed ingericht, bijvoorbeeld eerst in de acceptatieomgeving, dan hoef je ze in een andere omgeving niet opnieuw te bouwen. Je exporteert ze naar één bestand en importeert dat bestand in de andere omgeving. Ook handig om een beproefd sjabloon met een andere organisatie te delen.

## Wat gaat er mee

- De middelsoort zelf: naam, icoon, nummering (prefix, lengte volgnummer, automatisch of handmatig), samenvatting, omschrijving in de selfserviceportal, de instelling *niet weergeven in de selfserviceportal* en de kolomverhouding.
- De kaartindeling: alle blokken en hun plek, met welke velden verplicht zijn.
- De gebruikte velden, met hun soort, keuzewaarden (opzoeklijsten), maximale lengte en de instelling *Uniek*.
- De datasets (tabelblokken) met hun kolommen.

**Niet** mee gaan: de assets zelf, gearchiveerde middelsoorten en rechten. Assets zet je over met *Exporteren* in het assetoverzicht en de import van assets (zie [Personen, organisaties, vestigingen, leveranciers en assets importeren uit Excel of CSV](/nl/administration/import-from-excel)).

## Voordat je begint

- Exporteren: je hebt het recht *Sjabloondesigner en instellingen Asset Management* met Lezen nodig.
- Importeren: hetzelfde recht met Schrijven, in de omgeving waar je importeert.

## Waar vind je het

Hoofdmenu (TicketFox-logo) → **Modules → Asset Management → Sjabloondesigner**. Boven de lijst **Middelsoorten** staan twee knopjes: *Middelsoorten exporteren* (pijl omlaag) en *Middelsoorten importeren* (pijl omhoog).

## Stap voor stap: exporteren

1. Klik op *Middelsoorten exporteren*.
2. Vink de middelsoorten aan die je wilt meenemen. Standaard staan ze allemaal aan; met **Alles** zet je alles aan of uit.
3. Klik op **Exporteren**. Je krijgt een bestand *middelsoorten-jjjj-mm-dd.json*.

## Stap voor stap: importeren

1. Open in de andere omgeving de sjabloondesigner en klik op *Middelsoorten importeren*.
2. Kies het exportbestand. Het venster **Middelsoorten importeren** toont alle middelsoorten in het bestand, met het aantal velden en uit welke omgeving ze komen.
3. Vink aan wat je wilt importeren. Nieuwe middelsoorten staan standaard aangevinkt.
4. Bestaat een middelsoort met dezelfde naam al, dan staat erachter **Bestaat al – bijwerken**. Vink de middelsoort én *Bestaat al – bijwerken* aan als je de bestaande wilt overschrijven met de indeling uit het bestand. Doe je dat niet, dan wordt hij overgeslagen.
5. Laat **Keuzelijsten van velden die je al hebt aanvullen met de waarden uit het bestand** aan als bestaande opzoeklijsten de ontbrekende waarden uit het bestand moeten krijgen. Bestaande waarden blijven altijd staan.
6. Klik op **Importeren**.

## Hoe velden en datasets worden overgenomen

- Bestaat een veld al in de veldbibliotheek met dezelfde soort, dan wordt dat veld hergebruikt. Label en instellingen van het bestaande veld blijven dan zoals ze zijn.
- Bestaat een veld al met een andere soort (bijvoorbeeld tekst in plaats van datum), dan wordt een nieuw veld aangemaakt. Samenvatting en omschrijving gaan automatisch mee naar het nieuwe veld.
- Een dataset met dezelfde naam én dezelfde kolommen wordt hergebruikt; anders wordt een nieuwe dataset aangemaakt.
- Een nieuwe middelsoort begint met volgnummer 1. Controleer met **Nummering instellen** of de *Startwaarde* klopt, zodat er geen middel-ID's dubbel worden uitgegeven.

## Na het importeren

- Controleer de geïmporteerde middelsoorten in de sjabloondesigner.
- Gebruiken jullie rechten per middelsoort, geef dan in de rechtengroepen rechten op de nieuwe middelsoorten. Die krijgen ze niet vanzelf.
- Werk je met *Mijn objecten* in de selfserviceportal met een selectie van soorten, vink de nieuwe soort daar zo nodig aan.

## Veelvoorkomende problemen

- **"Dit is geen exportbestand met middelsoorten van TicketFox."** – je hebt een ander bestand gekozen, bijvoorbeeld een export van het assetoverzicht (CSV) of van de inrichting. Gebruik het bestand uit *Middelsoorten exporteren*.
- **"Vink minstens één middelsoort aan."** – er is niets aangevinkt om te importeren.
- **Een middelsoort is niet bijgewerkt** – hij bestond al en *Bestaat al – bijwerken* stond niet aan.
- **Een veld staat er nu twee keer in de bibliotheek** – in de andere omgeving had een veld met dezelfde naam een andere soort. Kies in de sjabloondesigner welk veld je wilt houden.

## Zie ook

- [Middelsoorten (sjablonen) inrichten in de sjabloondesigner](/nl/assets/asset-types)
- [Acceptatieomgeving: testen zonder productie te raken](/nl/administration/acceptance-environment)
- [Personen, organisaties, vestigingen, leveranciers en assets importeren uit Excel of CSV](/nl/administration/import-from-excel)
