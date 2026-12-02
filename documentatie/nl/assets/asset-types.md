---
title: "Middelsoorten (sjablonen) inrichten in de sjabloondesigner"
description: "In de sjabloondesigner bepaal je zelf welke soorten assets jullie bijhouden en hoe de kaart van elke soort eruitziet: blokken, velden, datasets, nummering en samenvatting."
source: "KI 000037, assets-aanvulling-ki-000037-archiveren-en-overzetten, assets-aanvulling-ki-000037-dataset-van-kaart-halen, assets-aanvulling-ki-000037-omschrijving-ssp"
---

# Middelsoorten (sjablonen) inrichten in de sjabloondesigner

Elke asset in TicketFox hoort bij een **middelsoort**, zoals Laptop, Mobiele telefoon, Printer of Licentie. De middelsoort is het sjabloon: die bepaalt welke velden er op de kaart staan, hoe de kaart is ingedeeld, hoe nieuwe assets genummerd worden en welke samenvatting je in overzichten ziet. In de sjabloondesigner richt je dat zelf in.

## Voordat je begint

- Je hebt het recht *Sjabloondesigner en instellingen Asset Management* nodig (lezen om te bekijken, schrijven om te wijzigen).
- De functie Asset Management moet aan staan (zie [Functies (modules) aan- of uitzetten](/nl/getting-started/modules)).
- Bedenk vooraf welke gegevens je per soort echt wilt bijhouden. Minder velden die goed gevuld worden, werken beter dan veel lege velden.

## De sjabloondesigner openen

- Hoofdmenu → **Modules → Asset Management → Sjabloondesigner**, of
- in het assetoverzicht (*Alle middelen*) rechtsboven op **Sjabloondesigner**, of
- op een assetkaart via **Ontwerpmodus openen**. Je bewerkt dan direct het sjabloon van die soort.

Links staan alle middelsoorten met het aantal assets per soort. Gearchiveerde soorten staan onderaan onder *Gearchiveerd*. Rechts zie je het sjabloon in de vorm van de assetkaart.

## Stap voor stap: een middelsoort inrichten

1. Klik op het plusje boven de lijst (*Nieuwe middelsoort*), typ een naam (bijvoorbeeld "Tablet") en klik op **Aanmaken**. Of kies een bestaande soort.
2. In het blok **Algemeen** kies je met **Icoon wijzigen** een pictogram. Je kunt zoeken op naam, bijvoorbeeld "printer" of "licentie".
3. Kies met **Nummering instellen** hoe het middel-ID wordt bepaald (zie hieronder).
4. Voeg met **Blok toevoegen** de blokken toe die je op de kaart wilt.
5. Voeg in een veldenblok met **Veld toevoegen** velden toe. Klik op het rondje naast een veld om het verplicht te maken (rood) of weer optioneel.
6. Stel met **Samenvatting instellen** de samenvattingstekst in.
7. Klik op **Publiceren** (Ctrl+S). Pas dan zien behandelaars de nieuwe indeling.

## Blokken

Met **Blok toevoegen** kies je uit:

- **Velden** – een blok met velden. Kan vaker op de kaart, bijvoorbeeld "Hardware" en "Aanschaf".
- **Dataset** – een tabel met eigen kolommen en meerdere regels per middel, bijvoorbeeld geïnstalleerde software of onderhoudsbeurten. Kan ook vaker op de kaart.
- **Toewijzingen** – aan welke personen en locaties het middel is toegewezen.
- **Relaties** – gekoppelde middelen, als ouder, kind of gelijkwaardig.
- **Geschiedenis** – meldingen, wijzigingen en andere gebeurtenissen van het middel.
- **Aantekeningen** – een vrij tekstveld.

Toewijzingen, Relaties, Geschiedenis en Aantekeningen kunnen maar één keer op de kaart; staan ze er al, dan zijn ze grijs. Zonder blok Toewijzingen kun je middelen van die soort niet toewijzen, en zonder Relaties niet koppelen. Blokken sleep je naar een andere plek of kolom. Met **Kolomverhouding** kies je de indeling: *Eén kolom*, *Links breed, rechts smal*, *Twee gelijke kolommen* of *Links smal, rechts breed*.

## Velden

Velden staan in een gedeelde veldbibliotheek. In **Veld toevoegen** kies je **Bestaand veld hergebruiken** of **Nieuw veld aanmaken**. Een veld als "Aanschafdatum" of "Serienummer" maak je dus één keer en gebruik je in alle soorten. Soorten velden:

- **Tekst** en **Tekst (meerdere regels)**
- **Nummer**
- **Opzoeklijst** – een keuzelijst; de waarden vul je in met één waarde per regel.
- **Datum** en **Datum/tijd**
- **Keuzevakje** – ja of nee.
- **Leverancier (koppeling)** – een leverancier uit de lijst met leveranciers.

**Uniek**: bij elk veld behalve een keuzevakje kies je *Niet uniek*, *Uniek in dit sjabloon* of *Uniek over alle sjablonen*. Bij opslaan controleert TicketFox dan of de waarde al bij een ander asset staat, ook bij gearchiveerde. Handig voor serienummers en IMEI-nummers.

Bewerk je een bestaand veld (label, waarden, uniek) en wordt het ook in andere soorten gebruikt, dan zie je daarvan een waarschuwing. De wijziging geldt overal.

