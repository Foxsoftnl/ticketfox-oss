---
title: "Wijzigingsbeheer instellen: algemeen, velden en opzoeklijsten"
description: "De instellingen van wijzigingsbeheer: registratie van tijd en kosten, standaardwaarden voor nieuwe wijzigingen, de status per fase, wie fasen mag goedkeuren, zichtbare en verplichte velden en de opzoeklijsten."
source: "wijzigingen-instellingen"
---

# Wijzigingsbeheer instellen: algemeen, velden en opzoeklijsten

Elke organisatie werkt anders met wijzigingen. In de instellingen van wijzigingsbeheer bepaal je wat er op de wijzigings- en activiteitkaart staat, welke waarden een nieuwe wijziging krijgt en wie fasen mag goedkeuren.

## Voordat je begint

- Je hebt onder **Wijzigingsbeheer** het recht **Wijzigingssjablonen en instellingen wijzigingsbeheer** (*Lezen* om te bekijken, *Schrijven* om te wijzigen).
- De functie *Wijzigingsbeheer* staat aan.

## Waar vind je het

Hoofdmenu → **Instellingen** → **Module-instellingen → Wijzigingsbeheer**. Daar staan **Algemeen**, **Velden**, **Nummering wijzigingen**, **Nummering activiteiten** en **Opzoeklijsten**. Via Hoofdmenu → **Modules** → **Wijzigingsbeheer** vind je dezelfde instellingen onder *Instellingen*.

## Algemeen

Instellingen → Module-instellingen → Wijzigingsbeheer → **Algemeen**:

| Blok | Instelling | Wat het doet |
| --- | --- | --- |
| Registratie | Bestede tijd registreren bij wijzigingen (tijdregistratie) | Toont het veld Bestede tijd op de wijziging. Standaard aan. |
| Registratie | Kosten registreren bij wijzigingen | Toont het veld Kosten. Standaard aan. |
| Registratie | Begroting (begrote tijd en kosten) registreren | Toont Begrote tijd en Begrote kosten. Standaard aan. |
| Registratie | Activiteiten: bestede tijd registreren | Toont Bestede tijd op activiteiten. Standaard aan. |
| Nieuwe wijzigingen | Evaluatiefase standaard aan bij uitgebreide wijzigingen | Of *Met evaluatiefase* op een nieuwe uitgebreide wijziging aan staat. Standaard aan. |
| Nieuwe wijzigingen | Standaard coördinator | *De behandelaar die de wijziging aanmaakt* (standaard), een vaste behandelaar, of geen. |
| Nieuwe wijzigingen | Standaard behandelaarsgroep | De groep die een nieuwe wijziging krijgt. |
| Status per fase | Wijzigingsaanvraag, Acceptatie, Evaluatie acceptatie, In uitvoering, Evaluatie | De status die een wijziging krijgt als hij die fase ingaat, ook bij heropenen. Standaard *Nieuw*, *In behandeling* en bij Evaluatie *Uitgevoerd*. Met *— Niet wijzigen —* blijft de status staan. |
| Fasen goedkeuren | De coördinator van de wijziging mag goedkeuren | Standaard aan. |
| Fasen goedkeuren | De behandelaar bij "Autorisatie door" mag goedkeuren | Standaard aan. |
| Fasen goedkeuren | Leden van de behandelaarsgroep bij "Autorisatie door" mogen goedkeuren | Standaard aan. |
| Fasen goedkeuren | Fase pas goedkeuren als alle activiteiten van die fase klaar zijn | Standaard aan. |
| Fasen goedkeuren | Reden verplicht bij afwijzen | Standaard aan. |

Behandelaars met het recht **Wijzigingscoördinator** mogen altijd goedkeuren en afwijzen, ongeacht deze instellingen. Een wijzigingssjabloon gaat voor de standaardwaarden bij *Nieuwe wijzigingen*.

## Velden

Instellingen → Module-instellingen → Wijzigingsbeheer → **Velden**. Per soort (*Eenvoudige wijziging*, *Uitgebreide wijziging*, *Activiteiten*) stel je per veld in:

- **Zichtbaar** – een verborgen veld staat niet op de kaart, wordt niet opgeslagen en is nooit verplicht.
- **Verplicht** – *Niet verplicht*, *Altijd verplicht* of *Verplicht bij sluiten / afronden*. Dat laatste geldt bij het sluiten van de wijziging (of het goedkeuren van de laatste fase) en bij het afronden of akkoord geven van een activiteit.

Velden die bij *Algemeen* zijn uitgeschakeld, zoals Kosten, kun je hier niet aanzetten. Bij *Z.s.m.* zijn geplande datums nooit verplicht.

## Opzoeklijsten

Onder **Opzoeklijsten** beheer je de keuzelijsten:

- **Soort wijziging** – bijvoorbeeld Standaard, Normaal of Nood.
- **Status wijziging** – met het vinkje *Betekent gesloten (wordt gezet bij sluiten)* voor de status die een gesloten of afgewezen wijziging krijgt.
- **Status activiteit** – met het vinkje *Betekent afgerond*: kies je die status op een activiteit, dan wordt de activiteit afgerond.

Impact, urgentie en prioriteit komen uit dezelfde lijsten als bij meldingen. De prioriteit volgt uit de prioriteitenmatrix van meldingenbeheer.

## Nummering

Hoe wijzigingen en activiteiten worden genummerd, stel je in bij **Nummering wijzigingen** en **Nummering activiteiten**. Dat werkt hetzelfde als bij meldingen; zie [Meldingnummering aanpassen](/nl/tickets/numbering).

## Veelvoorkomende problemen

- **Een veld is niet aan te vinken bij Velden** – het staat uit bij Wijzigingsbeheer → Algemeen. Zet het daar eerst aan.
- **Een status bij Status per fase heeft "(niet in de lijst)"** – die status bestaat niet in de opzoeklijst Status wijziging. Voeg hem toe of kies een andere; zolang hij ontbreekt, verandert de status niet.

## Zie ook

- [Fasen van een wijziging goedkeuren, afwijzen of heropenen](/nl/changes/phases-and-approval)
- [Bestede tijd en kosten bij wijzigingen en problemen](/nl/changes/time-and-costs)
- [Wijzigingssjablonen maken](/nl/changes/templates)
- [Rechtengroepen: bepalen wie wat mag](/nl/people/permission-groups)
- [Prioriteitenmatrix en doorlooptijden (SLA)](/nl/tickets/priority-matrix)
