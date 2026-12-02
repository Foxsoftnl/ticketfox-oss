---
title: "Uitgaande mail via Microsoft 365 instellen"
description: "Stap voor stap TicketFox laten mailen vanuit jullie eigen Microsoft 365-mailbox, zoals servicedesk&#64;organisatie.nl, met een app-registratie in Microsoft Entra ID."
source: "KI 000002"
---

# Uitgaande mail via Microsoft 365 instellen

Met deze koppeling verstuurt TicketFox alle mail vanuit een mailbox in jullie eigen Microsoft 365-omgeving. Aanmelders zien dan jullie eigen adres als afzender, en de verzonden mail volgt jullie eigen mailbeleid. TicketFox gebruikt hiervoor Microsoft Graph met een app-registratie. Er is geen wachtwoord van een gebruiker nodig en SMTP AUTH hoeft niet aan te staan.

## Voordat je begint

- In Microsoft Entra ID: een account met de rol **Toepassingsbeheerder** of **Globale beheerder**. Beheerderstoestemming verlenen kan alleen met voldoende rechten.
- Een mailbox in Exchange Online waarmee TicketFox mag versturen, bijvoorbeeld `servicedesk@jullieorganisatie.nl`. Een gedeelde mailbox werkt ook.
- In TicketFox: het recht **E-mailinstellingen (uitgaande mail, afzender, toegestane domeinen)** met schrijfrechten. Wil je een mailbox van de mailimport gebruiken (zie hieronder), dan heb je ook het recht **Mailimport (mailboxen die meldingen aanmaken)** nodig.

## Stap 1: App-registratie maken in Microsoft Entra

1. Ga naar [entra.microsoft.com](https://entra.microsoft.com) en kies **Identiteit → Toepassingen → App-registraties → Nieuwe registratie**.
2. Geef een naam, bijvoorbeeld `TicketFox`. Kies bij Ondersteunde accounttypen *Alleen accounts in deze organisatiemap*. Een omleidings-URI is niet nodig. Klik op **Registreren**.
3. Noteer op de pagina **Overzicht** de **Toepassings-id (client)** en de **Map-id (tenant)**. Die heb je straks nodig in TicketFox.

## Stap 2: Machtigingen geven

1. Open **API-machtigingen → Een machtiging toevoegen → Microsoft Graph → Toepassingsmachtigingen**. Kies dus niet voor gedelegeerde machtigingen.
2. Vink `Mail.Send` aan. Gebruik je dezelfde mailbox ook voor de mailimport, vink dan ook `Mail.ReadWrite` aan.
3. Klik op **Beheerderstoestemming verlenen voor &lt;organisatie&gt;**. De status van de machtigingen moet groen worden.

## Stap 3: Clientgeheim maken

1. Ga naar **Certificaten en geheimen → Nieuw clientgeheim**. Kies een looptijd, bijvoorbeeld 24 maanden.
2. Kopieer direct de **Waarde**, niet de geheim-id. De waarde is later niet meer te zien.
3. Zet de vervaldatum in je agenda. Na het verlopen stopt het versturen tot je een nieuw geheim invult.

## Stap 4: Instellen in TicketFox

1. Open het hoofdmenu en kies **Instellingen → Functionele instellingen → E-mailinstellingen**.
2. Kies bij **Mail versturen via** de optie **Eigen Microsoft 365-mailbox**.
3. Vul in:
    - **Tenant-ID** – de Map-id (tenant) uit Entra.
    - **Client-ID (toepassing)** – de Toepassings-id (client) uit Entra.
    - **Clientgeheim** – de waarde van het geheim. Na opslaan is het niet meer zichtbaar.
    - **Mailbox (verzenden als)** – het mailadres van de mailbox.
4. Vul in het blok **Afzender** eventueel in:
    - **Naam afzender** – leeg betekent de naam van de omgeving.
    - **E-mailadres afzender** – leeg betekent het adres van de mailbox. Vul je een ander adres in, dan moet de mailbox namens dat adres mogen versturen.
    - **Antwoorden naar** – waar antwoorden van ontvangers naartoe gaan.
5. Sla op. Vul onderaan bij **Testmail** je eigen adres in en klik op **Testmail versturen**. Bij *Mail gaat nu via* staat dan *Eigen Microsoft 365-mailbox* met het adres.

## Een mailbox van de mailimport gebruiken

Leest TicketFox dezelfde mailbox al uit voor de mailimport? Dan hoef je de gegevens niet nog een keer in te vullen. Kies in stap 4 bij **Of: mailbox van Mailboxen** de mailbox die onder **Modules → Meldingenbeheer → Mailimport (mailboxen)** staat. TicketFox gebruikt dan de tenant, client en het geheim van die mailbox. Zorg dat de app-registratie dan zowel `Mail.ReadWrite` als `Mail.Send` heeft.

## Toegang beperken tot één mailbox

Een toepassingsmachtiging geeft standaard toegang tot alle mailboxen in jullie organisatie. Beperk dit in Exchange Online tot alleen de servicedeskmailbox, met een *Application Access Policy* of met *RBAC for Applications*. Je Microsoft-beheerder kan dit instellen.

## Veelvoorkomende problemen

- **De mailbox staat niet in de keuzelijst bij Of: mailbox van Mailboxen** – alleen mailboxen met Soort *Microsoft 365 (OAuth)* worden getoond. Controleer de soort bij de mailbox.
- **De mailbox van de mailimport krijgt de status Fout** terwijl versturen werkt – de mailbox staat op **Actief**, maar de app heeft alleen `Mail.Send`. Zet Actief uit, of geef ook `Mail.ReadWrite`.
- **Testmail mislukt met een AADSTS-code** – zie [E-mail werkt niet: veelvoorkomende foutmeldingen](/nl/email/troubleshooting).

## Zie ook

- [Hoe verstuurt TicketFox e-mail?](/nl/email/how-email-works)
- [Mailimport instellen met Microsoft 365](/nl/email/mail-import-microsoft-365)
- [E-mail werkt niet: veelvoorkomende foutmeldingen](/nl/email/troubleshooting)
