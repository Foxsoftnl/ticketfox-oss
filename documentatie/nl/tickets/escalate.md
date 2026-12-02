---
title: "Een melding escaleren of de-escaleren"
description: "Een eerstelijns melding doorzetten naar de tweede lijn of terugzetten naar de eerste lijn, eventueel met een reden, en wat er met behandelaarsgroep en streefdatum gebeurt."
source: "meldingen-escaleren"
---

# Een melding escaleren of de-escaleren

Kan de servicedesk een melding niet zelf oplossen, dan escaleer je hem: de eerstelijns melding wordt een tweedelijns melding voor een behandelaarsgroep met meer kennis. Hoort een tweedelijns melding toch bij de eerste lijn, dan de-escaleer je hem. Het meldingnummer, de tijdlijn en de bijlagen blijven gewoon bij de melding.

## Voordat je begint

- Voor escaleren heb je het recht *Meldingen escaleren / de-escaleren* (schrijven) nodig, plus *Tweedelijns meldingen* (aanmaken).
- Voor de-escaleren is *Meldingen escaleren / de-escaleren* (schrijven) genoeg.
- Zonder deze rechten zie je de knop niet. Een deelmelding is altijd tweedelijns en heeft de knop ook niet.

## Stap voor stap

1. Open de melding en klik bovenin op **Escaleren** (of **De-escaleren** bij een tweedelijns melding).
2. Het blok **Afhandeling** klapt uit. Past de huidige behandelaarsgroep niet bij de nieuwe lijn, dan worden behandelaarsgroep en behandelaar leeggemaakt.
3. Kies een **Behandelaarsgroep** voor de nieuwe lijn en eventueel een **Behandelaar**.
4. Vraagt jullie omgeving om een reden, kies dan bij **Reden escalatie** (of **Reden de-escalatie**) een reden uit de lijst.
5. Typ eventueel een actie waarin je uitlegt wat er al is gedaan.
6. Klik op **Opslaan**. Pas dan is de melding echt naar de andere lijn gezet; tot die tijd is er nog niets gewijzigd.

Na het opslaan staat in de tijdlijn een regel als *Geëscaleerd naar tweede lijn (Netwerkbeheer): Specialistische kennis nodig*. Op het tabblad **Informatie** zie je onder **Escalatie** of de melding is geëscaleerd, de reden, wie het deed en wanneer.

## Een reden laten kiezen

1. Ga naar **Instellingen → Module-instellingen → Meldingenbeheer → Algemeen**.
2. Zet onder **Functionaliteit** **Vraag naar reden van escalatie** en/of **Vraag naar reden van de-escalatie** aan.
3. Vul de redenen in bij **Meldingenbeheer → Opzoeklijsten → Reden van escalatie** en **Reden van de-escalatie**.

Staat de vraag aan, dan is de reden verplicht. Zonder reden kun je niet opslaan.

## Wat gebeurt er met de streefdatum?

Dat bepaal je bij **Meldingenbeheer → Algemeen**, blok **Planning**, met **Doorlooptijd bij (de-)escaleren**:

- **Laten staan** – doorlooptijd en streefdatum blijven zoals ze zijn.
- **Leegmaken** – doorlooptijd en streefdatum worden leeggemaakt.
- **Standaardwaarde** – de melding krijgt de doorlooptijd die je daarnaast kiest.
- **Opnieuw via prioriteit (doorlooptijd van de nieuwe lijn)** – de doorlooptijd die bij de prioriteit hoort, voor de nieuwe lijn.

Pas je zelf de streefdatum aan bij het escaleren, dan blijft jouw streefdatum staan.

Staat tijdregistratie aan met de vraag *Bij escaleren en de-escaleren*, dan vraagt TicketFox bij het opslaan ook naar de bestede tijd. Zie [Bestede tijd registreren en laten vragen](/nl/tickets/time-spent).

## Veelvoorkomende problemen

- **Geef een reden voor de escalatie.** (of de-escalatie) – Kies een reden in het blok Afhandeling.
- **Kies een behandelaarsgroep.** – Na het (de-)escaleren is de groep leeggemaakt. Kies een groep van de nieuwe lijn.
- **Deze behandelaarsgroep behandelt geen tweedelijns meldingen.** – De groep heeft de taak voor deze lijn niet. Kies een andere groep.
- **Je hebt geen rechten om meldingen te (de-)escaleren.** – Vraag de beheerder om het recht *Meldingen escaleren / de-escaleren*.

## Zie ook

- [De meldingkaart: aanmelder, details, planning en afhandeling](/nl/tickets/ticket-card)
- [Behandelaarsgroepen en automatisch toewijzen](/nl/people/operator-groups)
- [Prioriteitenmatrix en doorlooptijden (SLA)](/nl/tickets/priority-matrix)
- [Rechtengroepen: bepalen wie wat mag](/nl/people/permission-groups)
