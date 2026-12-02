---
title: "Een wijziging aanmaken: eenvoudig of uitgebreid"
description: "Wanneer je een eenvoudige of een uitgebreide wijziging gebruikt, hoe je er een aanmaakt (ook vanuit een melding, een probleem of het portaal) en wat er op de wijzigingskaart staat."
source: "wijzigingen-aanmaken"
---

# Een wijziging aanmaken: eenvoudig of uitgebreid

Met wijzigingsbeheer leg je vast wat er aan jullie ICT-omgeving verandert, wie het goedkeurt en wanneer het wordt uitgevoerd. TicketFox kent twee soorten wijzigingen. Een **eenvoudige wijziging** is bedoeld voor kleine, voorspelbare aanpassingen, zoals extra rechten of een standaardinstallatie. Een **uitgebreide wijziging** gebruik je voor grotere trajecten met meerdere fasen, activiteiten en goedkeuringen, zoals een serververvanging of een nieuwe applicatie.

## Voordat je begint

- De functie *Wijzigingsbeheer* staat aan (Instellingen → Functionele instellingen → Functies (aan/uit)). Zie [Functies (modules) aan- of uitzetten](/nl/getting-started/modules).
- Je hebt in je rechtengroep onder **Wijzigingsbeheer** het recht *Aanmaken* op **Wijzigingen (behandelaar wijzigingen)**. Om een bestaande wijziging aan te passen heb je *Schrijven* nodig.
- Werk je vaak met dezelfde soort wijziging, maak dan eerst een wijzigingssjabloon. Zie [Wijzigingssjablonen maken](/nl/changes/templates).

## Eenvoudig of uitgebreid?

| Soort | Fasen | Geschikt voor |
| --- | --- | --- |
| Eenvoudige wijziging | Aanvraag → In uitvoering → Gesloten | Kleine, vaste aanpassingen. Afronden doe je met de vinkjes **Gestart**, **Geïmplementeerd** en **Gesloten**. |
| Uitgebreide wijziging | Aanvraag → (Acceptatie → Evaluatie acceptatie) → In uitvoering → (Evaluatie) → Gesloten | Grotere trajecten. Elke fase wordt goedgekeurd voordat de volgende begint. De fasen tussen haakjes zet je per wijziging aan of uit. |

Een wijziging die niet doorgaat, wordt **Afgewezen**. Hoe de fasen werken, lees je in [Fasen van een wijziging goedkeuren, afwijzen of heropenen](/nl/changes/phases-and-approval).

## Stap voor stap

1. Kies Hoofdmenu (TicketFox-logo) → **Nieuw ▸ Wijziging** voor een eenvoudige wijziging. Via Hoofdmenu → **Modules** → **Wijzigingsbeheer** kies je onder *Nieuw* tussen **Eenvoudige wijziging** en **Uitgebreide wijziging**.
2. Bovenaan de kaart kun je de soort nog wisselen zolang de wijziging niet is opgeslagen.
3. Kies eventueel een **Sjabloon**. De kaart wordt dan opnieuw gevuld met de gegevens van het sjabloon. Je ziet alleen sjablonen van de gekozen soort.
4. Vul de **Aanvrager** en de **Korte omschrijving** in (verplicht) en beschrijf in het **Verzoek** wat er moet gebeuren.
5. Vul onder *Details* de **Soort**, **Categorie** en **Subcategorie** in. Bij een uitgebreide wijziging bepaal je hier ook **Met acceptatiefase** en **Met evaluatiefase**.
6. Kies onder *Object/locatie* het **Object** of de **Vestiging** waar de wijziging over gaat.
7. Vul onder *Planning* **Impact** en **Urgentie** in. De **Prioriteit** volgt dan uit de prioriteitenmatrix. Zet **Noodwijziging** aan voor een spoedwijziging; die krijgt een rood label en staat rood in de wijzigingsagenda. Kies de **Coördinator**.
8. Bij een eenvoudige wijziging vul je ook de **Geplande startdatum** en **Geplande implementatiedatum** in, of vink je **Z.s.m.** aan als er geen vaste datum is. Bij een uitgebreide wijziging staan de planningsdatums op het tabblad **Beheer**.
9. Klik op **Opslaan**. De wijziging krijgt een nummer en staat in de fase *Aanvraag*.

## De tabbladen van de wijzigingskaart

