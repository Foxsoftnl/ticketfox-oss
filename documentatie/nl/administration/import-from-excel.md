---
title: "Personen, organisaties, vestigingen, leveranciers en assets importeren uit Excel of CSV"
description: "Veel kaarten in één keer vastleggen of bijwerken vanuit een Excel- of CSV-bestand: kolommen toewijzen, eerst een voorbeeld bekijken, foutregels oplossen en een import zo nodig ongedaan maken."
source: "importeren-uit-excel-of-csv"
---

# Personen, organisaties, vestigingen, leveranciers en assets importeren uit Excel of CSV

Heb je veel personen, organisaties, vestigingen, leveranciers of assets vast te leggen, bijvoorbeeld bij de overstap vanuit een ander systeem, dan hoef je ze niet een voor een aan te maken. Je importeert ze in één keer uit een Excel- of CSV-bestand. Voordat er iets wordt opgeslagen, zie je per regel wat er gaat gebeuren. Ging er toch iets mis, dan maak je de import weer ongedaan.

## Voordat je begint

- Je hebt het recht *Aanmaken* nodig om nieuwe kaarten te importeren en *Schrijven* om bestaande kaarten bij te werken, op het onderdeel dat je importeert (rechtengroep, onderdeel Relaties of Asset Management).
- Importeer in deze volgorde: eerst **organisaties**, dan **vestigingen**, dan **personen** en **leveranciers**, en als laatste **assets**. Een import zoekt gekoppelde kaarten (zoals de organisatie van een persoon) op naam op; die moeten dan al bestaan.
- Behandelaars importeer je niet. Elke behandelaar telt mee voor de licentie; maak ze aan zoals beschreven in [Nieuwe behandelaar toevoegen en uitnodigen](/nl/people/add-operator).

## Waar vind je het

- Hoofdmenu (TicketFox-logo) → **Modules → Ondersteunende bestanden** → blok **Importeren** → *Personen*, *Organisaties*, *Vestigingen* of *Leveranciers*.
- Hoofdmenu → **Modules → Asset Management** → blok **Importeren** → *Assets*.

De import opent in een eigen tabblad. Je kunt ondertussen gewoon in andere tabbladen doorwerken.

## Het bestand

- Een Excel-bestand (.xlsx, het eerste blad) of een CSV-bestand (gescheiden door puntkomma, komma of tab).
- De **eerste regel** bevat de kolomnamen. Elke volgende regel is één kaart.
- Download op de eerste stap het **voorbeeldbestand** (knop *Excel* of *CSV*). Daarin staan alle kolommen en één voorbeeldregel. Je kunt het als basis gebruiken.
- Onder **Wat kun je importeren** zie je per kolom of hij verplicht is en wat erin moet: ja/nee, een datum (bv. 31-12-2026), een keuze uit een vaste lijst of de naam van een bestaande kaart.
- Kolommen die je niet nodig hebt, laat je weg of zet je later op *Niet importeren*.

## Stap voor stap

1. **Bestand kiezen.** Sleep het bestand naar het vak *Bestand kiezen* of klik erop. Bij assets kies je eerst de **Assetsoort**: je importeert steeds assets van één soort, met de velden van het sjabloon van die soort.
2. **Kolommen toewijzen.** TicketFox stelt per kolom zelf een veld voor op basis van de kolomnaam. Controleer dit in de kolom *Importeren als* en pas aan waar nodig. Kies *Niet importeren* voor kolommen die je wilt overslaan. Bij *Voorbeeld* zie je de eerste waarden uit je bestand.
3. **Bestaande kaarten.** Kies bij **Herkennen op** aan welk veld TicketFox ziet dat een kaart al bestaat, en bij **Wat doen** of je nieuwe kaarten toevoegt, bestaande bijwerkt, of beide (zie hieronder).
4. **Voorbeeld bekijken.** TicketFox laat per regel zien wat er gaat gebeuren. Er is dan nog niets opgeslagen. Met *Terug* pas je de toewijzing aan.
5. **Importeren.** Klik op **Importeren**. Een balk toont de voortgang; met *Stoppen* breek je af na het stuk dat op dat moment verwerkt wordt. Daarna zie je het **Resultaat** met de aantallen en alle regels met een fout.

## Bestaande kaarten herkennen

| Onderdeel | Herkennen op |
| --- | --- |
| Personen | E-mailadres, inlognaam, inlognaam netwerk of het persoonsnummer |
| Organisaties | Naam of het organisatienummer |
| Vestigingen | Naam (binnen de organisatie, als die in het bestand staat) |
| Leveranciers | Naam of debiteurennummer |
| Assets | Middel-ID, of een veld als serienummer of naam |

Hoofdletters en spaties aan het begin of eind maken voor het herkennen niet uit. Bij **Wat doen** kies je:

- **Nieuwe toevoegen en bestaande bijwerken** – de gewone keuze.
- **Alleen nieuwe toevoegen (bestaande overslaan)** – bestaande kaarten worden overgeslagen en blijven zoals ze zijn.
- **Alleen bestaande bijwerken (nieuwe overslaan)** – regels die niet bij een bestaande kaart horen, worden overgeslagen.

