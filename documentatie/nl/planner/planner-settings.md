---
title: "Planbord inrichten: rollen, dagindelingen en instellingen"
description: "Voordat je met het planbord werkt, leg je vast welke rollen er zijn (zoals dienst of vrij), welke dagindelingen je gebruikt en wat de standaard voor iedere behandelaar is."
source: "planning-planbord-inrichten"
---

# Planbord inrichten: rollen, dagindelingen en instellingen

Op het planbord heeft elke behandelaar per dag een dagindeling: een of meer tijdvakken (segmenten) met een rol, bijvoorbeeld *Dienst* van 08:30 tot 12:30 en *Vrij* in de middag. De rollen bepalen de kleur op het planbord en of iemand dan aanwezig is. De dagindelingen zijn de vaste blokken waaruit je een rooster samenstelt. Je richt dit één keer in; daarna roosteren planners met een paar klikken.

## Voordat je begint

- Je hebt het recht **Rollen, dagindelingen en instellingen planbord** nodig.
- Zet bij elke behandelaarsgroep die op het planbord moet staan de taak *Zichtbaar op planbord* aan. Dat doe je op de kaart van de behandelaarsgroep.
- Werk in deze volgorde: eerst rollen, dan dagindelingen, dan de standaarddagindeling.

## Stap 1: rollen maken

1. Ga naar Hoofdmenu (TicketFox-logo) → **Nieuw ▸ Planbord ▸ Rol**. Het overzicht vind je onder **Overzicht ▸ Planbord ▸ Rollen (planbord)**.
2. Vul in de kaart in:
    - **Naam** – bijvoorbeeld Dienst, Bereikbaarheidsdienst, Vrij of Ziek. De naam moet uniek zijn.
    - **Korte omschrijving** – optioneel.
    - **Kleur** – de kleur van de balk op het planbord.
    - **Gearceerd tonen** – de balk gestreept tonen, handig om afwezigheid te laten opvallen.
    - **Beschikbaarheid** – *Aanwezig* of *Afwezig*. Een tijdvak met een afwezige rol telt niet als dienst. Dat gebruikt TicketFox Mobiel bijvoorbeeld om pushmeldingen alleen tijdens de dienst te sturen.
3. Kies bij **Beschikbaar voor** *Alle behandelaarsgroepen*, of zet het vinkje uit en kies de groepen.
4. Sla op.

## Stap 2: dagindelingen maken

1. Ga naar Hoofdmenu → **Nieuw ▸ Planbord ▸ Dagindeling**. Het overzicht vind je onder **Overzicht ▸ Planbord ▸ Dagindelingen**.
2. Vul een unieke **Naam** in, bijvoorbeeld Vroege dienst, en eventueel een **Korte omschrijving**.
3. Stel bij **Segmenten** per tijdvak de begintijd, de eindtijd en de rol in. Met **Segment toevoegen** voeg je een tijdvak toe, met het prullenbakje verwijder je er een. Een dagindeling heeft minimaal 1 en maximaal 12 segmenten. Bovenaan zie je een voorbeeld van de balk.
4. Kies bij **Beschikbaar voor** voor welke behandelaarsgroepen de dagindeling te kiezen is.
5. Sla op.

In het overzicht zie je per dagindeling de begintijd van het eerste en de eindtijd van het laatste segment.

## Stap 3: de standaard en de weergave instellen

1. Ga naar Hoofdmenu → **Instellingen** → **Module-instellingen → Planbord → Algemeen**.
2. Blok **Standaarddagindeling**: stel de **Segmenten** in en kies de **Werkdagen**. Dit geldt voor iedere behandelaar op die dagen, zolang er geen blokrooster of andere dagindeling voor hem is ingeroosterd.
3. Blok **Weergave**:
    - **Standaard zichtbare tijd** – *Openingstijden (servicewindow)* of *Eigen tijden*. Bij openingstijden loopt een dag op het planbord van de vroegste begintijd tot de laatste eindtijd van de standaard servicewindows. Zijn die er niet, dan gelden de werktijden uit *Land en taal*. Een dienst over de hele openingstijd vult dan precies de cel.
    - **Gereedgemelde meldingen op het planbord tonen** – standaard uit.
    - **Standaard servicewindows op het planbord tonen (Servicewindow-beheer)** – standaard aan.
4. Sla op.

Behandelaars kunnen op het planbord zelf een andere zichtbare tijd kiezen. Dat geldt dan alleen voor henzelf.

## Hoe TicketFox de dagindeling van een dag bepaalt

1. Is er voor die behandelaar op die dag iets ingeroosterd op het planbord (een uitzondering), dan geldt dat.
2. Anders: heeft de behandelaar een blokrooster, dan geldt de dagindeling uit het blokrooster.
3. Anders: is het een van de werkdagen uit de standaarddagindeling, dan geldt de standaarddagindeling. Op de andere dagen is hij niet ingeroosterd.

## Veelvoorkomende problemen

- **Segmenten mogen elkaar niet overlappen.** – een segment begint voordat het vorige is afgelopen. Pas de tijden aan.
- **Segment …–…: de eindtijd moet na de begintijd liggen.** – een segment eindigt op of vóór zijn begintijd. Een segment over middernacht kan niet; splits het over twee dagen.
- **Een dagindeling staat niet in de keuzelijst op het planbord** – hij is niet beschikbaar voor de behandelaarsgroep van die rij. Pas *Beschikbaar voor* aan.

## Zie ook

- [Werken met het planbord: meldingen en afspraken inplannen](/nl/planner/using-the-planner)
- [Roosters op het planbord: dagindeling per dag en blokrooster](/nl/planner/schedules)
- [Werktijden, feestdagen en servicewindows](/nl/tickets/working-hours)
- [Behandelaarsgroepen en automatisch toewijzen](/nl/people/operator-groups)
- [Rechtengroepen: bepalen wie wat mag](/nl/people/permission-groups)
