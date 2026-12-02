---
title: "Instellen hoe een automatische mail gaat: tabblad, eerst vragen, direct of niet"
description: "Per mail aan een gebeurtenis kies je of die direct gaat, eerst als tabblad opent, eerst een vraag stelt of niet gaat, en of er een extra voorwaarde geldt."
source: "actiebeheer-versturen-per-koppeling"
---

# Instellen hoe een automatische mail gaat: tabblad, eerst vragen, direct of niet

Niet elke automatische mail moet zomaar de deur uit. Een gereedmelding aan de aanmelder wil je misschien eerst nalezen, een mail aan de behandelaar mag direct. Daarom stel je per gekoppelde mail in hoe hij gaat. Dat doe je op de gebeurtenis, bij de koppeling, en niet op de e-mailactie zelf. Dezelfde mail kan bij de ene gebeurtenis dus direct gaan en bij de andere eerst als tabblad.

## Voordat je begint

- Je hebt in je rechtengroep het recht **Actiebeheer (e-mailacties en gebeurtenissen)** nodig (onderdeel Beheer): *Lezen* om te bekijken, *Aanmaken* voor nieuwe e-mailacties en gebeurtenissen, *Schrijven* om ze te wijzigen en te koppelen, *Archiveren* om ze op te ruimen. Meestal heeft de applicatiebeheerder dit.
- De e-mailactie hangt al aan een gebeurtenis. Zie [Gebeurtenissen en voorwaarden instellen in Actiebeheer](/nl/automations/triggers-and-conditions).

## Stap voor stap

1. Open de gebeurtenis in de **Gebeurtenisverkenner**.
2. Klik bij **Dan deze e-mails versturen** achter de mail op **Instellen**.
3. Kies onder **Versturen** hoe de mail gaat (zie hieronder).
4. Stel eventueel onder **Alleen als (ALS-voorwaarde)** een extra voorwaarde in.
5. Klik op **Opslaan**.

In de kolom **Versturen** zie je daarna bijvoorbeeld *Behandelaar: Tabblad · Automatisch: Direct*, en in de kolom **Alleen als (ALS)** de extra voorwaarde, of *Altijd*.

## Door een behandelaar

Dit geldt als een behandelaar de melding opslaat in TicketFox.

| Keuze | Wat er gebeurt |
| --- | --- |
| Tabblad openen om te controleren en te versturen | Na opslaan opent de mail als tabblad *E-mail versturen voor* met het meldingnummer, met bovenaan *Aanleiding: Gebeurtenis: …*. De behandelaar kan de mail aanpassen en kiest **Verzenden** of **Weggooien**. Weggooien betekent: niet versturen. |
| Eerst vragen of de mail verstuurd moet worden | Na opslaan verschijnt een venster, bijvoorbeeld *Meldingsbevestiging versturen?* Met **Opstellen** opent de mail als tabblad, met **Niet versturen** gaat hij niet. |
| Direct versturen | De mail gaat meteen, zonder dat de behandelaar hem ziet. |
| Niet versturen | De mail gaat niet als een behandelaar de wijziging doet. |

## Automatisch (portaal, mailimport, planner)

Dit geldt als er geen behandelaar bij betrokken is: een melding of reactie via de selfserviceportal, een mail die via de mailimport binnenkomt, of een gebeurtenis op een kaartdatum. Je kiest **Direct versturen** of **Niet versturen**. Zo kun je bijvoorbeeld een meldingsbevestiging alleen sturen als iemand zelf via het portaal of per mail meldt, en niet als de servicedesk de melding aanneemt.

Bij gebeurtenissen over assets is er één keuze: **Bij deze gebeurtenis** direct versturen of niet versturen.

## Wat staat er standaard?

- Een mail aan de aanmelder (met \[E-mail\_aanmelder\] bij Aan of CC): door een behandelaar *Tabblad openen*, automatisch *Direct versturen*.
- Alle andere mails: door een behandelaar *Direct versturen*, automatisch *Direct versturen*.

Meld je meerdere gekoppelde meldingen in één keer gereed, dan gaan de mails van de gebeurtenissen direct. Zo krijg je geen stapel tabbladen.

## De ALS-voorwaarde: alleen deze mail als …

Soms wil je bij één gebeurtenis verschillende mails onder verschillende omstandigheden. Met de ALS-voorwaarde geef je één gekoppelde mail een extra voorwaarde, bovenop die van de gebeurtenis. Kies bij **Deze mail versturen als** of alle voorwaarden moeten gelden (EN) of één ervan (OF), en voeg voorwaarden toe zoals bij een gebeurtenis.

Voorbeeld: de gebeurtenis *Melding gereedgemeld* heeft twee mails:

- *Gereedmelding → Aanmelder* met de ALS-voorwaarde *Afgemeld is gelijk aan Niet waar*, zodat er geen gereedmelding gaat als de melding meteen is afgemeld.
- Een mail aan de teamleider met de ALS-voorwaarde *Prioriteit is gelijk aan* de hoogste prioriteit.

Zonder ALS-voorwaarde gaat de mail altijd mee met de gebeurtenis.

## Zie ook

- [Gebeurtenissen en voorwaarden instellen in Actiebeheer](/nl/automations/triggers-and-conditions)
- [E-mail versturen vanuit een melding](/nl/email/send-from-ticket)
- [Meldingsbevestiging en gereedmelding naar de aanmelder instellen](/nl/automations/confirmation-and-resolution-mail)
- [Actiebeheer: automatisch e-mailen bij meldingen en assets](/nl/automations/how-automations-work)
