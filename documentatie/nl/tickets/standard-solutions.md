---
title: "Standaardoplossingen maken en gebruiken in een melding"
description: "Met een standaardoplossing vul je in één keer velden, verzoek en actie van een melding in voor een vraag die vaak terugkomt, zoals een wachtwoordreset."
source: "actiebeheer-standaardoplossingen"
---

# Standaardoplossingen maken en gebruiken in een melding

Veel meldingen lijken op elkaar: een wachtwoord resetten, een printer toevoegen, een account aanvragen. Met een standaardoplossing leg je één keer vast hoe zo'n melding eruitziet: welke velden ingevuld worden en welke actietekst erbij hoort. Op de melding kies je de standaardoplossing via het lampje bij **Details**, en TicketFox vult alles voor je in. Je controleert het en slaat op.

## Voordat je begint

- Om standaardoplossingen te beheren heb je het recht **Standaardoplossingen** nodig (onderdeel Meldingenbeheer): *Lezen* om ze te bekijken, *Aanmaken* voor nieuwe, *Schrijven* om ze te wijzigen en *Archiveren* om ze op te ruimen.
- Om een standaardoplossing op een melding te gebruiken is dat recht niet nodig. Je moet de melding wel kunnen wijzigen.

## Waar vind je het

Open het hoofdmenu en kies **Modules**. In het blok **Meldingenbeheer** staat **Standaardoplossingen**. Het overzicht toont per oplossing de **Lijn**, **Naam**, **Categorie**, **Subcategorie** en hoe vaak hij is **Gebruikt**. Je kunt zoeken op naam of categorie. Je kunt *Standaardoplossingen* en *Nieuwe standaardoplossing* ook als knop aan je zijbalk toevoegen.

## Een standaardoplossing maken

1. Klik in het overzicht op **Nieuwe standaardoplossing**.
2. Vul in het blok **Standaardoplossing** de **Naam** in, bijvoorbeeld *Wachtwoord resetten*, en bij **Omschrijving** wanneer je deze oplossing gebruikt. Die omschrijving zie je later in het menu van het lampje.
3. Vink bij **Lijn** aan voor welke meldingen hij geldt: *Eerstelijns*, *Tweedelijns* of beide.
4. Kies bij **Geldt voor categorie** en **Subcategorie** waar de oplossing bij hoort. Laat je beide leeg, dan is de oplossing altijd beschikbaar.
5. Vul de velden in die de oplossing op de melding moet zetten (zie hieronder).
6. Schrijf rechts het **Verzoek** en de **Actie**. Vink **Maak onzichtbaar voor aanmelder** aan als de actie alleen voor behandelaars is.
7. Klik op **Opslaan**.

## De velden die een standaardoplossing invult

Alleen de velden die je invult, worden bij toepassen op de melding gezet. Lege velden laten de melding ongemoeid.

| Blok | Velden |
| --- | --- |
| Details | Korte omschrijving, Soort binnenkomst, Soort melding |
| Object | Object (een asset) |
| Planning | Impact, Urgentie, Prioriteit, Doorlooptijd |
| Afhandeling | Behandelaarsgroep, Behandelaar, Status, Afmeldcode |
| Verzoek | Wordt bij een nieuwe melding aan het verzoek toegevoegd. Bij een bestaande melding blijft het verzoek zoals het is. |
| Actie | Wordt achter de tekst gezet die al in het veld voor de nieuwe actie staat. Met *Maak onzichtbaar voor aanmelder* wordt de actie intern. |

Vul je wel **Impact** en **Urgentie** in maar geen **Prioriteit**, dan berekent de melding de prioriteit en doorlooptijd zoals altijd via de prioriteitenmatrix.

## Een standaardoplossing gebruiken in een melding

1. Kies op de melding eerst de **Categorie** en eventueel de **Subcategorie**.
2. Kijk naar het lampje rechts naast **Details**. Is het geel, dan zijn er standaardoplossingen voor deze categorie. Grijs betekent: geen standaardoplossingen voor deze categorie.
3. Klik op het lampje en kies een oplossing. Je kunt ook **Meer → Standaardoplossing toepassen** kiezen.
4. Controleer de ingevulde velden en de actie, en pas ze aan waar nodig.
5. Klik op **Opslaan**. Pas dan wordt de melding echt gewijzigd.

In het menu van het lampje staan eerst de oplossingen voor de gekozen subcategorie, dan die voor de categorie en daarna de algemene. Binnen elke groep staan de vaakst gebruikte bovenaan.

## Archiveren

Een standaardoplossing die je niet meer gebruikt, archiveer je met **Archiveren** op de kaart. Hij verschijnt dan niet meer bij het lampje. Gearchiveerde oplossingen zie je in het overzicht met de knop **Gearchiveerd**. Open er een en klik op **De-archiveren** om hem weer te gebruiken.

## Veelvoorkomende problemen

- **Het lampje blijft grijs** – er is geen standaardoplossing voor deze categorie of subcategorie en deze lijn, en er is ook geen algemene. Controleer bij de standaardoplossing *Lijn*, *Geldt voor categorie* en *Subcategorie*.
- **Het verzoek wordt niet ingevuld** – het verzoek wordt alleen bij een nieuwe melding aangevuld.
- **Het lampje is niet te klikken** – de melding is alleen-lezen, bijvoorbeeld omdat hij gearchiveerd is of omdat je hem niet mag wijzigen.

## Zie ook

- [Categorieën en standaard behandelaarsgroep instellen](/nl/tickets/categories)
- [Prioriteitenmatrix en doorlooptijden (SLA)](/nl/tickets/priority-matrix)
- [Rechtengroepen: bepalen wie wat mag](/nl/people/permission-groups)
- [Wegwijs in TicketFox: hoofdmenu, zijbalk en tabbladen](/nl/getting-started/navigating)
