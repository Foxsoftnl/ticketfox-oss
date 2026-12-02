---
title: "Werktijden, feestdagen en servicewindows"
description: "Werkdagen, werktijden, feestdagen en sluitingsdagen bepalen hoe TicketFox streefdatums berekent. Servicewindows zijn vaste onderhoudsvensters die op het planbord staan."
source: "KI 000031, beheer-aanvulling-ki-000031-feestdagen, planning-aanvulling-ki-000031-servicewindows"
---

# Werktijden, feestdagen en servicewindows

Streefdatums tellen alleen werktijd mee. Een melding met een doorlooptijd van één werkdag die vrijdagmiddag binnenkomt, hoeft dus niet zaterdag klaar te zijn. Daarvoor moet TicketFox weten wanneer jullie werken en op welke dagen jullie dicht zijn. Daarnaast leg je in servicewindows vaste momenten voor onderhoud vast, zodat planners ze op het planbord zien.

## Voordat je begint

- Je hebt het recht **Algemene instellingen** nodig.
- Houd de openingstijden van de servicedesk en de geplande sluitingsdagen bij de hand.

## Werktijden instellen

1. Ga naar Hoofdmenu (TicketFox-logo) → **Instellingen** → **Functionele instellingen → Land en taal**.
2. Controleer in het blok **Land en taal** de **Tijdzone** (standaard Europe/Amsterdam), de **Eerste dag van de week** en de **Valuta** voor kosten en uurtarieven.
3. Kies in het blok **Werktijden (voor streefdatums en SLA)**:
    - **Werkdagen** – standaard ma t/m vr.
    - **Begin werkdag** – standaard 08:30.
    - **Einde werkdag** – standaard 17:00.
4. Sla op.

## Feestdagen en sluitingsdagen

Op deze dagen telt de doorlooptijd niet mee. Is de oplostijd twee werkdagen en is maandag een feestdag, dan schuift de streefdatum een dag op.

- **Nederlandse feestdagen automatisch** – standaard aan. Dit zijn Nieuwjaarsdag, Pasen, Koningsdag, Hemelvaartsdag, Pinksteren en Kerst. TicketFox berekent de data zelf per jaar.
- **Bevrijdingsdag (5 mei)** – *Werkdag*, *Vrij om de 5 jaar (2025, 2030, …)* (standaard) of *Elk jaar vrij*.
- **Goede Vrijdag vrij** – standaard uit.
- **Eigen sluitingsdagen** – voeg per dag een regel toe met **Datum** en **Omschrijving**, bijvoorbeeld een brugdag of een studiedag.

### Welke feestdagen precies

Met **Nederlandse feestdagen automatisch** telt TicketFox deze dagen als vrij:

- Nieuwjaarsdag (1 januari)
- Eerste en tweede paasdag
- Koningsdag (27 april; valt die op een zondag, dan zaterdag 26 april)
- Hemelvaartsdag
- Eerste en tweede pinksterdag
- Eerste en tweede kerstdag (25 en 26 december)

De keuzes **Bevrijdingsdag (5 mei)** en **Goede Vrijdag vrij** zie je alleen als *Nederlandse feestdagen automatisch* aan staat. Zet je die schakelaar uit, dan telt TicketFox alleen nog de **Eigen sluitingsdagen**. Zo kun je ook een volledig eigen lijst bijhouden, bijvoorbeeld als jullie niet in Nederland werken.

Een eigen sluitingsdag zonder omschrijving telt gewoon mee als gesloten dag. Sluitingsdagen hoef je niet ieder jaar opnieuw in te stellen voor de automatische feestdagen; die rekent TicketFox per jaar zelf uit. Eigen sluitingsdagen gelden alleen voor de datum die je invult, dus zet ze per jaar opnieuw.

### Waar feestdagen meetellen

Feestdagen en sluitingsdagen tellen mee bij het berekenen van streefdatums en bij de gerealiseerde doorlooptijd van meldingen. Op het planbord en in roosters spelen ze geen rol; daar plan je vrije dagen zelf in.

## Servicewindows

Een servicewindow is een vast venster voor onderhoud, bijvoorbeeld elke dinsdagavond van 19:00 tot 22:00.

1. Ga naar Hoofdmenu (TicketFox-logo) → **Instellingen** → **Functionele instellingen → Servicewindow-beheer**.
2. Voeg een regel toe en vul in:
    - **Naam** – bijvoorbeeld "Dinsdagavond".
    - **Dagen** – vink de dagen aan.
    - **Van** en **Tot** – begin- en eindtijd.
    - **Standaard** – alleen standaard servicewindows staan op het planbord.
3. Sla op.

Op het planbord staat een standaard servicewindow als gearceerde strook over de duur van het venster. Of ze getoond worden, stel je in onder **Module-instellingen → Planbord → Algemeen** met *Standaard servicewindows op het planbord tonen*.

## Servicewindows, werktijden en het planbord

De standaard servicewindows bepalen ook de **openingstijden** van het planbord: een dag op het planbord loopt standaard van de vroegste **Van** tot de laatste **Tot** van alle servicewindows met **Standaard** aan. Een dienst die de hele openingstijd beslaat, vult dan precies de cel.

- Is er geen enkel standaard servicewindow, dan gebruikt het planbord **Begin werkdag** en **Einde werkdag** uit **Land en taal**.
- Wil je dit niet, kies dan in **Module-instellingen → Planbord → Algemeen** bij *Standaard zichtbare tijd* voor *Eigen tijden*. Behandelaars kunnen op het planbord ook zelf een zichtbare tijd kiezen.
- Een servicewindow dat over middernacht loopt, bijvoorbeeld van 22:00 tot 02:00, staat op het planbord als strook van 22:00 tot het einde van die dag.
- Servicewindows zonder **Standaard** staan niet op het planbord en tellen niet mee voor de openingstijden.

De **Werkdagen** en werktijden in **Land en taal** zijn bedoeld voor streefdatums en doorlooptijden. Wie wanneer dienst heeft op het planbord, leg je apart vast in de standaarddagindeling, roosters en blokroosters van het planbord. Zie [Planbord inrichten: rollen, dagindelingen en instellingen](/nl/planner/planner-settings).

## Tips

- Zet sluitingsdagen ruim van tevoren in TicketFox. Streefdatums van meldingen die al openstaan, worden niet opnieuw berekend.
- Een doorlooptijd wordt ingesteld in werkminuten. Met werktijden van 08:30 tot 17:00 is een werkdag 510 minuten.

## Zie ook

- [Prioriteitenmatrix en doorlooptijden (SLA)](/nl/tickets/priority-matrix)
- [Checklist: een nieuwe TicketFox-omgeving inrichten](/nl/getting-started/new-environment-checklist)
