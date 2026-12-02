---
title: "Mailimport instellen met Google Workspace of Gmail"
description: "Een Gmail- of Google Workspace-mailbox via IMAP met een app-wachtwoord koppelen aan de mailimport, zodat binnenkomende mail automatisch meldingen wordt."
source: "KI 000007"
---

# Mailimport instellen met Google Workspace of Gmail

Een mailbox bij Google koppel je aan de mailimport via **IMAP**. Omdat Google inloggen met het gewone wachtwoord blokkeert voor andere programma's, gebruik je een **app-wachtwoord**. Na het koppelen haalt TicketFox elke minuut nieuwe mail op en maakt daar meldingen van.

## Voordat je begint

- Toegang tot het Google-account van de servicedesk.
- Bij Google Workspace: een beheerder die IMAP-toegang en app-wachtwoorden toestaat.
- In TicketFox: het recht **Mailimport (mailboxen die meldingen aanmaken)** met schrijfrechten, en de naam van de **behandelaarsgroep** die de meldingen krijgt.

## Stap 1: IMAP en app-wachtwoord bij Google

1. Log in met het servicedesk-account. Controleer in Gmail via **Instellingen (tandwiel) → Alle instellingen bekijken → Doorsturen en POP/IMAP** dat IMAP beschikbaar is.
2. Zet **Verificatie in twee stappen** aan via [myaccount.google.com/security](https://myaccount.google.com/security).
3. Maak een app-wachtwoord via [myaccount.google.com/apppasswords](https://myaccount.google.com/apppasswords). Geef het een naam, bijvoorbeeld `TicketFox`, en kopieer de 16 tekens zonder spaties.

Bij Google Workspace moet de beheerder dit toestaan in de Admin console, onder **Apps → Google Workspace → Gmail → Eindgebruikerstoegang** (IMAP) en **Beveiliging → Verificatie in twee stappen**.

Gebruik je hetzelfde account ook voor uitgaande mail? Dan kun je hetzelfde app-wachtwoord gebruiken.

## Stap 2: Mailbox toevoegen in TicketFox

1. Open het hoofdmenu en kies **Modules → Meldingenbeheer → Mailimport (mailboxen)**. Klik op **Nieuwe mailbox**.
2. **Naam**: bijvoorbeeld `Servicedesk`. Laat **Actief** aan.
3. **Soort**: *IMAP (gebruikersnaam en wachtwoord)*. Het blok **Server (IMAP)** verschijnt.
4. Vul in:
    - **Server** – `imap.gmail.com`
    - **Poort** – `993` (standaard)
    - **Beveiliging** – *SSL/TLS* (standaard)
    - **Certificaat controleren** – aan laten
    - **Gebruikersnaam** – het volledige mailadres
    - **Wachtwoord** – het app-wachtwoord
    - **Map** – `INBOX`
5. Kies bij **Na verwerken** de optie *Verplaatsen naar map* met bij **Naar map** `Verwerkt`. In Gmail zie je dit terug als het label *Verwerkt*. TicketFox maakt het aan als het nog niet bestaat.
6. Stel rechts **Standaard voor nieuwe meldingen** en de **Regels** in. De Behandelaarsgroep is verplicht.
7. Sla op, klik op **Verbinding testen** en daarna op **Nu ophalen**. Bekijk het resultaat op het tabblad **Logboek**.

## Let op

- Bij *Verplaatsen naar map* en *Verwijderen* haalt TicketFox alle mail in de map op, ook mail die al gelezen is. Ruim oude mail in INBOX eerst op, anders wordt die ook een melding.
- Kies liever niet *Laten staan, als gelezen markeren (gelezen mail wordt niet geïmporteerd)* als ook mensen in deze mailbox werken. TicketFox haalt dan alleen ongelezen mail op, en een mail die iemand al heeft geopend wordt overgeslagen.
- Wijzig je het Google-wachtwoord of zet je tweestapsverificatie uit, dan vervallen de app-wachtwoorden. De mailbox krijgt dan de status *Fout*. Maak een nieuw app-wachtwoord en vul het in bij **Wachtwoord**.
- Het wachtwoordveld blijft leeg nadat je hebt opgeslagen. Laat het leeg als je iets anders wijzigt; het bestaande wachtwoord blijft dan bewaard.

## Zie ook

- [Mailimport: van binnenkomende mail automatisch een melding maken](/nl/email/mail-import)
- [Uitgaande mail via Google Workspace of Gmail instellen](/nl/email/outgoing-google)
- [E-mail werkt niet: veelvoorkomende foutmeldingen](/nl/email/troubleshooting)
