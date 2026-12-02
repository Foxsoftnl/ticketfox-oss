---
title: "Assets archiveren, de-archiveren en verwijderen"
description: "Een asset dat niet meer in gebruik is archiveren met een reden, het later terughalen, of het definitief verwijderen; ook voor een hele middelsoort."
source: "assets-archiveren-de-archiveren-verwijderen"
---

# Assets archiveren, de-archiveren en verwijderen

Gaat een laptop uit dienst, is een telefoon kwijt of is een asset per ongeluk dubbel aangemaakt, dan archiveer je het. Een gearchiveerd asset verdwijnt uit keuzelijsten en uit de selfserviceportal, maar de gegevens en de geschiedenis blijven bewaard. Je kunt het altijd terughalen. Definitief verwijderen kan ook, maar is meestal niet de beste keuze.

## Voordat je begint

- Archiveren en de-archiveren: het recht *Archiveren* op *Assets* of op de middelsoort.
- Definitief verwijderen: het recht *Verwijderen* op *Assets* of op de middelsoort.
- Een hele middelsoort archiveren of verwijderen: het recht *Sjabloondesigner en instellingen Asset Management* met Schrijven.

## Een asset archiveren

1. Open de assetkaart en klik rechtsboven op **Meer → Archiveren**.
2. Kies in het venster **Asset archiveren** een **Reden voor archiveren**, bijvoorbeeld *Defect* of *Verkocht of afgevoerd*. De reden is verplicht als de lijst met redenen gevuld is.
3. Klik op **Archiveren**.

In de kop van de kaart staat daarna *Gearchiveerd · Defect*. In het blok **Geschiedenis** staat *Gearchiveerd (Defect)* met wie en wanneer.

## Wat archiveren doet

- De kaart is **alleen lezen**: er is geen knop Opslaan en je kunt niet meer toewijzen of koppelen. Wil je iets wijzigen, de-archiveer dan eerst.
- Het asset is niet meer te kiezen als object bij een melding en staat niet meer in *Mijn objecten* in het portaal.
- In het assetoverzicht zie je het alleen met **Toon gearchiveerde** op *Alleen gearchiveerde* of *Actieve en gearchiveerde*. Het staat dan grijs.
- Unieke velden blijven gelden: een serienummer van een gearchiveerd asset kan niet nog een keer worden gebruikt (zie [Middelsoorten (sjablonen) inrichten in de sjabloondesigner](/nl/assets/asset-types), Uniek).
- Meldingen, toewijzingen, koppelingen en geschiedenis blijven bewaard.

## De-archiveren

Open de gearchiveerde assetkaart en klik op **Meer → De-archiveren**. Er komt geen venster; het asset is direct weer actief en de reden vervalt. In de geschiedenis staat *Gedearchiveerd*.

## Veel assets tegelijk

Vink in het assetoverzicht de assets aan, kies **Bulkbewerking** en dan **Archiveren** of **De-archiveren**. Bij bulkbewerking wordt geen reden gevraagd. Zie [Het assetoverzicht: zoeken, filteren, kolommen, bulkbewerking en exporteren](/nl/assets/overview).

## De lijst met redenen aanpassen

De redenen komen uit de algemene opzoeklijst **Reden voor archiveren**. Die lijst geldt voor alle kaarten die je archiveert, zoals personen en organisaties. Standaard staan erin onder meer *Niet meer in gebruik*, *Uit dienst*, *Vertrokken*, *Dubbel aangemaakt*, *Verkocht of afgevoerd*, *Defect* en *Overig*. Je past de lijst aan via Hoofdmenu (TicketFox-logo) → **Instellingen** → **Functionele instellingen → Algemene opzoeklijsten → Reden voor archiveren**. Je hebt daarvoor Schrijven nodig op het recht *Algemene instellingen (algemeen, land en taal, opzoeklijsten, standaardweergaven, takennotificaties, servicewindows)*.

## Een asset definitief verwijderen

1. Open de assetkaart en klik op **Meer → Verwijderen**.
2. Bevestig met **Verwijderen**.

Het asset verdwijnt met zijn toewijzingen, relaties en geschiedenis. Meldingen, wijzigingen en problemen blijven bestaan, maar zonder dit object. Dit kan niet ongedaan worden gemaakt. Gebruik verwijderen alleen voor een asset dat nooit had mogen bestaan, bijvoorbeeld een testasset; archiveer in alle andere gevallen.

## Een hele middelsoort archiveren

1. Hoofdmenu → **Modules → Asset Management → Sjabloondesigner** en kies de middelsoort.
2. Klik op **Middelsoort archiveren**.
3. Kies een **Reden voor archiveren**. Heeft de soort assets, dan kun je **Ook alle … assets van deze soort archiveren** aanvinken. In hun geschiedenis staat dan de reden met *middelsoort gearchiveerd*.
4. Klik op **Archiveren**.

De soort is daarna niet meer te kiezen bij nieuwe assets en staat in de sjabloondesigner onderaan onder *Gearchiveerd*. Bestaande assets blijven bestaan als je ze niet mee archiveert. Met **De-archiveren** haal je de soort terug; gearchiveerde assets van die soort blijven dan gearchiveerd.

Een middelsoort **verwijderen** kan alleen als er geen enkel asset van die soort meer is, ook geen gearchiveerd asset. De knop **Verwijderen** is anders grijs.

## Veelvoorkomende problemen

- **"Deze kaart is gearchiveerd en kan niet worden gewijzigd. De-archiveer hem eerst."** – het asset is gearchiveerd. Kies *Meer → De-archiveren*.
- **De knop Archiveren in het venster blijft grijs** – kies eerst een reden.
- **Meer ontbreekt of heeft geen Verwijderen** – je mist het recht Archiveren of Verwijderen op deze middelsoort.
- **"… heeft nog assets en kan niet verwijderd worden"** – er zijn nog assets van deze soort, ook gearchiveerde. Archiveer de middelsoort in plaats van hem te verwijderen.

## Zie ook

- [Assets aanmaken, toewijzen en koppelen](/nl/assets/create-and-link)
- [Het assetoverzicht: zoeken, filteren, kolommen, bulkbewerking en exporteren](/nl/assets/overview)
- [Middelsoorten (sjablonen) inrichten in de sjabloondesigner](/nl/assets/asset-types)
- [AVG: anonimiseren en bewaartermijnen instellen](/nl/administration/gdpr)
