---
title: "Contractbeheer: contracten, herinneringen en verlengen"
description: "Contracten vastleggen met einddatum en opzegtermijn, op tijd een herinneringsmelding krijgen en een contract met één klik verlengen."
source: "contractbeheer"
---

# Contractbeheer: contracten, herinneringen en verlengen

Contractbeheer staat standaard uit. Zet het aan via **Instellingen → Functionele instellingen → Functies (aan/uit)** en geef daarna je rechtengroep de rechten voor contracten.

Met Contractbeheer leg je contracten vast, zoals onderhoudscontracten, licenties en hosting. TicketFox houdt de einddatum en opzegtermijn bij en maakt op tijd een melding aan, zodat je kunt verlengen of opzeggen. Verlengen doe je met één knop; de nieuwe einddatum komt in de geschiedenis. Overeenkomsten bij uitgeleende assets horen ook bij Contractbeheer; zie [Overeenkomsten bij uitgeleende assets: laten ondertekenen, uitreiken en innemen](/nl/assets/agreements).

## Voordat je begint

- De functie **Contractbeheer** moet aan staan: **Instellingen → Functionele instellingen → Functies (aan/uit)**.
- Voor contracten heb je het recht **Contracten** nodig, voor de standaardinstellingen het recht **Instellingen contractbeheer** (onderdeel Contractbeheer in de rechtengroep).

## Waar vind je het

Open het hoofdmenu en kies **Modules**. In het blok **Contractbeheer** staan onder meer **Contracten**, **Lopen binnenkort af**, **Contract** (nieuw) en de instellingen.

In het overzicht kies je bij **Status** tussen **Alle contracten**, **Loopt binnenkort af** (standaard binnen 90 dagen), **Verlopen** en **Actief (niet verlopen)**. Verlopen contracten staan in rood. Gearchiveerde contracten bekijk je met het archieffilter. Met het filter **Soort** kies je bijvoorbeeld alleen inkoop of verkoop. Onderaan het overzicht staan de kosten per soort, omgerekend naar een jaar. Onder de lijst zie je van het gekozen contract de belangrijkste gegevens, de laatste herinnering en de bijlagen. Hoeveel dagen *binnenkort* is, stel je in bij **Instellingen → Module-instellingen → Contractbeheer → Algemeen**, *"Loopt binnenkort af": einddatum binnen (dagen)*.

## Een contract vastleggen

1. Klik op **Nieuw contract**.
2. Vul links in: **Naam**, **Nummer / referentie** en **Soort**. Bij een inkoopcontract vul je de **Leverancier**, de **Organisatie** en jullie **Contactpersoon** bij de leverancier in. Bij een verkoopcontract de **Klant (organisatie)** en de **Contactpersoon van de klant**. Eventueel een **Toelichting**.
3. Vul rechts bij **Looptijd** de **Ingangsdatum** en **Einddatum** in, met hoeveel maanden het contract bij verlengen doorloopt (**Verlengen met (maanden)**) en de **Opzegtermijn** in maanden of dagen (bij **Eenheid**).
4. Vul bij **Kosten** het bedrag en de periode in (per maand, per kwartaal, per jaar of eenmalig).
5. Klik op **Opslaan**. Daarna kun je **Bijlagen** toevoegen, zoals het getekende contract of een factuur. Kies bij elke bijlage de soort. Onder **Koppelingen** koppel je meldingen, wijzigingen, problemen, objecten en personen.

Onder de naam van het contract zie je de status, de einddatum, de datum **Opzeggen vóór** en wanneer de herinnering komt. De opzegdatum is de einddatum min de opzegtermijn.

## Inkoop en verkoop

Met **Soort** geef je aan wat voor contract het is. Standaard zijn er twee soorten:

- **Inkoop** – jullie zijn de klant, bijvoorbeeld een licentie of hosting. De herinnering vraagt om te verlengen of op te zeggen.
- **Verkoop** – jullie leveren aan een klant, bijvoorbeeld een onderhoudscontract. Er is geen leverancier. De herinnering vraagt om de klant een verlenging aan te bieden of de prijs aan te passen, met de contactpersoon van de klant als aanmelder. Op meldingen van die klant staat het contract als suggestie.

