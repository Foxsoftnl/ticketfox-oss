---
title: "Vragen alleen tonen bij een antwoord, en urgentie of impact per keuze"
description: "Maak een portaalformulier slimmer: toon een vraag alleen als een eerdere keuze een bepaald antwoord heeft, en laat een keuze de urgentie of impact van de melding bepalen."
source: "portaal-voorwaardelijke-vragen-en-urgentie-per-keuze"
---

# Vragen alleen tonen bij een antwoord, en urgentie of impact per keuze

Een formulier in de selfserviceportal hoeft niet voor iedereen dezelfde vragen te tonen. Met **Alleen tonen als** verschijnt een vraag pas als de aanmelder bij een eerdere keuzevraag een bepaald antwoord kiest. Met **Urgentie van de kaart (per keuze)** of **Impact van de kaart (per keuze)** bepaalt het antwoord hoe zwaar de melding wordt. Zo krijgt "Kun je nog werken? Nee" automatisch een hogere urgentie.

## Voordat je begint

- Je hebt het recht **Selfserviceportal: diensten en formulieren** nodig (schrijven).
- Voor urgentie of impact per keuze moeten de urgenties en impacts bestaan. Hoe ze samen de prioriteit bepalen, lees je in [Prioriteitenmatrix en doorlooptijden (SLA)](/nl/tickets/priority-matrix).

## Waar vind je het

Hoofdmenu (TicketFox-logo) → **Modules → Selfserviceportal → Diensten en formulieren** → de dienst → het formulier. Klik in het voorbeeld op een vraag; rechts staan dan de eigenschappen van die vraag.

## Een vraag alleen tonen bij een bepaald antwoord

1. Zorg dat er **boven** de vraag een *Keuzelijst* of *Keuzerondjes* staat met de keuzes die je nodig hebt, bijvoorbeeld "Gaat het om een nieuwe medewerker?" met Ja en Nee.
2. Klik op de vraag die alleen soms moet verschijnen.
3. Kies bij **Alleen tonen als** de keuzevraag. Standaard staat hier *Altijd tonen*.
4. Kies daaronder de keuze, bijvoorbeeld *is "Ja"*.
5. Klik op **Opslaan**.

- Je kunt alleen kiezen uit keuzevragen die hoger in het formulier staan.
- Een verborgen vraag is nooit verplicht, ook niet als *Verplicht* aan staat. Hij geldt pas als hij zichtbaar is.
- Het antwoord op een verborgen vraag komt niet in de melding.
- Verander of verwijder je later de keuze waarop een vraag wacht, controleer dan of *Alleen tonen als* nog klopt. Een voorwaarde met een keuze die niet meer bestaat, wordt bij opslaan weggehaald; de vraag wordt dan altijd getoond.

## Urgentie of impact laten afhangen van een keuze

1. Klik op een *Keuzelijst* of *Keuzerondjes*, bijvoorbeeld "Kun je nog werken?".
2. Kies bij **Antwoord gebruiken als** *Urgentie van de kaart (per keuze)* of *Impact van de kaart (per keuze)*.
3. Onder **Urgentie per keuze** (of **Impact per keuze**) staat elke keuze. Kies per keuze een waarde uit de lijst, bijvoorbeeld Nee = Hoog, Gedeeltelijk = Gemiddeld.
4. Klik op **Opslaan**.

Een keuze zonder waarde gebruikt de urgentie of impact die het formulier zelf invult (bij *Vult in op de kaart*). Met urgentie en impact samen berekent TicketFox de prioriteit, zoals bij elke melding.

## Andere manieren om een antwoord te gebruiken

| Antwoord gebruiken als | Bij welke vragen |
| --- | --- |
| Alleen in het verzoek (vraag + antwoord) | Alle vragen (standaard) |
| Korte omschrijving van de kaart | Tekstregel, Keuzelijst, Keuzerondjes, Mijn object, Collega |
| Tekst bovenaan het verzoek | Tekstregel, Open vraag |
| Object van de kaart | Mijn object |
| Spoed (noodwijziging / hoogste urgentie) | Aankruisvakje |
| Urgentie of Impact van de kaart (per keuze) | Keuzelijst, Keuzerondjes |

Alle antwoorden komen ook altijd als lijst in het verzoek van de kaart.

## Voorbeeld

1. Keuzerondjes "Kun je nog werken?" met Ja, Gedeeltelijk en Nee, gebruikt als *Urgentie van de kaart (per keuze)*.
2. Open vraag "Wat lukt er niet?", *Alleen tonen als* "Kun je nog werken?" *is "Gedeeltelijk"*.

## Veelvoorkomende problemen

- **Ik zie Alleen tonen als niet** – er staat geen keuzevraag boven deze vraag, of de vraag is een Kopje of Informatietekst. Verplaats de vraag onder de keuzevraag (**Alt+↓**).
- **Urgentie per keuze staat niet in de lijst** – dit kan alleen bij een Keuzelijst of Keuzerondjes.
- **De melding krijgt toch de gewone urgentie** – bij die keuze is geen waarde gekozen, of de aanmelder vinkte *Spoed* aan; spoed geeft altijd de urgentie met de hoogste prioriteit.

## Zie ook

- [Diensten en formulieren maken in de selfserviceportal](/nl/self-service-portal/services-and-forms)
- [Prioriteitenmatrix en doorlooptijden (SLA)](/nl/tickets/priority-matrix)
- [Het meldingsformulier van het portaal aanpassen (Melding maken)](/nl/self-service-portal/ticket-form)