## Dataset

Een dataset is een tabel met eigen kolommen. Kolommen voeg je toe met **Kolom toevoegen**; per kolom kies je een naam en een soort: *Tekst*, *Getal*, *Datum*, *Vinkje* of *Keuzelijst*. Een dataset kun je in meerdere soorten gebruiken via **Bestaande dataset hergebruiken** onderaan het menu Blok toevoegen. Kolommen wijzigen geldt dan voor alle soorten met die dataset; ingevulde waarden blijven bewaard. Per middel passen er maximaal 500 regels in een dataset.

Een dataset haal je van de kaart met het prullenbakje in de kop van het blok (*Dataset van deze kaart halen*). De dataset zelf blijft bestaan en is via **Bestaande dataset hergebruiken** weer toe te voegen. Met het potloodje naast de naam (*Dataset hernoemen*) hernoem je de dataset. Klik op een kolom (*Kolom bewerken*) om naam, soort of keuzewaarden van die kolom aan te passen. Een dataset kan maar één keer in hetzelfde sjabloon staan. Behandelaars vullen de regels op de assetkaart in met **Regel toevoegen**.

## Nummering

- **Automatisch middel-ID toewijzen** – aan: TicketFox kent bij opslaan zelf een middel-ID toe. Uit: de behandelaar vult het middel-ID zelf in.
- **Prefix** – de vaste tekst voor het nummer, bijvoorbeeld `PC-{YY}`. Met `{YY}`, `{YYYY}` of `{MM}` lopen jaartal en maand vanzelf mee.
- **Lengte volgnummer** en **Startwaarde** – bepalen het volgnummer. Onder *Voorbeeld* zie je direct het resultaat, bijvoorbeeld `PC-260001`.

## Samenvatting

De samenvatting is een korte tekst die bij het asset in overzichten en zoekresultaten staat. Je typt die zelf en voegt velden in met **Veld invoegen**, op de plek van de cursor. Voorbeeld: `SN: {Serienummer} - {Model}`. Is een veld leeg, dan valt het weg samen met de tekst ervoor.

## Omschrijving in de selfserviceportal

Aanmelders zien hun assets in de selfserviceportal onder *Mijn objecten*: het middel-ID vet, met daaronder een omschrijving. Standaard is dat de samenvatting. Met **Omschrijving SSP instellen** in het blok **Algemeen** stel je per middelsoort een eigen, begrijpelijke tekst in, net als de samenvatting met **Veld invoegen**, bijvoorbeeld `{Merk} {Model}`. Klik op **Omschrijving instellen** en daarna op **Publiceren**. Leeg = de samenvatting.

In hetzelfde venster vink je **Dit assettype niet weergeven in de selfserviceportal** aan voor soorten die aanmelders niet hoeven te zien, zoals servers of licenties. In het blok Algemeen staat dan *SSP: niet weergegeven*; anders zie je daar de ingestelde tekst achter *SSP:*. Zie [Assets tonen in de selfserviceportal (Mijn objecten)](/nl/assets/assets-in-portal).

## Middelsoort archiveren of verwijderen

- **Middelsoort archiveren** – de soort is niet meer te kiezen bij nieuwe assets. Bestaande assets blijven gewoon bestaan; je kunt ervoor kiezen ze ook te archiveren. Herstellen kan altijd.
- **Verwijderen** – kan alleen als er geen assets van die soort zijn. De velden blijven in de bibliotheek.

Bij **Middelsoort archiveren** vraagt TicketFox om een **Reden voor archiveren**. Heeft de soort assets, dan kun je in hetzelfde venster **Ook alle … assets van deze soort archiveren** aanvinken. Een gearchiveerde soort haal je terug met **De-archiveren**; zijn assets blijven dan gearchiveerd. Zie [Assets archiveren, de-archiveren en verwijderen](/nl/assets/archive-and-delete).

## Middelsoorten naar een andere omgeving

Met de knopjes *Middelsoorten exporteren* en *Middelsoorten importeren* boven de lijst Middelsoorten zet je middelsoorten met hun indeling, velden en datasets over naar een andere omgeving, bijvoorbeeld van acceptatie naar productie. Zie [Middelsoorten exporteren en importeren naar een andere omgeving](/nl/assets/export-import-asset-types).

## Tips

- Per middelsoort kun je in rechtengroepen een eigen recht geven (*Middelsoort: naam*), bovenop het algemene recht *Assets*. Zie [Rechten per middelsoort: wie mag welke assets zien en wijzigen](/nl/assets/permissions-per-asset-type). Zo kunnen telefoniebeheerders bijvoorbeeld alleen mobiele telefoons wijzigen.
- Wissel je naar een andere soort terwijl er nog niet-gepubliceerde wijzigingen zijn, dan vraagt TicketFox of je die eerst wilt opslaan.
- Maak velden alleen verplicht als behandelaars de waarde bij het aanmaken echt weten.

## Zie ook

- [Assets aanmaken, toewijzen en koppelen](/nl/assets/create-and-link)
- [Status van assets automatisch bepalen op basis van storingen](/nl/assets/automatic-status)
- [Rechtengroepen: bepalen wie wat mag](/nl/people/permission-groups)
- [Functies (modules) aan- of uitzetten](/nl/getting-started/modules)