Je kunt zelf soorten toevoegen of hernoemen bij **Instellingen → Module-instellingen → Contractbeheer → Opzoeklijsten → Soort contract**. Vink daar *Verkoop (wij leveren aan een klant)* aan bij soorten waarbij jullie leveren. De soorten bijlagen (standaard Contract, Factuur en Overig) stel je in bij *Soort bijlage (contracten)*.

## Herinnering

Vóór de opzegdatum maakt TicketFox een melding aan, bijvoorbeeld "Contract opzeggen of verlengen vóór 28-02-2027: Onderhoud servers". Heeft het contract geen opzegtermijn, dan komt de herinnering vóór de einddatum. In de melding staan de gegevens van het contract met een link ernaartoe, en de streefdatum is de opzeg- of einddatum.

- **Dagen vooraf** – hoeveel dagen van tevoren. Leeg = de standaard uit de instellingen.
- **Behandelaarsgroep** en **Behandelaar** – wie de melding krijgt. Leeg = de standaardgroep uit de instellingen.
- Per einddatum komt er één herinnering. Na verlengen komt er weer een voor de nieuwe einddatum.

De standaard stel je in bij **Instellingen → Module-instellingen → Contractbeheer → Algemeen**: **Herinnering (dagen vooraf)** (standaard 60), de **Lijn van de herinneringsmelding** en de **Behandelaarsgroep**.

Alle meldingen bij een contract, ook de herinneringen, zie je onder **Koppelingen → Meldingen**.

## Verlengen

1. Open het contract en klik op **Verlengen**.
2. Het venster **Contract verlengen** stelt een nieuwe einddatum voor: de huidige einddatum plus één looptijd. Pas de datum aan als dat nodig is.
3. Klik op **Verlengen**.

De einddatum verandert en op het tabblad **Geschiedenis** staat "Verlengd van … tot …", met wie het deed en wanneer.

## Automatisch verlengen

Vink **Automatisch verlengen** aan bij contracten die stilzwijgend doorlopen. De dag na de einddatum verlengt TicketFox het contract vanzelf met één looptijd. In de geschiedenis staat dan "Verlengd van … tot … (automatisch)".

Bij een contract dat automatisch verlengt, komt alleen een herinnering als er een opzegtermijn is: vóór de opzegdatum, het laatste moment om op te zeggen. Zonder opzegtermijn hoeft er niets te gebeuren en komt er geen melding.

## Koppelingen

Onder **Koppelingen** op het contract staat alles wat erbij hoort: meldingen, wijzigingen, problemen, objecten en personen, zoals de gebruikers van een licentie. Klik op een regel om de kaart te openen. Met **Koppelen** voeg je iets toe; je kunt ook weer ontkoppelen. Herinneringsmeldingen komen hier vanzelf bij.

Op een melding koppel je een contract in het blok **Object/locatie**, bij **Contract**. Zoek het contract en klik op **Koppelen**. Je ziet eerst alleen de contracten van de organisatie van de aanmelder; met **Andere contracten tonen** onderin de lijst zie je alle contracten. Op een wijziging of probleem staat dit op het tabblad **Koppelingen → Contracten**.

## Contracten op andere kaarten

- **Persoonskaart** en **organisatiekaart** – onder **Koppelingen → Contracten** staan de contracten van die persoon (als contactpersoon of betrokkene) of organisatie.
- **Assetkaart** – gekoppelde contracten staan in het blok **Geschiedenis**: lopende contracten bij *Huidige gebeurtenissen*, verlopen contracten bij *Oude gebeurtenissen*.
- **Leverancierskaart** – op het tabblad **Contracten** staan de contracten met deze leverancier.

## Veelvoorkomende problemen

- **Contracten staan niet in het menu** – de functie Contractbeheer staat uit, of je mist het recht Contracten.
- **Er komt geen herinnering** – het contract heeft geen einddatum, staat op automatisch verlengen zonder opzegtermijn, of is gearchiveerd.
- **"Kies een datum na de huidige einddatum"** – bij verlengen moet de **Nieuwe einddatum** later liggen dan de huidige.

## Zie ook

- [Functies (modules) aan- of uitzetten](/nl/getting-started/modules)
- [Assets aanmaken, toewijzen en koppelen](/nl/assets/create-and-link)
- [Rechtengroepen: bepalen wie wat mag](/nl/people/permission-groups)
- [Overeenkomsten bij uitgeleende assets: laten ondertekenen, uitreiken en innemen](/nl/assets/agreements)
