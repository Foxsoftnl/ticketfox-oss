---
title: "Mailimport instellen met IMAP (overige providers)"
description: "Een mailbox van een hostingpartij, provider of eigen mailserver via IMAP koppelen aan de mailimport, met uitleg van alle velden."
source: "KI 000008"
---

# Mailimport instellen met IMAP (overige providers)

Staat de servicedeskmailbox niet bij Microsoft 365 of Google, maar bij een hostingpartij, een internetprovider of op een eigen mailserver? Dan koppel je die aan de mailimport via **IMAP**. TicketFox logt dan elke minuut in met gebruikersnaam en wachtwoord, haalt nieuwe mail op en maakt daar meldingen van.

## Voordat je begint

Je hebt in TicketFox het recht **Mailimport (mailboxen die meldingen aanmaken)** met schrijfrechten nodig. Zoek daarnaast deze gegevens op in de documentatie of het klantpaneel van je provider:

- De IMAP-server, bijvoorbeeld `imap.transip.email` of `imap.hostinger.com`.
- Poort en beveiliging. Bijna altijd is dat `993` met *SSL/TLS*.
- De gebruikersnaam (meestal het mailadres) en het wachtwoord van de mailbox.
- De behandelaarsgroep die de nieuwe meldingen moet krijgen.

## Stap voor stap

1. Open het hoofdmenu en kies **Modules → Meldingenbeheer → Mailimport (mailboxen)**. Klik op **Nieuwe mailbox**.
2. Vul een **Naam** in, bijvoorbeeld `Servicedesk`. **Actief** staat standaard aan.
3. Kies in het blok **Verbinding** bij **Soort** de optie *IMAP (gebruikersnaam en wachtwoord)*. Het blok **Server (IMAP)** verschijnt.
4. Vul de servergegevens in (zie de uitleg hieronder).
5. Kies bij **Na verwerken** wat er met de mail gebeurt.
6. Stel rechts **Standaard voor nieuwe meldingen**, eventueel **Afwijkend per adres** en de **Regels** in.
7. Sla op en klik op **Verbinding testen**. Werkt dat, stuur dan een testmail naar de mailbox en klik op **Nu ophalen**. Het resultaat zie je op het tabblad **Logboek**.

## De velden bij Server (IMAP)

- **Server** – de IMAP-server van je provider.
- **Poort** – standaard `993`.
- **Beveiliging** – *SSL/TLS* (standaard), *STARTTLS* (meestal poort 143) of *Geen*. Gebruik *Geen* alleen bij een interne server die geen versleuteling kent.
- **Certificaat controleren** – standaard aan. Zet het alleen uit bij een interne server met een eigen certificaat.
- **Gebruikersnaam** – meestal het volledige mailadres.
- **Wachtwoord** – wordt na opslaan niet meer getoond. Laat het leeg als je iets anders wijzigt; het bestaande wachtwoord blijft dan bewaard.
- **Map** – de map waaruit wordt opgehaald, meestal `INBOX`.

## Na verwerken

- **Verplaatsen naar map** – de mail gaat naar de map bij **Naar map** (standaard `Verwerkt`). Bestaat die map niet, dan maakt TicketFox hem aan. Dit is de aanbevolen keuze.
- **Verplaatsen naar map én als gelezen markeren** – hetzelfde, en de mail staat daarna als gelezen in de map.
- **Laten staan, als gelezen markeren (gelezen mail wordt niet geïmporteerd)** – TicketFox haalt alleen ongelezen mail op. Een mail die iemand al heeft geopend, wordt dus niet geïmporteerd.
- **Verwijderen** – de mail wordt na verwerken verwijderd. De mail blijft wel bewaard bij de melding.

Mappen en submappen hoef je niet over te typen: met **Mappen ophalen** kies je ze uit de mailbox.

Bij verplaatsen en bij *Verwijderen* haalt TicketFox alle mail in de map op, ook gelezen mail. Ruim oude mail eerst op voordat je de mailbox activeert.

## Veelvoorkomende problemen

- **Verbonden, maar de map bestaat niet** – de naam bij **Map** klopt niet. Gebruik `INBOX` of de exacte mapnaam zoals de mailserver die kent.
- **Time-out of geen verbinding** – servernaam, poort of beveiliging klopt niet. Probeer 993 met SSL/TLS.
- **Inloggen mislukt** – gebruikersnaam of wachtwoord klopt niet, of de provider vraagt een apart wachtwoord voor applicaties.

## Microsoft 365?

Gebruik voor Microsoft 365 niet IMAP maar de soort *Microsoft 365 (OAuth)*. Microsoft staat inloggen met gebruikersnaam en wachtwoord via IMAP niet meer toe. Zie [Mailimport instellen met Microsoft 365](/nl/email/mail-import-microsoft-365).

## Zie ook

- [Mailimport: van binnenkomende mail automatisch een melding maken](/nl/email/mail-import)
- [Mailimport: afwijkende instellingen per ontvangend adres en extra mappen](/nl/email/mail-import-per-address)
- [Spampreventie bij de mailimport](/nl/email/spam-prevention)
- [Mailimport instellen met Google Workspace of Gmail](/nl/email/mail-import-google)
- [Uitgaande mail via een eigen SMTP-server instellen](/nl/email/outgoing-smtp)
- [E-mail werkt niet: veelvoorkomende foutmeldingen](/nl/email/troubleshooting)
