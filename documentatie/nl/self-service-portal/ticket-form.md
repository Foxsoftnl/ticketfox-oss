---
title: "Het meldingsformulier van het portaal aanpassen (Melding maken)"
description: "Bepaal welke vragen een aanmelder krijgt bij Melding maken: categorie, soort melding, object, terugbelnummer en bijlagen stel je in het formulier zelf in."
source: "portaal-meldingsformulier-melding-maken"
---

# Het meldingsformulier van het portaal aanpassen (Melding maken)

Klikt een aanmelder in de selfserviceportal op **Maak een melding** (de tegel of de knoppen in het portaal), dan opent een formulier. Er is geen vast meldingsformulier: het is een gewoon formulier in de formulierbouwer, dat je net zo aanpast als elk ander formulier. Zo bepaal je zelf welke vragen er staan, wat verplicht is en welke behandelaarsgroep de melding krijgt.

## Voordat je begint

- Voor het formulier heb je het recht **Selfserviceportal: diensten en formulieren** nodig (schrijven).
- Om een ander formulier achter Melding maken te zetten, heb je het recht **Selfserviceportal: instellingen (algemeen, zoektermen)** nodig.

## Waar vind je het

Elke omgeving begint met de dienst **Melding maken** met daaronder het formulier **Melding maken**. Open het via Hoofdmenu (TicketFox-logo) → **Modules → Selfserviceportal → Diensten en formulieren** → dienst *Melding maken* → bij **Formulieren** het formulier *Melding maken*.

Het standaardformulier bevat *Korte omschrijving* (verplicht), *Omschrijving*, *Categorie*, *Om welk object gaat het?* (als Asset Management aan staat) en *Bijlagen*.

## Stap voor stap: vragen aanpassen

1. Open het formulier *Melding maken*.
2. Voeg uit het palet links vragen toe. In de groep **Melding** staan de velden die rechtstreeks op de melding komen (zie hieronder).
3. Klik in het voorbeeld op een vraag om de tekst, **Uitleg onder de vraag** en **Verplicht** in te stellen. Met **Verwijderen** haal je een vraag weg.
4. Kies rechts bij **Vult in op de kaart** eventueel een vaste soort, categorie of behandelaarsgroep.
5. Klik op **Opslaan**. Aanmelders zien het nieuwe formulier direct.

## Velden in de groep Melding

| Veld | Wat het doet |
| --- | --- |
| Categorie | De aanmelder kiest een categorie en eventueel subcategorie. De keuze komt op de melding en gaat voor de categorie die het formulier zelf invult. Heeft de categorie een standaard behandelaarsgroep, dan gaat de melding daarheen. |
| Soort melding | De aanmelder kiest de soort melding, bijvoorbeeld Storing of Vraag. Gaat voor de vaste soort van het formulier. |
| Telefoonnummer | Het nummer om de aanmelder terug te bellen. Het telefoonnummer van zijn persoonskaart staat al ingevuld. Vult hij een ander nummer in, dan komt dat op de melding en wordt het ook op zijn persoonskaart bijgewerkt. |

Het object kies je met de vraag **Mijn object** (groep *Slim*) met *Antwoord gebruiken als: Object van de kaart*. Bijlagen voeg je toe met de vraag **Bijlage**. Wil je iets verplicht maken, vink dan bij die vraag **Verplicht** aan.

## Een ander formulier achter Melding maken

Wil je een ander formulier gebruiken, bijvoorbeeld een apart formulier per klant of een formulier dat direct een tweedelijns melding maakt:

1. Maak het formulier in een dienst naar keuze. Het moet een eerstelijns of tweedelijns melding maken en actief zijn.
2. Ga naar Hoofdmenu (TicketFox-logo) → **Instellingen** → **Module-instellingen → Selfserviceportal → Algemeen**, blok **Nieuwe meldingen uit het portaal**.
3. Kies bij **Formulier achter "Melding maken"** het formulier en sla op.

Laat je dit veld op *— Standaard: formulier "Melding maken" —* staan, dan gebruikt het portaal het formulier waarmee jullie omgeving begon. Is er geen actief formulier (meer), of mag de aanmelder het formulier niet zien door *Beschikbaar voor*, dan komt hij bij het overzicht van de diensten terecht.

## Welke behandelaarsgroep krijgt de melding?

1. De behandelaarsgroep die het formulier invult (*Vult in op de kaart*).
2. Anders de standaard behandelaarsgroep van de gekozen categorie.
3. Anders de **Behandelaarsgroep** uit de portaalinstellingen.
4. Anders de eerste behandelaarsgroep met de taak eerstelijns (of tweedelijns) meldingen.

De **Soort binnenkomst** komt uit de portaalinstellingen, standaard *Selfserviceportal*. Onderaan het verzoek staat de oorspronkelijke aanvraag ook als pdf-bijlage.

## Veelvoorkomende problemen

- **Melding maken opent het overzicht van de diensten** – het formulier achter Melding maken is niet actief, verwijderd, of niet beschikbaar voor deze aanmelder. Controleer het formulier en de instelling *Formulier achter "Melding maken"*.
- **Het formulier staat niet in de keuzelijst bij de instellingen** – alleen actieve formulieren die een melding maken, staan erin. Een formulier dat een wijziging maakt of naar een website linkt, kan niet.
- **Ik zie geen instelling "Aanmelder kiest een categorie"** – dat stel je niet in bij de portaalinstellingen, maar in het formulier. Voeg het veld *Categorie*, *Soort melding* of *Telefoonnummer* toe aan het formulier.

## Zie ook

- [Diensten en formulieren maken in de selfserviceportal](/nl/self-service-portal/services-and-forms)
- [Selfserviceportal aanzetten en inrichten](/nl/self-service-portal/set-up)
- [Categorieën en standaard behandelaarsgroep instellen](/nl/tickets/categories)
