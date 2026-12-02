---
title: "Uitgaande mail via een eigen SMTP-server instellen"
description: "TicketFox laten mailen via de SMTP-server van je eigen mailprovider of hostingpartij, met uitleg van alle velden en de meest gemaakte fouten."
source: "KI 000004"
---

# Uitgaande mail via een eigen SMTP-server instellen

Heeft jullie organisatie mail bij een hostingpartij of provider, of een eigen mailserver? Dan kun je TicketFox via die server laten mailen met **SMTP**. De mail komt dan van jullie eigen adres en volgt de instellingen van jullie eigen mailserver. Voor Microsoft 365 en Google zijn er aparte pagina's.

## Voordat je begint

Je hebt in TicketFox het recht **E-mailinstellingen (uitgaande mail, afzender, toegestane domeinen)** (onder *Beheer*) met schrijfrechten nodig. Zoek daarnaast deze gegevens op. Ze staan in de documentatie of het klantpaneel van je provider:

- Het adres van de SMTP-server, bijvoorbeeld `smtp.transip.email` of `smtp.hostinger.com`.
- Poort en beveiliging. Meestal is dat `587` met STARTTLS, of `465` met SSL/TLS.
- De gebruikersnaam (meestal het volledige mailadres) en het wachtwoord van de mailbox waarmee TicketFox verstuurt.

## Stap voor stap

1. Open het hoofdmenu (logo linksboven) en kies **Instellingen → Functionele instellingen → E-mailinstellingen**.
2. Kies in het blok **Uitgaande mailserver** bij **Mail versturen via** de optie **Eigen mailserver (SMTP)**. De SMTP-velden verschijnen.
3. Vul de servergegevens in (zie de uitleg hieronder).
4. Vul het blok **Afzender** in.
5. Sla op.
6. Vul onderaan bij **Testmail** je eigen adres in en klik op **Testmail versturen**. Het resultaat staat direct onder de knop: groen als het gelukt is, rood met de foutmelding van de server als het mislukt.

## De velden

### Uitgaande mailserver

- **SMTP-server** – de servernaam van je provider. Laat je dit leeg, dan gaat de mail via de standaardmailserver (*Mailserver van Foxsoft (standaard)*).
- **Poort** – standaard `587`.
- **Beveiliging** – *STARTTLS (meestal poort 587)* (standaard) of *SSL/TLS (meestal poort 465)*. Kies de combinatie die je provider opgeeft.
- **Gebruikersnaam** – meestal het volledige mailadres.
- **Wachtwoord** – wordt versleuteld opgeslagen en is na opslaan niet meer zichtbaar. Laat het veld leeg als je later iets anders wijzigt; het bestaande wachtwoord blijft dan bewaard.

### Afzender

- **Naam afzender** – de naam die de ontvanger ziet, bijvoorbeeld `Servicedesk Jullieorganisatie`. Leeg betekent de naam van de omgeving.
- **E-mailadres afzender** – leeg betekent de gebruikersnaam van de mailserver. Vul je een ander adres in, dan moet de mailserver namens dat adres mogen versturen.
- **Antwoorden naar** – het adres waar antwoorden van ontvangers naartoe gaan. Kies bijvoorbeeld het adres dat de mailimport leest, zodat reacties automatisch bij de melding komen.

## Tips

- Gebruik een afzenderadres binnen jullie eigen domein waarvoor de mailserver mag versturen. Anders belandt de mail in de spam of wordt hij geweigerd door SPF-, DKIM- of DMARC-controles bij de ontvanger.
- Gebruik een aparte mailbox voor TicketFox, zoals `servicedesk@` of `noreply@`, in plaats van de mailbox van een medewerker. Dan blijft de koppeling werken als iemand uit dienst gaat of zijn wachtwoord wijzigt.
- Wijzigt het wachtwoord van de mailbox, vul het dan ook in TicketFox opnieuw in en verstuur een testmail.

## Veelvoorkomende problemen

- **Time-out of geen verbinding** – servernaam of poort klopt niet, of de combinatie van poort en beveiliging past niet. Probeer 587 met STARTTLS of 465 met SSL/TLS.
- **Authenticatie mislukt (bijvoorbeeld foutcode 535)** – gebruikersnaam of wachtwoord klopt niet. Sommige providers vragen een apart wachtwoord voor applicaties.
- **Testmail gelukt, maar niet ontvangen** – kijk in de spammap en controleer de **Restricties** onderaan de pagina. Die gelden ook voor de testmail.

Meer foutmeldingen staan in [E-mail werkt niet: veelvoorkomende foutmeldingen](/nl/email/troubleshooting).

## Zie ook

- [Hoe verstuurt TicketFox e-mail?](/nl/email/how-email-works)
- [Uitgaande mail via Google Workspace of Gmail instellen](/nl/email/outgoing-google)
- [Mailimport instellen met IMAP (overige providers)](/nl/email/mail-import-imap)
- [E-mail werkt niet: veelvoorkomende foutmeldingen](/nl/email/troubleshooting)
