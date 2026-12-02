---
title: "Status van assets automatisch bepalen op basis van storingen"
description: "TicketFox kan een asset automatisch op \"niet operationeel\" zetten zolang er een open storingsmelding aan gekoppeld is, en weer op operationeel als de melding gereed is. Hier lees je hoe je dat instelt en hoe het werkt."
source: "KI 000039, assets-aanvulling-ki-000039-impact-en-geschiedenis"
---

# Status van assets automatisch bepalen op basis van storingen

Elk asset heeft een status: *operationeel* of *niet operationeel*. Die status kun je met de hand bijhouden, maar TicketFox kan het ook automatisch doen op basis van meldingen. Zolang er een open melding van een storingssoort aan het asset hangt, staat het op niet operationeel. Is die melding gereed, dan wordt het asset vanzelf weer operationeel. Zo zie je in het assetoverzicht en op meldingen direct welke apparaten op dit moment stuk zijn.

## Voordat je begint

- Je hebt het recht *Sjabloondesigner en instellingen Asset Management* (schrijven) nodig.
- Bepaal welke soorten melding als storing tellen. Standaard is dat de soort *Storing*.

## Instellen

1. Hoofdmenu (TicketFox-logo) → **Instellingen** → **Module-instellingen → Asset Management → Algemeen**.
2. Controleer de instellingen in het blok **Status van middelen** (zie hieronder).
3. Klik op **Opslaan**.

## De instellingen

- **Status van middelen bijhouden (operationeel / niet operationeel)** – standaard aan. Uit: er is geen status en schakelaar op de assetkaart en geen kolom Status in het overzicht.
- **Status automatisch bepalen op basis van meldingen** – standaard aan. Alleen zichtbaar als de status wordt bijgehouden.
- **Meldingsoorten die als storing tellen** – vink de soorten melding aan die een asset niet operationeel maken. Niets aangevinkt betekent: de soort *Storing*.

## Hoe het werkt

- Een asset hoort bij een melding als het als **Object** op de melding staat, of als het gekoppeld is via **Koppelingen → Middelen**.
- Is er minstens één melding van een storingssoort die nog niet gereed en niet gearchiveerd is, dan wordt het asset niet operationeel.
- Is de laatste van die meldingen gereed (of ontkoppeld, of van soort veranderd), dan wordt het asset weer operationeel.
- De status wordt bijgewerkt op het moment dat een melding wordt opgeslagen of gekoppeld, of als het asset zelf wordt opgeslagen.
- Elke automatische wijziging komt in de geschiedenis van het asset, bijvoorbeeld *"Niet operationeel door melding …"* en *"Operationeel (storing opgelost)"*.

## Per asset: automatisch of handmatig

Op de assetkaart staat bij de status een keuze:

- **Automatisch status bepalen** – de status volgt de meldingen. De schakelaar is dan niet met de hand te wijzigen.
- **Status handmatig** – je zet het asset zelf op operationeel of niet operationeel met de schakelaar. Dit gaat altijd voor op de automatische status.

Nieuwe assets staan standaard op automatisch. Gebruik handmatig bijvoorbeeld voor een apparaat dat in reparatie is zonder dat er een melding voor loopt.

## Waar je de status ziet

- Op de assetkaart: *Dit middel is operationeel* of *Dit middel is niet operationeel*.
- In het assetoverzicht in de kolom **Status**, en in de export.
- Op een melding bij het gekozen object.
- In de boomweergave van een asset. Daar zie je ook welke middelen eronder *geraakt* worden door een storing erboven. Die middelen houden zelf hun eigen status.

In de boom van een asset (knop **Boom**) toont de weergave **Impact** welke assets eronder geraakt worden als het asset niet operationeel is, gegroepeerd per soort. Een balk bovenaan vat het samen, bijvoorbeeld *… is niet operationeel. Daardoor worden 14 middelen eronder geraakt.* Zie [Samenhang van assets bekijken: lijst, organogram, universum en impact](/nl/assets/relationship-views).

Automatische statuswijzigingen staan in de geschiedenis van het asset op naam van *Systeem*. Het meldingnummer in de regel is klikbaar en opent de melding die de status veranderde.

## Tips

- Laat behandelaars bij een storing altijd het juiste object op de melding kiezen. Anders wordt de status niet bijgewerkt.
- Zet je de automatische status pas later aan, dan worden bestaande assets bijgewerkt zodra er een gekoppelde melding of het asset zelf wordt opgeslagen. Er is geen eenmalige herberekening van alle assets.
- Telt een soort als "Verstoring netwerk" ook als storing? Vink die dan ook aan bij **Meldingsoorten die als storing tellen**. Let op: vink je iets aan, dan telt *Storing* alleen mee als je die ook aanvinkt.

## Zie ook

- [Assets aanmaken, toewijzen en koppelen](/nl/assets/create-and-link)
- [Middelsoorten (sjablonen) inrichten in de sjabloondesigner](/nl/assets/asset-types)
