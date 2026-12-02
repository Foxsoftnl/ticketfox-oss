---
title: "E-mailacties maken: mailsjablonen met velden"
description: "Zo maak je een e-mailactie: een mailsjabloon met ontvanger, onderwerp en bericht, met velden zoals [Naam_aanmelder] die automatisch worden ingevuld."
source: "actiebeheer-e-mailacties"
---

# E-mailacties maken: mailsjablonen met velden

Een e-mailactie is een mailsjabloon. Je legt vast aan wie de mail gaat, wat het onderwerp is en wat erin staat. Velden tussen blokhaken, zoals \[Naam\_aanmelder\] of \[Meldingnummer\], worden bij versturen ingevuld met de gegevens van de melding. Een e-mailactie gebruik je automatisch (gekoppeld aan een gebeurtenis), handmatig (als sjabloon bij *Mail naar aanmelder*) of allebei.

## Voordat je begint

- Je hebt in je rechtengroep het recht **Actiebeheer (e-mailacties en gebeurtenissen)** nodig (onderdeel Beheer): *Lezen* om te bekijken, *Aanmaken* voor nieuwe e-mailacties en gebeurtenissen, *Schrijven* om ze te wijzigen en te koppelen, *Archiveren* om ze op te ruimen. Meestal heeft de applicatiebeheerder dit.

## Een e-mailactie maken

1. Ga in Actiebeheer naar **Actieverkenner** en klik op **Nieuwe e-mailactie**.
2. Vul een **Naam** in. Een handige vorm is *Wat → Aan wie*, bijvoorbeeld *Wacht op klant → Aanmelder*.
3. Stel het blok **Beschikbaar** in (zie hieronder).
4. Vul rechts **Aan**, eventueel **CC**, en het **Onderwerp** in.
5. Schrijf het bericht. Zet velden erin via **Velden invoegen** (zie hieronder).
6. Controleer het resultaat met **Voorbeeld**.
7. Klik op **Opslaan**. Koppel de e-mailactie daarna aan een gebeurtenis als hij automatisch moet gaan.

## Het blok Beschikbaar

- **Actief** – alleen actieve e-mailacties worden verstuurd en als sjabloon aangeboden.
- **Beschikbaar in "Mail naar aanmelder" op de melding** – de e-mailactie is een handmatig sjabloon. Behandelaars kiezen hem in het mailscherm van een melding. Ook zonder dit vinkje kan de e-mailactie aan een gebeurtenis hangen. In de Actieverkenner vind je deze sjablonen met het filter *Handmatig (Mail naar)*.
- **Eerstelijns** en **Tweedelijns** – voor welke meldingen de e-mailactie geldt.

Onder **Gebeurtenissen** zie je aan hoeveel gebeurtenissen de e-mailactie hangt. Op het tabblad **Gebeurtenissen** van de kaart koppel je hem aan gebeurtenissen. Hangt hij nergens aan, dan is hij alleen handmatig te gebruiken.

## Van, Aan, CC en Onderwerp

- **Van** – leeg betekent de afzender uit de e-mailinstellingen. Vul alleen een ander adres in als jullie mailserver vanaf dat adres mag versturen.
- **Aan** en **CC** – een veld zoals \[E-mail\_aanmelder\] of \[E-mail\_behandelaar\], een vast adres zoals `servicedesk@voorbeeld.nl`, of een combinatie. Scheid meerdere adressen met een komma of puntkomma.
- **Onderwerp** – bijvoorbeeld *Melding \[Meldingnummer\]: \[Korte\_omschrijving\]*.

Een e-mailactie met \[E-mail\_aanmelder\] bij Aan of CC geldt als mail aan de aanmelder. Alle andere zijn interne mails, bijvoorbeeld aan de behandelaar of de servicedesk. Een interne mail gaat nooit naar de behandelaar die de wijziging zelf deed.

## Velden invoegen

Klik eerst in het veld waar het veld moet komen (Aan, CC, Onderwerp of het bericht) en klik dan op een veld onder **Velden invoegen**. Houd je de muis op een veld, dan zie je wat het betekent. Je kunt een veld ook gewoon typen, met de blokhaken.