Bij bijwerken verandert alleen wat in het bestand staat. Een **lege cel laat de bestaande waarde staan**.

## Het voorbeeld en foutregels

Per regel zie je het resultaat:

- **Nieuw** – er wordt een nieuwe kaart aangemaakt.
- **Bijwerken** – een bestaande kaart wordt gewijzigd; per veld zie je de oude en de nieuwe waarde.
- **Ongewijzigd** – de kaart bestaat al en het bestand verandert niets.
- **Overgeslagen** – bijvoorbeeld omdat je alleen nieuwe kaarten toevoegt, of (bij assets) omdat de regel bij een andere soort hoort.
- **Fout** – met de reden, bijvoorbeeld een onbekende organisatie, een verplicht veld dat leeg is, een ongeldige datum of een regel die dubbel in het bestand staat.

Klik op de knoppen boven de tabel (bv. *Fout 3*) om alleen die regels te zien. Een regel met een fout wordt bij het importeren **overgeslagen**; de andere regels gaan gewoon door. Verbeter de foutregels in je bestand en importeer het opnieuw: kaarten die al goed zijn binnengekomen, worden dan herkend en niet dubbel aangemaakt.

Gekoppelde kaarten (organisatie, vestiging, manager, leverancier) worden op **naam** opgezocht; een persoon ook op e-mailadres of nummer. Bestaat de naam niet, of zijn er meerdere kaarten met die naam, dan wordt de regel een foutregel. TicketFox maakt nooit zelf een ontbrekende organisatie of vestiging aan. Bestaan er meerdere vestigingen met dezelfde naam, neem dan ook de kolom *Organisatie* op.

## Assets importeren

- De kolommen sluiten aan op **Assetoverzicht → Exporteren**. Zo kun je een export aanpassen in Excel en weer importeren.
- **Middel-ID** mag leeg blijven als de soort automatisch nummert; nieuwe assets krijgen dan het volgende nummer.
- **Soort** is een controle: regels van een andere soort worden overgeslagen. Zo kun je een export met meerdere soorten per soort importeren.
- **Status**: *Operationeel* of *Niet operationeel*. Staat de status in het bestand, dan wordt hij bij die asset niet meer automatisch bepaald.
- **Toegewezen aan**: de naam van een persoon, vestiging (eventueel *Vestiging – Locatie*) of organisatie. Meerdere scheid je met een puntkomma. Bestaande toewijzingen blijven staan.
- Een veld met een vaste keuzelijst accepteert alleen waarden uit die lijst; een leverancier moet al bestaan.

## Import ongedaan maken

Direct na het importeren staat onder het resultaat de knop **Import ongedaan maken**. Ook later kan het nog: op de eerste stap van het importtabblad staat het blok **Eerdere imports** met datum, wie, het bestand en de aantallen, met per import *Ongedaan maken*.

- **Nieuw aangemaakte kaarten** worden verwijderd. Is zo'n kaart sindsdien ergens aan gekoppeld (bv. als aanmelder van een melding of als toegewezen persoon van een asset) of door iemand gewijzigd, dan wordt hij **gearchiveerd** in plaats van verwijderd.
- **Bijgewerkte velden** krijgen hun oude waarde terug. Een veld dat iemand na de import nog heeft gewijzigd, blijft zoals het is.
- Na afloop zie je wat er is verwijderd, gearchiveerd en teruggezet, met een toelichting bij kaarten die niet (helemaal) terug konden.

## Logboek

Elke kaart die een import aanmaakt of wijzigt, staat in de geschiedenis van die kaart en in het **Auditlog**, met bij *Via* de bron **Import** en de naam van het bestand. Bij assets staat in de geschiedenis ook de regel *Geïmporteerd*.

## Veelvoorkomende problemen

- **Vreemde tekens (Ã© in plaats van é)** – komt niet voor bij Excel-bestanden. Bij CSV herkent TicketFox zowel UTF-8 als de standaardcodering van Excel; zie je het toch, sla het bestand dan op als *CSV UTF-8* of als .xlsx.
- **Elke regel wordt een nieuwe kaart** – de kolom bij *Herkennen op* is niet toegewezen of bevat andere waarden dan in TicketFox (bv. een ander e-mailadres).
- **Voorloopnullen weg (bv. telefoonnummer 612…)** – Excel heeft de kolom als getal opgeslagen. Zet de kolom in Excel op *Tekst* en vul de waarden opnieuw in, of gebruik CSV.
- **"Onbekende organisatie"** – importeer eerst de organisaties, of controleer of de naam precies overeenkomt met de naam in TicketFox.
- **Knop Voorbeeld bekijken werkt niet** – er is nog geen kolom toegewezen, of een verplicht veld voor nieuwe kaarten heeft geen kolom (dat staat rood onder *Bestaande kaarten*).

## Zie ook

- [Personen, organisaties en vestigingen aanmaken](/nl/people/people-organisations-sites)
- [Assets aanmaken, toewijzen en koppelen](/nl/assets/create-and-link)
- [Checklist: een nieuwe TicketFox-omgeving inrichten](/nl/getting-started/new-environment-checklist)
