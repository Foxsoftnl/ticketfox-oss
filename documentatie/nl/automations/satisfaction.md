---
title: "Klanttevredenheid: aanmelders om feedback vragen met sterren"
description: "Zo vraag je aanmelders na het afronden van een melding om 1 tot 5 sterren en een toelichting, en zo zie je de beoordelingen terug."
source: "actiebeheer-feedback"
---

# Klanttevredenheid: aanmelders om feedback vragen met sterren

Hoe tevreden zijn aanmelders over de afhandeling? Met feedback krijgt de aanmelder een tijd na het gereedmelden een mail met vijf sterren. Eén klik opent een pagina waar hij zonder inloggen zijn beoordeling geeft, met een toelichting. Behandelaars zien de feedback op de melding en in de Sterrenparade.

## Voordat je begint

- Om feedback aan te zetten heb je het recht **Instellingen meldingenbeheer** nodig, met *Schrijven*.
- Om de tekst of het moment aan te passen heb je het recht **Actiebeheer (e-mailacties en gebeurtenissen)** nodig, met *Schrijven*.

## Feedback aanzetten

1. Open het hoofdmenu en kies **Instellingen**.
2. Ga naar **Module-instellingen → Meldingenbeheer → Algemeen**.
3. Zet in het blok **Feedback** de schakelaar **Aanmelders om feedback vragen (1 tot 5 sterren)** aan.
4. Vul bij **Toelichting verplicht bij (sterren of minder)** in vanaf welk aantal sterren de aanmelder moet uitleggen waarom. Bij 3 moet hij bij 1 tot 3 sterren een toelichting geven. Bij 0 is de toelichting altijd optioneel.
5. Sla op.

Bij het aanzetten maakt TicketFox in Actiebeheer de e-mailactie **Feedbackverzoek** en de gebeurtenis **Feedback vragen** aan, of zet die weer aan als ze er al waren. De gebeurtenis is een kaartdatum-gebeurtenis: *7 dagen na Gereed*, voor eerstelijns en tweedelijns meldingen. Zet je feedback uit, dan gaat de gebeurtenis uit. De e-mailactie blijft bestaan.

## Tekst, moment en voorwaarden aanpassen

- **Tekst** – open de e-mailactie *Feedbackverzoek* in de Actieverkenner. Het veld \[Feedback\_sterren\] zet de vijf klikbare sterren in de mail, \[Feedback\_link\] een gewone link naar de feedbackpagina.
- **Moment** – open de gebeurtenis *Feedback vragen* in de Gebeurtenisverkenner en pas het aantal dagen aan.
- **Voorwaarden** – voeg op de gebeurtenis voorwaarden toe, bijvoorbeeld alleen voor een bepaalde soort melding of behandelaarsgroep.
- **Direct in de gereedmelding** – je kunt \[Feedback\_sterren\] ook in een andere e-mailactie zetten, zoals de gereedmelding. Zet de gebeurtenis *Feedback vragen* dan uit, anders krijgt de aanmelder twee keer een verzoek.

## Wat ziet de aanmelder?

1. Hij krijgt de mail en klikt op het aantal sterren.
2. De feedbackpagina opent zonder inloggen, met de vraag *Hoe tevreden ben je?* en het gekozen aantal sterren. Hij kan de sterren nog aanpassen.
3. Hij vult een **Toelichting** in (verplicht bij een lage score, zoals ingesteld) en klikt op **Feedback versturen**.

Per melding kan maar één keer feedback worden gegeven. Opent de aanmelder de link opnieuw, dan ziet hij de beoordeling die hij al gaf. De link werkt tot 7 dagen na de mail; daarna ziet hij *Deze link is verlopen*.

## Waar zie je de feedback?

- **Op de melding** – een blok **Feedback** met de sterren, de toelichting, de datum en voor welke behandelaar de feedback is. In de tijdlijn komt een regel als *Feedback ontvangen: 4 van 5 sterren (met toelichting)*, alleen voor behandelaars.
- **In de Sterrenparade** – een overzicht van alle meldingen met feedback, met de filters **Feedback voor** (*Mij* of *Alle behandelaars*) en **Sterren** (bijvoorbeeld *1 tot 3 sterren*). Voeg *Sterrenparade* toe aan je zijbalk om het te openen.
- **Op de behandelaarskaart** – het veld **Beoordeling** met het gemiddelde en het aantal beoordelingen, bijvoorbeeld *4,3 ★ (12 beoordelingen)*.

De feedback telt voor de behandelaar die de melding had op het moment dat het feedbackverzoek werd verstuurd.

## Veelvoorkomende problemen

- **Er gaan geen feedbackmails** – de gebeurtenis werkt niet met terugwerkende kracht. Meldingen die bij het aanzetten al langer dan 7 dagen gereed waren, krijgen geen verzoek. Controleer verder of de gebeurtenis *Feedback vragen* en de e-mailactie *Feedbackverzoek* actief zijn.
- **Een melding is heropend** – zolang de melding niet gereed is, gaat er geen verzoek. Wordt hij opnieuw gereed, dan telt de nieuwe datum.
- **De aanmelder ziet Deze link werkt niet** – de link is niet volledig geopend, of er is later een nieuw verzoek voor dezelfde melding gestuurd. Alleen de link uit de laatste mail werkt.

## Zie ook

- [Gebeurtenissen en voorwaarden instellen in Actiebeheer](/nl/automations/triggers-and-conditions)
- [E-mailacties maken: mailsjablonen met velden](/nl/automations/email-actions)
- [Meldingsbevestiging en gereedmelding naar de aanmelder instellen](/nl/automations/confirmation-and-resolution-mail)
- [Wegwijs in TicketFox: hoofdmenu, zijbalk en tabbladen](/nl/getting-started/navigating)
