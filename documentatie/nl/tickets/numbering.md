---
title: "Meldingnummering aanpassen"
description: 'Zo stel je het formaat van meldingnummers in, bijvoorbeeld "26 11 25 001", en bepaal je wanneer het volgnummer opnieuw begint.'
source: "KI 000030, planning-aanvulling-ki-000030-nummering"
---

# Meldingnummering aanpassen

Elke melding krijgt bij het aanmaken een uniek nummer. Standaard bestaat dat uit het jaar, de maand, de dag en een volgnummer, bijvoorbeeld `26 11 25 001` voor de eerste melding op 25 november 2026. Je kunt dit formaat aanpassen, bijvoorbeeld om het jaar voluit te schrijven of het volgnummer langer te maken.

## Voordat je begint

- Je hebt het recht **Instellingen meldingenbeheer** nodig.
- Een nieuw formaat geldt alleen voor meldingen die je daarna aanmaakt. Bestaande meldingen houden hun nummer.

## Stap voor stap

1. Ga naar Hoofdmenu (TicketFox-logo) → **Instellingen** → **Module-instellingen → Meldingenbeheer → Nummering**.
2. Pas bij **Formaat** het formaat aan. Klik op een bouwsteen onder het veld om hem achteraan toe te voegen.
3. Kies bij **Volgnummer opnieuw beginnen** wanneer het volgnummer weer bij 1 begint.
4. Controleer bij **Voorbeeld** hoe het nummer eruitziet en sla op.

## Bouwstenen

- `{YYYY}` – jaar met vier cijfers, bijvoorbeeld 2026.
- `{YY}` – jaar met twee cijfers, bijvoorbeeld 26.
- `{MM}` – maand, bijvoorbeeld 11.
- `{DD}` – dag, bijvoorbeeld 25.
- `{###}` – volgnummer. Het aantal # is het aantal cijfers, minimaal 2 en maximaal 8. Met `{####}` wordt het eerste nummer 0001.

Tussen de bouwstenen mag je spaties en andere tekens zetten. Het formaat is maximaal 40 tekens en moet een volgnummer bevatten. De datum in het nummer is de datum waarop de melding is aangemaakt.

## Volgnummer opnieuw beginnen

- **Elke dag** – standaard. Past bij een formaat met dag erin.
- **Elke maand** of **Elk jaar** – past bij een formaat met maand of jaar.
- **Nooit (doorlopend)** – het volgnummer loopt altijd door.

Kies een reset die past bij de datum in het formaat. Het voorkomt dubbele nummers. TicketFox schuift bij een dubbel nummer zelf door naar het volgende vrije nummer, maar dan klopt de reeks niet meer netjes.

## Voorbeelden

- `{YY} {MM} {DD} {###}` met reset elke dag → `26 11 25 001` (standaard).
- `{YYYY}-{#####}` met reset elk jaar → `2026-00001`.
- `{YY}{MM} {####}` met reset elke maand → `2611 0001`.

## Nummering van wijzigingen, activiteiten, problemen, taken en afspraken

Ook wijzigingen, wijzigingsactiviteiten, problemen, taken en afspraken krijgen een nummer volgens een instelbaar formaat. Je gebruikt dezelfde bouwstenen en dezelfde keuzes bij **Volgnummer opnieuw beginnen** als bij meldingen. Elke soort heeft een eigen pagina:

| Kaartsoort | Waar | Recht | Standaard |
| --- | --- | --- | --- |
| Wijzigingen | Module-instellingen → Wijzigingsbeheer → Nummering wijzigingen | Wijzigingssjablonen en instellingen wijzigingsbeheer | `W{YY}{MM} {###}`, elke maand opnieuw → `W2611 001` |
| Activiteiten | Module-instellingen → Wijzigingsbeheer → Nummering activiteiten | Wijzigingssjablonen en instellingen wijzigingsbeheer | `A{YY}{MM} {###}`, elke maand opnieuw → `A2611 001` |
| Problemen | Module-instellingen → Probleembeheer → Nummering | Instellingen probleembeheer | `P{YY}{MM} {###}`, elke maand opnieuw → `P2611 001` |
| Taken | Module-instellingen → Taken → Nummering | Instellingen taken | `T{YY}{MM} {###}`, elke maand opnieuw → `T2611 001` |
| Afspraken | Module-instellingen → Planbord → Nummering afspraken | Rollen, dagindelingen en instellingen planbord | `AP{YY}{MM} {####}`, elke maand opnieuw → `AP2611 0001` |

1. Ga naar Hoofdmenu (TicketFox-logo) → **Instellingen** en open de pagina uit de tabel. De pagina's van wijzigingen, problemen en taken zie je alleen als die functies aan staan.
2. Pas bij **Formaat** het formaat aan en kies bij **Volgnummer opnieuw beginnen** wanneer het volgnummer weer bij 1 begint.
3. Controleer bij **Voorbeeld** de eerste nummers en sla op.

Dezelfde regels gelden als bij meldingen: het formaat is maximaal 40 tekens, bevat een volgnummer van 2 tot 8 cijfers en geldt alleen voor nieuwe kaarten. Een vast voorvoegsel zoals `W` of `CHG-` maakt meteen duidelijk om wat voor kaart het gaat; kies voor elke soort een ander voorvoegsel, zodat nummers niet op elkaar lijken.

## Na het wijzigen van een formaat

- Bestaande kaarten houden hun nummer.
- Nummers in teksten (acties, omschrijvingen) worden klikbaar als ze in het **ingestelde** formaat staan. Nummers in een oud formaat worden na de wijziging niet meer herkend en zijn dan niet meer klikbaar.
- Zoeken op een volledig oud nummer blijft gewoon werken.
- De mailimport koppelt een binnenkomende mail alleen aan een **melding**. Staat er een wijziging-, activiteit- of probleemnummer in het onderwerp, dan maakt de mailimport een nieuwe melding met een verwijzing naar die kaart. Ook daarvoor moet het nummer in het ingestelde formaat staan.

## Tips

- Zet het meldingnummer in het onderwerp van uitgaande mail. Dan koppelt de mailimport een antwoord automatisch aan de juiste melding.
- Zijn er op een dag meer meldingen dan het aantal cijfers aankan, dan wordt het volgnummer gewoon een cijfer langer.

## Veelvoorkomende problemen

- **Antwoorden per mail worden niet aan de melding gekoppeld** – De mailimport zoekt in het onderwerp naar een nummer in het ingestelde formaat, bijvoorbeeld `INC-00042` of `2026/0042`, en daarnaast naar het standaardformaat voor oudere meldingen. Spaties tellen niet mee. Het nummer moet wel los staan: `XINC-00042` wordt niet herkend. Controleer of het meldingnummer in het onderwerp van de mail staat; veel mailprogramma's laten het bij beantwoorden gewoon staan.
- **Opslaan lukt niet** – Het formaat bevat geen volgnummer, of het volgnummer heeft minder dan 2 of meer dan 8 #.

## Zie ook

- [Mailimport: van binnenkomende mail automatisch een melding maken](/nl/email/mail-import)
- [Categorieën en standaard behandelaarsgroep instellen](/nl/tickets/categories)
