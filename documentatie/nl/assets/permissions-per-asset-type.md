---
title: "Rechten per middelsoort: wie mag welke assets zien en wijzigen"
description: "Met het algemene recht Assets of met een recht per middelsoort bepaal je wie welke assets mag bekijken, aanmaken, wijzigen, archiveren en verwijderen."
source: "assets-rechten-per-middelsoort"
---

# Rechten per middelsoort: wie mag welke assets zien en wijzigen

Niet iedereen hoeft bij alle assets te kunnen. Telefoniebeheerders werken bijvoorbeeld alleen met mobiele telefoons en simkaarten, de facilitaire dienst alleen met meubilair. In TicketFox geef je daarom rechten op alle assets tegelijk of per middelsoort.

## Voordat je begint

- Je hebt Schrijven op **Rechtengroepen** nodig (onderdeel Beheer). Zie [Rechtengroepen: bepalen wie wat mag](/nl/people/permission-groups).
- De functie Asset Management staat aan.

## De rechten

In de rechtengroep staan onder het onderdeel **Asset Management**:

| Recht | Wat het regelt |
| --- | --- |
| Assets | Alle middelsoorten tegelijk, ook soorten die er later bij komen. |
| Middelsoort: *naam* | Alleen de assets van die ene soort. Er is een regel per (niet-gearchiveerde) middelsoort. |
| Sjabloondesigner en instellingen Asset Management | Middelsoorten inrichten, ontwerpmodus, export en import van middelsoorten en Instellingen → Module-instellingen → Asset Management. Lezen = bekijken, Schrijven = wijzigen. |

Per recht vink je de acties aan:

- **Lezen** – de assets in het assetoverzicht zien, openen, exporteren en kiezen als object bij een melding.
- **Aanmaken** – nieuwe assets van die soort maken.
- **Schrijven** – velden wijzigen, toewijzen, verplaatsen, koppelen en bulkbewerking *Veld invullen*.
- **Archiveren** – archiveren en de-archiveren, ook via bulkbewerking.
- **Verwijderen** – een asset definitief verwijderen.

## Hoe de rechten samenwerken

- Het algemene recht *Assets* en de rechten per middelsoort worden opgeteld. Heeft iemand Lezen op Assets en Schrijven op *Middelsoort: Mobiele telefoon*, dan ziet hij alle assets maar wijzigt hij alleen telefoons.
- Wie alleen rechten op een paar soorten heeft, ziet het menu Asset Management gewoon. In het assetoverzicht, het filter Middelsoorten, de export, de keuze van de soort bij **Nieuw ▸ Asset** en het veld Object op een melding staan dan alleen die soorten.
- Bij een bulkbewerking worden assets van soorten waarop je het recht niet hebt overgeslagen.
- In de boomweergaven worden assets van soorten die je niet mag lezen, weggelaten.
- Een nieuwe middelsoort krijgt geen rechten vanzelf. Wie alleen per soort rechten heeft, ziet de nieuwe soort pas als je die in de rechtengroep aanvinkt. Wie *Assets* heeft, ziet hem meteen.
- Een SaaS Admin heeft altijd alle rechten.

## Stap voor stap: een rechtengroep voor één soort

1. Ga naar Hoofdmenu → **Modules → Ondersteunende bestanden → Rechtengroepen** en open een rechtengroep of maak er een met **Nieuw ▸ Beheer → Rechtengroep**, bijvoorbeeld *Telefoniebeheer*.
2. Zet bij **Assets** geen vinkjes (of alleen Lezen, als ze alles mogen bekijken).
3. Vink bij **Middelsoort: Mobiele telefoon** de acties aan die ze nodig hebben, bijvoorbeeld Lezen, Aanmaken, Schrijven en Archiveren.
4. Klik op **Opslaan** en koppel de rechtengroep aan de behandelaarsgroep van de telefoniebeheerders.

## Veelvoorkomende problemen

- **"Je hebt geen rechten voor deze middelsoort."** – je opent een asset van een soort waarop je geen leesrecht hebt.
- **Een behandelaar ziet een soort niet bij Nieuw ▸ Asset** – hij heeft geen Aanmaken op Assets of op die middelsoort, of de soort is gearchiveerd.
- **De knop Opslaan ontbreekt op de assetkaart** – geen Schrijven op deze soort, of het asset is gearchiveerd.
- **Meer → Verwijderen ontbreekt** – het recht Verwijderen ontbreekt voor deze soort.
- **Een gearchiveerde middelsoort staat niet in de rechtenmatrix** – klopt; na de-archiveren komt hij terug.

## Zie ook

- [Rechtengroepen: bepalen wie wat mag](/nl/people/permission-groups)
- [Middelsoorten (sjablonen) inrichten in de sjabloondesigner](/nl/assets/asset-types)
- [Assets aanmaken, toewijzen en koppelen](/nl/assets/create-and-link)
