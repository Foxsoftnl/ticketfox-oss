---
title: "Mailimport instellen met Microsoft 365"
description: "Stap voor stap een Microsoft 365-mailbox koppelen aan de mailimport, zodat binnenkomende mail automatisch een melding of een reactie bij een melding wordt."
source: "KI 000006"
---

# Mailimport instellen met Microsoft 365

Een Microsoft 365-mailbox koppel je aan de mailimport via Microsoft Graph met een app-registratie in Microsoft Entra ID. Microsoft staat inloggen met gebruikersnaam en wachtwoord via IMAP niet meer toe, dus dit is de manier voor Exchange Online. Na het koppelen haalt TicketFox elke minuut nieuwe mail op en maakt daar meldingen van.

## Voordat je begint

- In Microsoft Entra ID: een account met de rol **Toepassingsbeheerder** of **Globale beheerder**.
- De mailbox die TicketFox moet lezen, bijvoorbeeld `servicedesk@organisatie.nl`. Een gedeelde mailbox werkt ook.
- In TicketFox: het recht **Mailimport (mailboxen die meldingen aanmaken)** met schrijfrechten.
- Weet welke **behandelaarsgroep** de nieuwe meldingen moet krijgen. Dat veld is verplicht.

## Stap 1: App-registratie in Microsoft Entra

1. Ga naar [entra.microsoft.com](https://entra.microsoft.com) en kies **Identiteit → Toepassingen → App-registraties → Nieuwe registratie**. Geef als naam bijvoorbeeld `TicketFox`, kies *Alleen accounts in deze organisatiemap* en laat de omleidings-URI leeg. Klik op **Registreren**.
2. Noteer op de pagina Overzicht de **Toepassings-id (client)** en de **Map-id (tenant)**.
3. Open **API-machtigingen → Een machtiging toevoegen → Microsoft Graph → Toepassingsmachtigingen**. Vink `Mail.ReadWrite` aan. Wil je via deze mailbox ook versturen, vink dan ook `Mail.Send` aan.
4. Klik op **Beheerderstoestemming verlenen**. De status moet groen worden.
5. Ga naar **Certificaten en geheimen → Nieuw clientgeheim**. Kopieer direct de **Waarde** (niet de geheim-id) en noteer de vervaldatum.

Heb je al een app-registratie voor uitgaande mail? Dan kun je die gebruiken. Voeg alleen `Mail.ReadWrite` toe en verleen opnieuw beheerderstoestemming.

## Stap 2: Mailbox toevoegen in TicketFox

1. Open het hoofdmenu en kies **Modules → Meldingenbeheer → Mailimport (mailboxen)**. Klik op **Nieuwe mailbox**.
2. **Naam**: bijvoorbeeld `Servicedesk`. **Actief** staat standaard aan; dan wordt er elke minuut opgehaald.
3. **Soort** (blok **Verbinding**): *Microsoft 365 (OAuth)*.
4. Vul in het blok **Microsoft 365** in:
    - **Mailbox** – het mailadres van de mailbox.
    - **Tenant-ID (directory)** – de Map-id uit Entra.
    - **Client-ID (toepassing)** – de Toepassings-id uit Entra.
    - **Clientgeheim** – de waarde van het geheim. Na opslaan is het niet meer zichtbaar. Laat het veld later leeg om het bestaande geheim te houden.
    - **Map** – `inbox` voor Postvak IN. Een andere map zoekt TicketFox op naam in de hoofdmappen en direct onder Postvak IN.
5. Kies bij **Na verwerken** wat er met de mail gebeurt: *Verplaatsen naar map*, *Verplaatsen naar map én als gelezen markeren*, *Laten staan, als gelezen markeren (gelezen mail wordt niet geïmporteerd)* of *Verwijderen*. Bij verplaatsen komt de mail in de map bij **Naar map** (standaard `Verwerkt`). Bestaat die map niet, dan maakt TicketFox hem aan.
6. Stel rechts bij **Standaard voor nieuwe meldingen** de **Lijn**, **Behandelaarsgroep** en eventueel categorie, soort melding, impact en urgentie in. **Soort binnenkomst** staat standaard op *E-mail*. Moet mail aan een alias anders worden ingedeeld, gebruik dan **Afwijkend per adres**.
7. Stel bij **Regels** in of alleen bekende afzenders zijn toegestaan en of een gereedgemelde melding weer opengaat bij een reactie.
8. Sla op en klik op **Verbinding testen**. Je ziet *Verbinding gelukt* of de foutmelding van Microsoft.
9. Stuur een testmail naar de mailbox en klik op **Nu ophalen**. Controleer het resultaat op het tabblad **Logboek**.

## Tips

- Bij *Verplaatsen naar map* en *Verwijderen* haalt TicketFox alle mail in de map op, ook mail die al gelezen is. Staat er nog oude mail in Postvak IN, verplaats die dan eerst, anders wordt elke oude mail een melding.
- Werken er ook mensen in deze mailbox? Kies dan liever *Verplaatsen naar map*. Bij *Laten staan, als gelezen markeren* haalt TicketFox alleen ongelezen mail op, en een mail die iemand al heeft geopend wordt dan overgeslagen.

## Veiligheid

Met `Mail.ReadWrite` als toepassingsmachtiging kan de app standaard bij alle mailboxen in jullie organisatie. Beperk dit in Exchange Online tot de servicedeskmailbox, met een *Application Access Policy* of *RBAC for Applications*.

## Onderhoud

Verloopt het clientgeheim, dan staat in het overzicht bij de mailbox *Fout: …* in de kolom **Status** en wordt de rij rood. Maak dan in Entra een nieuw geheim en plak de waarde in het veld **Clientgeheim**. Gebruik je dezelfde mailbox ook voor uitgaande mail, dan werkt die daarna ook weer.

## Zie ook

- [Mailimport: van binnenkomende mail automatisch een melding maken](/nl/email/mail-import)
- [Mailimport: afwijkende instellingen per ontvangend adres en extra mappen](/nl/email/mail-import-per-address)
- [Spampreventie bij de mailimport](/nl/email/spam-prevention)
- [Uitgaande mail via Microsoft 365 instellen](/nl/email/outgoing-microsoft-365)
- [E-mail werkt niet: veelvoorkomende foutmeldingen](/nl/email/troubleshooting)
