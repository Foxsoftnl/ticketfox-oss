---
title: "E-mail versturen vanuit een melding"
description: "Zo mail je vanuit een melding de aanmelder, een behandelaar of iemand anders, met een sjabloon of een eigen tekst, en zo vind je de verstuurde mail terug."
source: "mail-versturen-vanuit-melding"
---

# E-mail versturen vanuit een melding

Vanuit een melding mail je rechtstreeks uit TicketFox, bijvoorbeeld een vraag aan de aanmelder of een gereedmelding. De mail opent als eigen tabblad, al ingevuld voor deze melding en in de huisstijl van jullie omgeving. Na versturen staat de mail bij de melding, zodat iedereen kan zien wat er is gemaild en of het is aangekomen.

## Voordat je begint

- Je hebt in je rechtengroep het recht **E-mail versturen vanuit een melding** nodig (onderdeel Meldingenbeheer), en **Schrijven** op *Eerstelijns meldingen* of *Tweedelijns meldingen*.
- De sjablonen komen uit Actiebeheer. Je ziet elke e-mailactie die **Actief** is, waarbij **Beschikbaar in "Mail naar aanmelder" op de melding** aan staat en die geldt voor de lijn van de melding. Zie [E-mailacties maken: mailsjablonen met velden](/nl/automations/email-actions).
- Over een gearchiveerde melding kun je niet mailen. De-archiveer de melding eerst.

## Het mailscherm openen

| Waar | Wat je krijgt |
| --- | --- |
| **Meer → Mail naar aanmelder** (bovenaan de melding) | Een mail aan de aanmelder met het eerste sjabloon uit de lijst. Je kunt in het mailscherm een ander sjabloon kiezen. |
| De puntjes naast **Status** | Een lijst met alle beschikbare sjablonen. Kies er een, en de mail opent met dat sjabloon. |
| De knop **Meer** bij de aanmelder | **Mail naar klant** en, als er een meldingsbevestiging is ingericht, **Meldingsbevestiging mailen**. |
| De puntjes naast **Behandelaar** → **Mail naar behandelaar** | Een mail aan de gekozen behandelaar, met het sjabloon dat aan de behandelaar is gericht (het veld `[E-mail_behandelaar]` bij Aan). |
| Na opslaan van de melding | Als een gebeurtenis in Actiebeheer is ingesteld op *Tabblad openen om te controleren en te versturen* of *Eerst vragen*, opent de mail vanzelf. Zie [Instellen hoe een automatische mail gaat: tabblad, eerst vragen, direct of niet](/nl/automations/sending-mode). |

Het tabblad heet **E-mail versturen voor** met het meldingnummer. Komt de mail uit een gebeurtenis, dan staat bovenaan *Aanleiding: Gebeurtenis: …*.

## Adressen en sjabloon

- **Afzender** – vast; het adres uit de e-mailinstellingen van jullie omgeving.
- **Naar** – al ingevuld volgens het sjabloon, meestal het e-mailadres van de aanmelder. Meerdere adressen scheid je met een komma of puntkomma.
- **CC** – klik op **CC toevoegen** als het veld nog niet zichtbaar is.
- **Onderwerp** – al ingevuld volgens het sjabloon.
- **Sjabloon** – alleen zichtbaar als er meer dan één sjabloon is. Kies je een ander sjabloon, dan worden Naar, CC, Onderwerp en het bericht vervangen door dat sjabloon. Aangevinkte bijlagen blijven staan.

Velden uit het sjabloon, zoals de naam van de aanmelder en het meldingnummer, zijn al ingevuld met de gegevens van deze melding.

## Het bericht aanpassen

- Sjabloon met opgemaakte tekst – je ziet de mail zoals de ontvanger hem krijgt, met de huisstijl eromheen. Alleen het bericht zelf is te bewerken.
- Sjabloon met een eigen HTML-ontwerp – klik direct in het voorbeeld en typ. Het ontwerp blijft behouden. Wil je de HTML-code zelf aanpassen, klik dan op **HTML bewerken**. Met **Bewerken in de mail** ga je terug naar het voorbeeld.

## Bijlagen meesturen

- Onder **Bijlagen** staan de bestanden van de melding. Vink aan wat mee moet.
- Met **Bestanden kiezen** voeg je een nieuw bestand toe. Dat komt ook onder Bijlagen van de melding te staan en is meteen aangevinkt.

## Versturen of weggooien

- **Verzenden** – de mail gaat weg en het tabblad sluit. Duurt versturen langer dan een paar seconden, dan sluit het tabblad alvast. Mislukt het daarna toch, dan komt het tabblad terug met je tekst en een venster met de reden.
- **Weggooien** – sluit het tabblad zonder te versturen. Er komt geen vraag: je kunt de mail altijd opnieuw opstellen.

## Waar zie je de mail terug?

- Op het tabblad **Bijlagen → E-mailberichten** van de melding staan alle verstuurde mails met **Datum / tijd**, **Aan**, **Onderwerp**, **Status** en **Door**. Klik op een regel om de hele mail en een eventuele foutmelding te zien. De status is *Verstuurd*, *Tegengehouden* of *Mislukt*.
- In de tijdlijn komt een korte regel, bijvoorbeeld *'Meldingsbevestiging → Aanmelder' verzonden naar aanmelder*. Dit is een systeemactie: alleen behandelaars zien hem, en alleen als systeemacties in de tijdlijn worden getoond.
- Mail die je vanaf een persoons- of behandelaarskaart verstuurt, staat op het tabblad **Geschiedenis** van die kaart.

## Veelvoorkomende problemen

- **Ongeldig e-mailadres** – een adres bij Naar klopt niet. Controleer het adres en verstuur opnieuw.
- **De e-mail aan … is tegengehouden door de e-mailrestricties van deze omgeving.** – de omgeving mag alleen naar bepaalde adressen of domeinen mailen. Zie [Mail beperken in een test- of acceptatieomgeving](/nl/email/restrict-mail).
- **E-mail niet verstuurd** met een reden – controleer het adres en de mailinstellingen. Zie [E-mail werkt niet: veelvoorkomende foutmeldingen](/nl/email/troubleshooting). De mail staat onder E-mailberichten als niet verstuurd.
- **Een sjabloon staat niet in de lijst** – controleer in Actiebeheer of de e-mailactie Actief is, of *Beschikbaar in "Mail naar aanmelder" op de melding* aan staat en of de lijn van de melding is aangevinkt.
- **Mail naar aanmelder is grijs** – je hebt het recht *E-mail versturen vanuit een melding* niet, of de melding is gearchiveerd.

## Zie ook

- [E-mailacties maken: mailsjablonen met velden](/nl/automations/email-actions)
- [Instellen hoe een automatische mail gaat: tabblad, eerst vragen, direct of niet](/nl/automations/sending-mode)
- [Huisstijl van de e-mails aanpassen](/nl/automations/email-branding)
- [Systeemacties tonen of verbergen in de tijdlijn](/nl/tickets/system-actions-in-timeline)
- [Personen, organisaties en vestigingen aanmaken](/nl/people/people-organisations-sites)
- [E-mail werkt niet: veelvoorkomende foutmeldingen](/nl/email/troubleshooting)
