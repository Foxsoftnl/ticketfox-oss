---
title: "Huisstijl van de e-mails aanpassen"
description: "Zo pas je de opmaak aan die om alle mails van TicketFox heen staat, of zet je de standaardopmaak terug."
source: "actiebeheer-huisstijl-email"
---

# Huisstijl van de e-mails aanpassen

Alle mails met opgemaakte tekst krijgen dezelfde opmaak: een kop met de naam van jullie omgeving, het bericht en onderaan het meldingnummer. Standaard gebruikt TicketFox een eigen, nette opmaak in de huisstijlkleur van jullie omgeving. Wil je jullie eigen ontwerp, bijvoorbeeld met logo en vaste voettekst, dan maak je een eigen opmaak in HTML.

## Voordat je begint

- Je hebt in je rechtengroep het recht **Actiebeheer (e-mailacties en gebeurtenissen)** nodig (onderdeel Beheer), met *Schrijven* om gebeurtenissen en e-mailacties te wijzigen. Meestal heeft de applicatiebeheerder dit.
- Voor een eigen opmaak heb je basiskennis van HTML nodig. Mailprogramma's ondersteunen minder dan een browser; gebruik tabellen en eenvoudige opmaak.

## Waar geldt de opmaak voor?

- Alle e-mailacties met **Gebruik standaard mailtemplate voor deze mail** aangevinkt.
- Mails die een behandelaar zelf opstelt vanuit een melding.
- Niet voor e-mailacties met een eigen HTML-ontwerp: die gebruiken hun eigen opmaak.

De huisstijlkleur in de standaardopmaak gaat automatisch mee als jullie de huisstijl van de omgeving aanpassen. Zie [Huisstijl instellen: logo, kleur en inlogscherm](/nl/getting-started/branding).

## Een eigen opmaak maken

1. Ga in Actiebeheer naar het tabblad **Huisstijl e-mail**.
2. Klik op **Eigen opmaak maken**. De standaardopmaak verschijnt als HTML-code, zodat je die als begin kunt gebruiken.
3. Pas de code aan. Rechts zie je direct een voorbeeld met een voorbeeldbericht.
4. Zet `[Inhoud]` op de plek waar het bericht moet komen. Dit is verplicht.
5. Klik op **Opslaan**.

In de opmaak kun je ook velden gebruiken, zoals \[Omgeving\], \[Meldingnummer\] en \[Korte\_omschrijving\]. Die worden per mail ingevuld.

## Terug naar de standaardopmaak

Klik op **Standaardopmaak herstellen** en bevestig met **Verwijderen**. Je eigen opmaak vervalt en alle mails gebruiken weer de standaardopmaak van TicketFox.

## Mails in de donkere modus

Mails van TicketFox blijven leesbaar als het mailprogramma van de ontvanger een donker thema gebruikt. Test een eigen opmaak daarom ook in een mailprogramma met een donker thema.

## Veelvoorkomende problemen

- **Zet \[Inhoud\] in de opmaak op de plek waar het bericht moet komen.** – je eigen opmaak bevat geen `[Inhoud]`. Zonder die plek kan TicketFox het bericht niet plaatsen.
- **Een mail volgt de nieuwe opmaak niet** – die e-mailactie heeft een eigen HTML-ontwerp. Vink bij de e-mailactie *Gebruik standaard mailtemplate voor deze mail* weer aan.

## Zie ook

- [E-mailacties maken: mailsjablonen met velden](/nl/automations/email-actions)
- [Huisstijl instellen: logo, kleur en inlogscherm](/nl/getting-started/branding)
- [Hoe verstuurt TicketFox e-mail?](/nl/email/how-email-works)
