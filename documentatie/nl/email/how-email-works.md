---
title: "Hoe verstuurt TicketFox e-mail?"
description: "Welke mailserver de mail van jullie TicketFox-omgeving verstuurt, wanneer je een eigen mailserver koppelt en waar je dat instelt."
source: "KI 000001"
---

# Hoe verstuurt TicketFox e-mail?

TicketFox verstuurt dagelijks mail: bevestigingen van nieuwe meldingen, berichten aan aanmelders, notificaties aan behandelaars en mails die je vanuit een melding verstuurt. Die mail gaat via één mailserver per omgeving. Standaard is dat de standaardmailserver van de installatie. Wil je dat de mail vanaf jullie eigen domein komt, dan koppel je je eigen mailserver.

## Standaard: de mailserver van de installatie

Een nieuwe omgeving verstuurt alle mail via de standaardmailserver. Je hoeft daarvoor niets in te stellen. In het scherm heet deze keuze **Mailserver van Foxsoft (standaard)**.

- Op ticketfox.cloud is dat de mailserver van ticketfox.cloud. Die bepaalt dan de afzender.
- Bij een eigen installatie is dat de mailserver die de serverbeheerder bij de installatie heeft ingesteld.

De velden **Naam afzender**, **E-mailadres afzender** en **Antwoorden naar** zijn in deze stand verborgen.

Dit is een goede keuze als je snel wilt starten, of als het voor jullie niet uitmaakt vanaf welk adres de mail komt.

## Eigen mailserver

Kies voor een eigen mailserver als je wilt dat aanmelders mail krijgen van een herkenbaar adres, bijvoorbeeld `servicedesk@jullieorganisatie.nl`, en dat antwoorden in jullie eigen mailbox terechtkomen. Er zijn twee mogelijkheden:

- **Eigen Microsoft 365-mailbox** – TicketFox verstuurt via Microsoft Graph met een app-registratie in Microsoft Entra ID. Er is geen wachtwoord van een gebruiker nodig en SMTP AUTH hoeft niet aan te staan. Zie [Uitgaande mail via Microsoft 365 instellen](/nl/email/outgoing-microsoft-365).
- **Eigen mailserver (SMTP)** – voor Google Workspace of Gmail en voor de mailserver van je hostingpartij of provider. Zie [Uitgaande mail via Google Workspace of Gmail instellen](/nl/email/outgoing-google) en [Uitgaande mail via een eigen SMTP-server instellen](/nl/email/outgoing-smtp).

## Voordat je begint

- Je hebt in je rechtengroep het recht **E-mailinstellingen (uitgaande mail, afzender, toegestane domeinen)** nodig (onder *Beheer*), met schrijfrechten. Meestal heeft de applicatiebeheerder dit.
- Voor een eigen mailserver heb je de gegevens van die server nodig. Welke dat zijn, staat in de pagina's per provider.

## Stap voor stap

1. Open het hoofdmenu (logo linksboven) en kies **Instellingen**.
2. Ga naar **Functionele instellingen → E-mailinstellingen**.
3. Kies in het blok **Uitgaande mailserver** bij **Mail versturen via** een van de drie opties. Afhankelijk van je keuze verschijnen de bijbehorende velden.
4. Vul bij een eigen mailserver ook het blok **Afzender** in.
5. Sla op.
6. Vul onderaan bij **Testmail** je eigen mailadres in en klik op **Testmail versturen**. Het resultaat staat direct onder de knop.

## De keuzes bij Mail versturen via

- **Mailserver van Foxsoft (standaard)** – geen verdere instellingen. De standaardmailserver van de installatie bepaalt de afzender.
- **Eigen mailserver (SMTP)** – je vult **SMTP-server**, **Poort** (standaard 587), **Beveiliging**, **Gebruikersnaam** en **Wachtwoord** in.
- **Eigen Microsoft 365-mailbox** – je vult de gegevens van de app-registratie in: **Tenant-ID**, **Client-ID (toepassing)**, **Clientgeheim** en **Mailbox (verzenden als)**. Staat de mailbox al bij de mailimport, dan kun je hem ook kiezen bij **Of: mailbox van Mailboxen**.

## Het blok Afzender

Dit blok is alleen zichtbaar bij een eigen mailserver.

- **Naam afzender** – de naam die de ontvanger ziet. Leeg betekent de naam van de omgeving.
- **E-mailadres afzender** – het adres waarvan de mail komt. Leeg betekent het adres van de mailserver: bij SMTP de gebruikersnaam, bij Microsoft 365 het adres van de mailbox.
- **Antwoorden naar** – als een ontvanger op Beantwoorden klikt, gaat het antwoord naar dit adres. Handig als dat het adres is dat de mailimport leest.

## Testmail

In het blok **Testmail** staat bij *Mail gaat nu via* via welke mailserver de mail nu gaat, bijvoorbeeld *Mailserver van Foxsoft* of *Eigen SMTP-server smtp.voorbeeld.nl*. Heb je net iets gewijzigd, sla dan eerst op. De testmail gebruikt de opgeslagen instellingen.

## Goed om te weten

- Kies je *Eigen mailserver (SMTP)* maar laat je de SMTP-server leeg, of kies je *Eigen Microsoft 365-mailbox* zonder de gegevens in te vullen of een mailbox te kiezen, dan gaat de mail gewoon via de standaardmailserver. In het blok Testmail zie je dat terug.
- De **Restricties** op dezelfde pagina gelden voor alle mail, ook voor de testmail. Zie [Mail beperken in een test- of acceptatieomgeving](/nl/email/restrict-mail).
- Mail ontvangen en daar automatisch meldingen van maken is een aparte functie: de **mailimport**. Zie [Mailimport: van binnenkomende mail automatisch een melding maken](/nl/email/mail-import).

## Mails in de donkere modus

Alle mails van TicketFox hebben een eigen donkere modus. Staat het mailprogramma van de ontvanger op een donker thema, zoals in Outlook, Outlook.com of Apple Mail, dan blijven tekst, knoppen en het logo goed leesbaar. Het logo krijgt daar lichte tekst. Je hoeft hiervoor niets in te stellen.

## Zie ook

- [Uitgaande mail via Microsoft 365 instellen](/nl/email/outgoing-microsoft-365)
- [Uitgaande mail via Google Workspace of Gmail instellen](/nl/email/outgoing-google)
- [Uitgaande mail via een eigen SMTP-server instellen](/nl/email/outgoing-smtp)
- [E-mail werkt niet: veelvoorkomende foutmeldingen](/nl/email/troubleshooting)
- [Mail beperken in een test- of acceptatieomgeving](/nl/email/restrict-mail)
