---
title: "Verplichte velden op meldingen instellen"
description: "Per lijn bepalen welke velden op een melding zichtbaar en verplicht zijn en welke standaardwaarde ze krijgen, en wat een behandelaar ziet als er iets ontbreekt."
source: "meldingen-verplichte-velden"
---

# Verplichte velden op meldingen instellen

Per lijn stel je in welke velden op een melding zichtbaar zijn, wanneer ze verplicht zijn en met welke waarde ze bij een nieuwe melding beginnen. Zo dwing je af dat bijvoorbeeld de categorie altijd is ingevuld, of dat er een afmeldcode is voordat een melding wordt afgemeld.

## Voordat je begint

- Je hebt het recht *Instellingen meldingenbeheer* (schrijven) nodig.
- Eerstelijns en tweedelijns meldingen hebben elk een eigen instelling.

## Stap voor stap

1. Ga naar **Instellingen → Module-instellingen → Meldingenbeheer → Eerstelijns meldingen** (of **Tweedelijns meldingen**).
2. Zet in de tabel **Velden** per veld het vinkje **Zichtbaar** aan of uit.
3. Kies bij **Verplicht** wanneer het veld verplicht is (zie hieronder).
4. Kies eventueel bij **Standaard** de waarde waarmee een nieuwe melding begint.
5. Klik op **Opslaan**.

## De keuzes bij Verplicht

| Keuze | Betekenis |
| --- | --- |
| Niet verplicht | Het veld mag leeg blijven. |
| Altijd verplicht | De melding kan pas worden opgeslagen als het veld is ingevuld. |
| Verplicht bij gereed- of afmelden | Leeg mag tijdens de behandeling, maar niet op het moment dat de melding gereed of afgemeld wordt. |
| Verplicht bij afmelden | Pas verplicht zodra de melding wordt afgemeld. |

Goed om te weten:

- **Korte omschrijving**, **Verzoek** en **Behandelaarsgroep** zijn altijd verplicht. Dat kun je niet wijzigen.
- **Actie** verplicht betekent: er moet minstens één actie op de melding staan. Staat er al een actie, dan hoeft er bij opslaan geen nieuwe bij.
- **Object** verplicht is ook goed als er een object zonder assetkaart is gekozen.
- Prioriteit, doorlooptijd en streefdatum rekent TicketFox zelf uit. Die houden het opslaan niet tegen.
- Staat **Extern nummer weergeven** of **Afmeldcode gebruiken** uit bij **Meldingenbeheer → Algemeen**, dan is dat veld hier grijs en nergens zichtbaar.

## Standaardwaarden

Een standaardwaarde wordt ingevuld bij een nieuwe melding en bij meldingen die via de selfserviceportal, e-mail of de app binnenkomen, als het veld dan nog leeg is. Wat het portaal of de mailimport zelf invult, zoals de soort binnenkomst, blijft staan. Standaardwaarden kun je instellen voor onder andere soort binnenkomst, soort melding, categorie, impact, urgentie, status en behandelaarsgroep.

## Het blok Afhandeling

- **Behandelaar automatisch invullen** – *Nooit*, of *Met de ingelogde behandelaar (bij aanmaken)*. Bij de tweede keuze wordt wie de melding aanmaakt de behandelaar.
- **Bestede tijd minimaal** en **Bestede tijd afronden op** – alleen van belang als tijdregistratie aan staat. Zie *Bestede tijd registreren en laten vragen*.

## Wat ziet de behandelaar?

- Verplichte velden hebben een rood sterretje. Is het veld leeg, dan is het rood gemarkeerd.
- Staat een leeg verplicht veld in een ingeklapt blok, dan klapt dat blok vanzelf uit. Dat gebeurt ook als een veld later verplicht wordt, bijvoorbeeld als je het vinkje **Gereed** aanzet.
- Klikt de behandelaar toch op **Opslaan**, dan verschijnt het venster *Nog niet alles ingevuld* met de lijst van velden die nog leeg zijn. Er wordt niets opgeslagen tot ze zijn ingevuld.

## Zie ook

- [De meldingkaart: aanmelder, details, planning en afhandeling](/nl/tickets/ticket-card)
- [Een melding gereedmelden, afmelden of heropenen](/nl/tickets/resolve-and-close)
- [Categorieën en standaard behandelaarsgroep instellen](/nl/tickets/categories)
- [Bestede tijd registreren en laten vragen](/nl/tickets/time-spent)