| Veld | Wat er komt te staan |
| --- | --- |
| \[Meldingnummer\] | Nummer van de melding |
| \[Korte\_omschrijving\] | Korte omschrijving van de melding |
| \[Naam\_aanmelder\] | Naam van de aanmelder zoals op de melding |
| \[Voornaam\_aanmelder\] | Voornaam van de aanmelder |
| \[Volledige\_naam\_aanmelder\] | Naam van de aanmelder in gewone volgorde, bijvoorbeeld Jos Alblas. Handig voor de aanhef. |
| \[E-mail\_aanmelder\] | E-mailadres van de aanmelder |
| \[Telefoon\_aanmelder\] | Telefoonnummer van de aanmelder |
| \[Organisatie\_aanmelder\] | Organisatie van de aanmelder |
| \[Vestiging\_aanmelder\] | Vestiging van de aanmelder |
| \[Status\] | Status |
| \[Prioriteit\] | Prioriteit |
| \[Urgentie\] | Urgentie |
| \[Impact\] | Impact |
| \[Soort\_melding\] | Soort melding |
| \[Soort\_binnenkomst\] | Soort binnenkomst, zoals portaal, e-mail of telefoon |
| \[Categorie\] | Categorie |
| \[Subcategorie\] | Subcategorie |
| \[Streefdatum\] | Streefdatum met tijd |
| \[Aanmelddatum\] | Datum en tijd van aanmelden |
| \[Datum\_gereed\] | Datum waarop de melding gereed is gemeld |
| \[Behandelaarsgroep\] | Behandelaarsgroep |
| \[Behandelaar\] | Naam van de behandelaar |
| \[Voornaam\_behandelaar\] | Voornaam van de behandelaar; zonder behandelaar de voornaam van wie de mail verstuurt |
| \[E-mail\_behandelaar\] | E-mailadres van de behandelaar |
| \[Object\] | Het asset op de melding: ID en naam |
| \[Aangemaakt\_door\] | Wie de melding heeft aangemaakt: de behandelaar, of de aanmelder zelf via portaal of e-mail |
| \[Gewijzigd\_door\] | Wie de melding het laatst heeft gewijzigd |
| \[Verzoek\] | Het verzoek van de aanmelder, met opmaak |
| \[Laatste\_actie\] | De laatste actie die zichtbaar is voor de aanmelder |
| \[Laatste\_actie\_intern\] | De laatste actie, ook als die alleen voor behandelaars zichtbaar is. Gebruik dit alleen in mails aan behandelaars. |
| \[Link\_melding\] | Link naar de melding in TicketFox (voor behandelaars) |
| \[Link\_portaal\] | Link naar de melding in de selfserviceportal (voor aanmelders) |
| \[Omgeving\] | Naam van jullie omgeving |
| \[Feedback\_sterren\] | Vijf klikbare sterren voor klanttevredenheid |
| \[Feedback\_link\] | Link naar de feedbackpagina |

Voor mails bij gebeurtenissen over assets zijn er ook asset-velden:

| Veld | Wat er komt te staan |
| --- | --- |
| \[Asset\_ID\] | ID van het asset |
| \[Middelsoort\] | Middelsoort van het asset |
| \[Samenvatting\] | Samenvatting van het asset |
| \[Toegewezen\_aan\] | Persoon, vestiging of organisatie waaraan het asset is toegewezen |
| \[Naam\_persoon\] | Naam van de toegewezen persoon |
| \[E-mail\_persoon\] | E-mailadres van de toegewezen persoon |
| \[Organisatie\_asset\] | Organisatie van het asset |
| \[Link\_asset\] | Link naar de assetkaart (voor behandelaars) |
| \[Gewijzigd\_door\] | De behandelaar die de wijziging deed |
| \[Link\_overeenkomst\] | Link om een overeenkomst te ondertekenen in de selfserviceportal (bij de gebeurtenis voor overeenkomsten uit Contractbeheer) |

Goed om te weten:

- Is een veld leeg op de melding, dan blijft de plek in de mail leeg. Een aanhef als *Beste \[Voornaam\_aanmelder\],* wordt dan netjes *Beste,*.
- Een veld met een tikfout, bijvoorbeeld \[Naam aanmelder\] met een spatie, wordt niet ingevuld en blijft letterlijk in de mail staan. Controleer het met Voorbeeld.
- In \[Verzoek\] en \[Laatste\_actie\] verschijnt een vermelding van een behandelaar (met @) alleen als voornaam.
- \[Feedback\_sterren\] en \[Feedback\_link\] leggen bij versturen een feedbacklink vast voor de melding. Zie [Klanttevredenheid: aanmelders om feedback vragen met sterren](/nl/automations/satisfaction).

## Opgemaakte tekst of eigen HTML

- Met **Gebruik standaard mailtemplate voor deze mail** aangevinkt schrijf je het bericht als opgemaakte tekst. Het komt automatisch in de huisstijl van jullie mails. Wijzigt de huisstijl, dan gaan alle mails mee. Dit is de aanbevolen keuze.
- Vink je het uit, dan krijg je een eigen HTML-ontwerp. Je begint met de huisstijl van jullie mails met je bericht erin en past de HTML-code aan. Rechts zie je direct het resultaat. Deze mail volgt de huisstijl niet meer.
- Vink je het weer aan, dan vraagt TicketFox *Standaard mailtemplate gebruiken?* Het eigen ontwerp vervalt; het bericht zelf blijft.

## Voorbeeld

Vul onder het bericht een meldingnummer in en klik op **Voorbeeld**. Laat je het leeg, dan gebruikt TicketFox de nieuwste melding. Je ziet Aan, Onderwerp en de mail zoals de ontvanger hem krijgt, met de velden ingevuld. Het voorbeeld verstuurt niets. Sla eerst op als je het resultaat wilt bewaren.

## Veelvoorkomende problemen

- **Het bericht mag niet leeg zijn.** – schrijf een bericht voordat je opslaat.
- **Bij Aan staat in het voorbeeld (leeg)** – het veld bij Aan is leeg op deze melding, bijvoorbeeld omdat de aanmelder geen e-mailadres heeft. Zo'n mail wordt bij versturen als niet verstuurd vastgelegd.
- **Het sjabloon staat niet bij Mail naar aanmelder** – zet *Actief* en *Beschikbaar in "Mail naar aanmelder" op de melding* aan en controleer de lijn.

## Zie ook

- [Actiebeheer: automatisch e-mailen bij meldingen en assets](/nl/automations/how-automations-work)
- [Gebeurtenissen en voorwaarden instellen in Actiebeheer](/nl/automations/triggers-and-conditions)
- [E-mail versturen vanuit een melding](/nl/email/send-from-ticket)
- [Huisstijl van de e-mails aanpassen](/nl/automations/email-branding)
