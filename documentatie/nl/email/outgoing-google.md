---
title: "Uitgaande mail via Google Workspace of Gmail instellen"
description: "TicketFox laten mailen vanaf een Gmail- of Google Workspace-adres via SMTP, met een app-wachtwoord of met de SMTP-relay van Google Workspace."
source: "KI 000003"
---

# Uitgaande mail via Google Workspace of Gmail instellen

Wil je dat TicketFox mailt vanaf een adres bij Google, bijvoorbeeld `servicedesk@jullieorganisatie.nl` in Google Workspace of een Gmail-adres? Dan koppel je Google als eigen mailserver via **SMTP**. Je gewone Google-wachtwoord werkt daarvoor niet. Je gebruikt een **app-wachtwoord**, of als Workspace-beheerder de **SMTP-relay** van Google.

## Voordat je begint

- In TicketFox: het recht **E-mailinstellingen (uitgaande mail, afzender, toegestane domeinen)** (onder *Beheer*) met schrijfrechten.
- Toegang tot het Google-account waarmee TicketFox mag mailen. Voor optie B heb je een beheerdersaccount in de Google Admin console nodig.

## Optie A: met een app-wachtwoord (Gmail en Google Workspace)

### 1. App-wachtwoord maken

1. Log in met het account waarmee TicketFox mag mailen.
2. Zet **Verificatie in twee stappen** aan via [myaccount.google.com/security](https://myaccount.google.com/security). Zonder tweestapsverificatie kun je geen app-wachtwoord maken.
3. Ga naar [myaccount.google.com/apppasswords](https://myaccount.google.com/apppasswords). Geef het een naam, bijvoorbeeld `TicketFox`, en klik op **Maken**.
4. Kopieer het wachtwoord van 16 tekens, zonder spaties. Google toont het maar één keer.

Ziet een Workspace-gebruiker de optie voor app-wachtwoorden niet? Dan heeft de beheerder app-wachtwoorden of tweestapsverificatie uitgezet. Vraag de beheerder om het toe te staan, of kies optie B.

### 2. Instellen in TicketFox

1. Open het hoofdmenu en kies **Instellingen → Functionele instellingen → E-mailinstellingen**.
2. Kies bij **Mail versturen via** de optie **Eigen mailserver (SMTP)**.
3. Vul in:
    - **SMTP-server** – `smtp.gmail.com`
    - **Poort** – `587` (standaard)
    - **Beveiliging** – *STARTTLS (meestal poort 587)*. Werkt dat niet in jullie netwerk, gebruik dan poort `465` met *SSL/TLS (meestal poort 465)*.
    - **Gebruikersnaam** – het volledige mailadres.
    - **Wachtwoord** – het app-wachtwoord.
4. Vul in het blok **Afzender** de **Naam afzender** in en eventueel **Antwoorden naar**. Laat **E-mailadres afzender** leeg om het inlogadres te gebruiken, of vul een alias in die in Gmail is ingesteld onder *Instellingen → Accounts → Mail sturen als*. Een ander adres vervangt Google door het inlogadres.
5. Sla op. Verstuur onderaan bij **Testmail** een testmail naar je eigen adres.

## Optie B: SMTP-relay van Google Workspace (voor beheerders)

De SMTP-relay is bedoeld voor applicaties die namens jullie domein mailen. Het dagelijkse maximum ligt hoger dan bij een gewoon account.

1. Ga in de Google Admin console naar **Apps → Google Workspace → Gmail → Routering → SMTP-relayservice → Configureren**.
2. Kies bij Toegestane afzenders *Alleen geregistreerde Apps-gebruikers in mijn domeinen*. Vink bij Verificatie *SMTP-verificatie vereisen* en *TLS-versleuteling vereisen* aan. Sla op.
3. Vul in TicketFox in: **SMTP-server** `smtp-relay.gmail.com`, **Poort** `587`, **Beveiliging** *STARTTLS (meestal poort 587)*, met als gebruikersnaam en wachtwoord het mailadres en een app-wachtwoord van een Workspace-account.
4. Sla op en verstuur een testmail.

## Limieten

Google begrenst het aantal mails per dag: ongeveer 500 voor Gmail en ongeveer 2.000 per gebruiker voor Google Workspace. De relay heeft een ruimere grens. Voor een gewone servicedesk is dat ruim voldoende.

## Tips

- Het wachtwoord wordt versleuteld opgeslagen en is na opslaan niet meer zichtbaar. Laat het veld leeg als je andere instellingen wijzigt; het bestaande wachtwoord blijft dan bewaard.
- Wijzig je het Google-wachtwoord of zet je tweestapsverificatie uit, dan vervallen alle app-wachtwoorden. Maak dan een nieuw app-wachtwoord en vul het in.
- Wil je ook binnenkomende mail van dit account omzetten in meldingen? Zie [Mailimport instellen met Google Workspace of Gmail](/nl/email/mail-import-google).

## Zie ook

- [Hoe verstuurt TicketFox e-mail?](/nl/email/how-email-works)
- [Mailimport instellen met Google Workspace of Gmail](/nl/email/mail-import-google)
- [E-mail werkt niet: veelvoorkomende foutmeldingen](/nl/email/troubleshooting)