- **Algemeen** – aanvrager, details, planning, afhandeling, het verzoek en de tijdlijn met acties.
- **Activiteiten** – de wijzigingsactiviteiten, bij een uitgebreide wijziging gegroepeerd per fase. Zie [Wijzigingsactiviteiten en autorisaties](/nl/changes/activities).
- **Planner** – alleen bij een uitgebreide wijziging: de activiteiten als balken in de tijd. Sleep een balk om hem te verplaatsen of sleep de rechterrand om de duur te wijzigen.
- **Beheer** – data van aanvraag, autorisatie, implementatie en evaluatie, **Autorisatie door** (behandelaarsgroep of behandelaar die mag goedkeuren), bestede tijd en kosten, en **Opmerkingen**.
- **Traject** – elke faseovergang met wie hem goedkeurde, afwees of heropende, in welke rol en wanneer.
- **Koppelingen** – meldingen, problemen en bekende fouten, kennisitems, activiteiten en afspraken.
- **Impact/Risico/Communicatie** – betrokkenen intern en extern, **Nieuwe applicatie**, risico's, communicatie en het terugvalscenario.
- **Test en acceptatie** – gevolgde testwerkwijze, wie heeft getest, hoe en door wie is geaccepteerd, en of er bekende fouten zijn.

Welke velden zichtbaar of verplicht zijn, stelt een beheerder in. Zie [Wijzigingsbeheer instellen: algemeen, velden en opzoeklijsten](/nl/changes/settings).

## Een wijziging vanuit een melding

Blijkt een melding om een wijziging te vragen, maak de wijziging dan vanuit de melding aan:

1. Open de melding en kies **Aanmaken** → **Eenvoudige wijziging** of **Uitgebreide wijziging**. Dit kan ook op het tabblad **Koppelingen → Wijzigingen** van de melding met **Nieuwe eenvoudige wijziging** of **Nieuwe uitgebreide wijziging**.
2. De nieuwe wijziging neemt de korte omschrijving, aanvrager, categorie, subcategorie, impact, urgentie, prioriteit en het object van de melding over. Het verzoek van de melding komt in het verzoek, met de regel *Gekopieerd van melding …*.
3. Sla de wijziging op. De melding wordt gekoppeld met de relatie *Opgelost*; in de tijdlijn van de melding staat *Wordt opgelost met wijziging …*.

## Een wijziging vanuit een probleem

Op een probleem kies je **Aanmaken** → **Eenvoudige wijziging** of **Uitgebreide wijziging**. De wijziging neemt de korte omschrijving, categorie, subcategorie, impact, urgentie, prioriteit, het object en de probleemomschrijving over, met de regel *Aangemaakt vanuit probleem …*. Na opslaan is het probleem gekoppeld als *Opgelost door deze wijziging*.

## Een wijziging vanuit de selfserviceportal

Een formulier in de selfserviceportal kan bij indienen een **eenvoudige wijziging** aanmaken, bijvoorbeeld voor extra rechten. Op het formulier kies je welke soort, categorie, behandelaarsgroep, coördinator en welk wijzigingssjabloon de wijziging krijgt. Moet de manager eerst akkoord geven, dan maakt TicketFox in de aanvraagfase een autorisatieactiviteit *Akkoord leidinggevende* aan. Na akkoord gaat de wijziging door naar *In uitvoering*; na afwijzen wordt de wijziging afgewezen.

De aanvrager ziet de wijziging in het portaal onder **Mijn aanvragen**, met de status, de fase, de soort en de geplande datum.

## Archiveren

Met **Meer → Archiveren** haal je een wijziging uit de overzichten. Daarvoor heb je het recht *Archiveren* nodig. Een gearchiveerde wijziging is alleen te lezen. Met **Meer → De-archiveren** zet je hem terug.

## Veelvoorkomende problemen

- **"Vul een korte omschrijving in."** – de korte omschrijving is altijd verplicht.
- **Een veld heeft een rood sterretje of geeft een melding als "Vul … in."** – dat veld is in de instellingen verplicht gemaakt.
- **Het menu Aanmaken op de melding toont geen wijziging** – je hebt het recht *Aanmaken* op Wijzigingen niet, of de functie Wijzigingsbeheer staat uit.
- **Het sjabloon staat niet in de lijst** – het sjabloon hoort bij de andere soort wijziging of is gearchiveerd.

## Zie ook

- [Fasen van een wijziging goedkeuren, afwijzen of heropenen](/nl/changes/phases-and-approval)
- [Wijzigingsactiviteiten en autorisaties](/nl/changes/activities)
- [Meldingen, problemen en kennisitems koppelen aan een wijziging](/nl/changes/links)
- [Wijzigingssjablonen maken](/nl/changes/templates)
- [Diensten en formulieren maken in de selfserviceportal](/nl/self-service-portal/services-and-forms)
- [Akkoord van de manager bij aanvragen](/nl/self-service-portal/manager-approval)
