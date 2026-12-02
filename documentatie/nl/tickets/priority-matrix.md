---
title: "Prioriteitenmatrix en doorlooptijden (SLA)"
description: "TicketFox bepaalt de prioriteit van een melding uit urgentie en impact, en de streefdatum uit de doorlooptijd die bij die prioriteit hoort. Zo stel je de waarden, de matrix en de doorlooptijden in."
source: "KI 000029"
---

# Prioriteitenmatrix en doorlooptijden (SLA)

De prioriteit van een melding volgt uit twee vragen: hoe snel moet het opgelost zijn (**urgentie**) en hoeveel mensen of processen raakt het (**impact**). In de prioriteitenmatrix leg je vast welke prioriteit bij elke combinatie hoort. Elke prioriteit heeft een **doorlooptijd**, en die bepaalt de **streefdatum** van de melding. Zo werken jullie afspraken over oplostijden (SLA) automatisch door op elke melding.

## Voordat je begint

- Je hebt het recht **Instellingen meldingenbeheer** nodig.
- Zet de werktijden en feestdagen goed. De streefdatum telt alleen werktijd mee.

## Stap 1: de opzoeklijsten vullen

Ga naar Hoofdmenu (TicketFox-logo) → **Instellingen** → **Module-instellingen → Meldingenbeheer → Opzoeklijsten** en vul deze lijsten, in deze volgorde:

1. **Doorlooptijd** – bijvoorbeeld "4 uur", "1 werkdag", "3 werkdagen". Vul bij **Duur (werkminuten)** het aantal werkminuten in. Het scherm toont erachter ongeveer hoeveel werkdagen dat is, gerekend met 480 minuten per werkdag.
2. **Prioriteit** – bijvoorbeeld P1 tot en met P4. Kies per prioriteit de **Doorlooptijd 1e lijn** en eventueel een afwijkende **Doorlooptijd 2e lijn**. Leeg bij de 2e lijn betekent dezelfde als de 1e lijn. Met **Kleur** valt de prioriteit op in overzichten.
3. **Impact** en **Urgentie** – bijvoorbeeld "Eén persoon", "Afdeling", "Hele organisatie" en "Laag", "Normaal", "Hoog".

## Stap 2: de matrix invullen

1. Ga naar **Meldingenbeheer → Prioriteitenmatrix**.
2. Je ziet een raster met de urgenties in de rijen en de impacts in de kolommen.
3. Kies in elk vakje de prioriteit die bij die combinatie hoort en sla op.

## Hoe het op een melding werkt

- Kies je op een melding urgentie en impact, dan vult TicketFox de prioriteit volgens de matrix in.
- Verandert de prioriteit, dan krijgt de melding de doorlooptijd van die prioriteit voor zijn lijn.
- De streefdatum is het startmoment plus de doorlooptijd, alleen geteld binnen werkdagen en werktijden. Voorbeeld: werktijden tot 17:00, melding op vrijdag om 16:00 met een doorlooptijd van 120 minuten. Dan telt vrijdag 60 minuten en ligt de streefdatum op maandag een uur na het begin van de werkdag.
- Een leeg vakje in de matrix betekent: geen automatische prioriteit.

## Instellingen die meetellen

Onder **Meldingenbeheer → Algemeen**:

- **Streefdatum wordt bepaald door** – *Tijdstip aanmelding + doorlooptijd* (standaard) of *Tijdstip wijziging + doorlooptijd*.
- **Doorlooptijd bij (de-)escaleren** – *Laten staan* (standaard), *Leegmaken*, *Standaardwaarde* of *Opnieuw via prioriteit (doorlooptijd van de nieuwe lijn)*.
- **Streefdatum/SLA pauzeren zolang een melding on hold staat** – de tijd on hold wordt bij de streefdatum opgeteld. Welke statussen on hold zijn, stel je in de opzoeklijst **Status** in met *On hold (SLA pauzeert)*.

## Tips

- Houd de lijsten kort: drie of vier waarden per lijst is meestal genoeg.
- In een formulier van de selfserviceportal kun je impact en urgentie vooraf invullen. Een aankruisvakje voor spoed geeft de melding de bovenste urgentie uit de lijst. Zet de meest urgente waarde dus bovenaan.

## Zie ook

- [Werktijden, feestdagen en servicewindows](/nl/tickets/working-hours)
- [Categorieën en standaard behandelaarsgroep instellen](/nl/tickets/categories)
- [Diensten en formulieren maken in de selfserviceportal](/nl/self-service-portal/services-and-forms)
- [Rapportages maken en exporteren](/nl/reports/reports)
