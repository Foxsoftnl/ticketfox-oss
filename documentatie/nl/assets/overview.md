---
title: "Het assetoverzicht: zoeken, filteren, kolommen, bulkbewerking en exporteren"
description: "Het overzicht Alle middelen naar je hand zetten: zoeken, filteren op middelsoort en archief, kolommen kiezen en sorteren, veel assets tegelijk bijwerken of archiveren en de lijst exporteren naar Excel."
source: "assets-overzicht-filteren-kolommen-bulk-exporteren"
---

# Het assetoverzicht: zoeken, filteren, kolommen, bulkbewerking en exporteren

In het assetoverzicht (*Alle middelen*) zie je alle assets onder elkaar. Je richt het overzicht zelf in: welke middelsoorten, welke kolommen en in welke volgorde. TicketFox onthoudt je kolommen en weergave per behandelaar. Vanuit het overzicht werk je ook veel assets tegelijk bij en exporteer je de lijst.

## Voordat je begint

- Je hebt Lezen nodig op *Assets* of op een of meer middelsoorten. Je ziet alleen assets van soorten die je mag lezen.
- Voor **Bulkbewerking** heb je Schrijven nodig (veld invullen) of Archiveren (archiveren en de-archiveren).

## Waar vind je het

Hoofdmenu (TicketFox-logo) → **Overzicht ▸ Assetoverzicht**, of Hoofdmenu → **Modules → Asset Management → Assetoverzicht**.

## Zoeken

- Typ in **Middelen zoeken** (Ctrl+F). TicketFox zoekt in het middel-ID, de samenvatting en in alle ingevulde velden, zoals serienummer, merk of IMEI.
- De lijst past zich aan terwijl je typt.

## Filteren: Inrichting overzicht

Links staat het paneel **Inrichting overzicht**. Met het dubbele pijltje klap je het in of uit. Op het tabblad **Filters**:

- **Toon gearchiveerde** – *Alleen actieve* (standaard), *Alleen gearchiveerde* of *Actieve en gearchiveerde*. Gearchiveerde assets staan grijs in de lijst.
- **Middelsoorten** – vink een of meer soorten aan. Achter elke soort staat het aantal actieve assets. Met *Naar middelsoort zoeken* vind je snel een soort; met **Alles selecteren** en **Alles deselecteren** zet je alles aan of uit. Niets aangevinkt betekent: alle soorten.

Op het tabblad staat tussen haakjes hoeveel filters actief zijn.

## Kolommen kiezen en sorteren

Op het tabblad **Kolommen**:

- Onder **Getoond** staan de kolommen die je ziet. *Middel-ID* staat altijd vooraan. Verplaats een kolom met de pijltjes *Omhoog* en *Omlaag*, of haal hem weg met het kruisje (*Verbergen*).
- Onder **Toevoegen** kies je extra kolommen: *Soort*, *Samenvatting*, *Toegewezen aan*, *Status*, *Gewijzigd* en elk veld uit de sjablonen (aangeduid met *sjabloonveld*), bijvoorbeeld Merk of Aanschafdatum. Zoek met *Kolom of veld zoeken…*.
- Klik op een kolomkop om op die kolom te sorteren; klik nog eens om de volgorde om te draaien. Op *Toegewezen aan* kun je niet sorteren.
- Sleep de rand van een kolomkop om de kolom breder of smaller te maken.

De kolom *Status* is er alleen als de status van assets wordt bijgehouden (zie [Status van assets automatisch bepalen op basis van storingen](/nl/assets/automatic-status)).

## Weergave en bladeren

- **Compacte weergave** – kleinere regels, 100 assets per pagina in plaats van 50.
- Onderaan blader je met de pijltjes per pagina, of naar de eerste en laatste pagina.
- Klik op een middel-ID of dubbelklik op een regel om de assetkaart te openen. Op de kaart blader je met de pijltjes *Vorige* en *Volgende* door de assets van het overzicht dat je het laatst bekeek.
- **Aanmaken** (Ctrl+N) maakt een nieuw asset. Met **Sjabloondesigner** rechtsboven open je de sjabloondesigner, als je daar het recht voor hebt.

## Bulkbewerking

1. Vink de assets aan. Met het vinkje in de kop selecteer je alle assets op de huidige pagina. Onderaan zie je hoeveel er geselecteerd zijn.
2. Klik op **Bulkbewerking**.
3. Kies een actie:
    - **Veld invullen** – kies een veld en vul de waarde in. Alle geselecteerde assets krijgen die waarde, bijvoorbeeld een nieuwe *Leverancier* of *Einde garantie*.
    - **Archiveren** – alle geselecteerde assets archiveren.
    - **De-archiveren** – alle geselecteerde assets terughalen uit het archief.
4. Klik op **Toepassen**.

Assets waarvan het sjabloon het gekozen veld niet heeft, en assets van soorten waarop je het recht niet hebt, worden overgeslagen. Elke wijziging komt in de geschiedenis van het asset. Archiveren en De-archiveren zie je alleen als je het recht Archiveren hebt. Bij archiveren via bulkbewerking wordt geen reden gevraagd; wil je een reden vastleggen, archiveer dan via de kaart (zie [Assets archiveren, de-archiveren en verwijderen](/nl/assets/archive-and-delete)).

## Exporteren

- Klik op **Exporteren**. Je krijgt een CSV-bestand (*middelen-jjjj-mm-dd.csv*, puntkomma als scheidingsteken) dat direct in Excel opent.
- De export bevat de assets volgens je zoekopdracht, filters en sortering, over alle pagina's, niet alleen de pagina die je ziet.
- Kolommen: Middel-ID, Soort, Samenvatting, Toegewezen aan, Status en daarna alle velden uit de veldbibliotheek (ja/nee-velden als Ja of Nee). Je gekozen kolommen in het overzicht hebben geen invloed op de export.
- Elke export wordt vastgelegd in de auditlog.

## Veelvoorkomende problemen

- **Bulkbewerking is grijs** – er is nog niets aangevinkt.
- **Een bulkwijziging is bij een deel van de assets niet doorgevoerd** – die assets hebben het veld niet in hun sjabloon, of je hebt geen recht op hun middelsoort.
- **Een asset ontbreekt in de lijst** – het is gearchiveerd (zet *Toon gearchiveerde* om), valt buiten de aangevinkte middelsoorten, of je hebt geen leesrecht op die soort.
- **De kolom Status ontbreekt** – het bijhouden van de status staat uit bij Instellingen → Module-instellingen → Asset Management → Algemeen.

## Zie ook

- [Assets aanmaken, toewijzen en koppelen](/nl/assets/create-and-link)
- [Assets archiveren, de-archiveren en verwijderen](/nl/assets/archive-and-delete)
- [Personen, organisaties, vestigingen, leveranciers en assets importeren uit Excel of CSV](/nl/administration/import-from-excel)
- [Rechten per middelsoort: wie mag welke assets zien en wijzigen](/nl/assets/permissions-per-asset-type)
