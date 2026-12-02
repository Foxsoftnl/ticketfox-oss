---
title: "E-mail werkt niet: veelvoorkomende foutmeldingen"
description: "Waar je foutmeldingen over e-mail ziet en hoe je de meest voorkomende fouten oplost bij de testmail en de mailimport, voor Microsoft 365, Google en SMTP/IMAP."
source: "KI 000009"
---

# E-mail werkt niet: veelvoorkomende foutmeldingen

Werkt het versturen of ophalen van mail niet, dan geeft TicketFox bijna altijd de foutmelding van de mailserver door. Die melding wijst meestal direct naar de oorzaak. Hieronder staat waar je de foutmelding vindt en wat de bekendste meldingen betekenen.

## Waar zie je de fout?

- **Uitgaande mail** – ga naar **Instellingen → Functionele instellingen → E-mailinstellingen** en verstuur onderaan een **Testmail**. Het resultaat staat direct onder de knop, bijvoorbeeld *Versturen mislukt: …*. Daarboven staat bij *Mail gaat nu via* via welke mailserver de mail nu gaat.
- **Mailimport** – ga naar **Modules → Meldingenbeheer → Mailimport (mailboxen)**. Bij een probleem toont de kolom **Status** *Fout: …* en is de rij rood. Open de mailbox en klik op **Verbinding testen** voor de volledige melding.
- **Eén mail** – kwam een bepaalde mail niet als melding binnen? Open de mailbox en kijk op het tabblad **Logboek**. In de kolom **Resultaat** staat *Genegeerd* of *Fout*, en de kolom **Toelichting** geeft de reden.

## Microsoft 365

Meldingen van Microsoft beginnen met *Aanmelden bij Microsoft mislukt* of *Versturen via Microsoft 365 mislukt*, gevolgd door de tekst van Microsoft.

- **AADSTS7000215 / invalid_client** – het clientgeheim klopt niet of is verlopen. Gebruik de *Waarde* van het geheim, niet de geheim-id. Is het verlopen, maak dan in Entra een nieuw geheim en vul het in bij de mailbox of in de e-mailinstellingen.
- **AADSTS700016** – de Client-ID of Tenant-ID klopt niet, of de twee zijn verwisseld. Neem ze opnieuw over van de pagina Overzicht van de app-registratie.
- **ErrorAccessDenied / 403 / Access is denied** – de machtiging `Mail.ReadWrite` of `Mail.Send` is als gedelegeerde machtiging toegevoegd in plaats van als toepassingsmachtiging, de beheerderstoestemming ontbreekt, of een Application Access Policy sluit deze mailbox uit.
- **ResourceNotFound / mailbox not found** – het adres bij **Mailbox** bestaat niet of heeft geen Exchange Online-mailbox. Een gedeelde mailbox werkt wel.
- **Verbonden, maar de map … bestaat niet** – de naam bij **Map** is niet gevonden. Gebruik `inbox`, of de exacte naam van een map die direct onder de hoofdmap of onder Postvak IN staat.

## Google

- **535-5.7.8 Username and Password not accepted** of **Application-specific password required** – je gebruikt het gewone Google-wachtwoord. Maak een app-wachtwoord en vul dat in.
- **Geen optie voor app-wachtwoorden** – tweestapsverificatie staat uit, of de Workspace-beheerder staat app-wachtwoorden niet toe.
- **Het werkte eerst wel** – het Google-wachtwoord is gewijzigd of tweestapsverificatie is uitgezet. Daarmee vervallen alle app-wachtwoorden. Maak een nieuw app-wachtwoord.

## SMTP en IMAP algemeen

- **Connection timed out of geen verbinding** – verkeerde server of poort, of de beveiliging past niet bij de poort. Probeer voor versturen 587 met STARTTLS of 465 met SSL/TLS, en voor ophalen 993 met SSL/TLS.
- **Authentication failed of foutcode 535** – gebruikersnaam of wachtwoord klopt niet. Let op: na opslaan is het wachtwoordveld leeg. Vul het opnieuw in als je twijfelt of het goed staat.
- **Certificate verify failed** – de servernaam komt niet overeen met het certificaat. Gebruik de servernaam uit de documentatie van je provider.
- **Mail komt aan in de spam** – het afzenderadres hoort niet bij de mailserver. Controleer SPF en DKIM bij je provider, of laat **E-mailadres afzender** leeg zodat het adres van de mailserver wordt gebruikt.

## Testmail gelukt, maar niets ontvangen?

- Kijk in de spammap.
- Controleer de **Restricties** op de pagina E-mailinstellingen. Staat **Mail versturen naar** op *Niemand* of op bepaalde domeinen, dan geldt dat ook voor de testmail. Wordt de testmail omgeleid, dan meldt TicketFox *Testmail omgeleid naar …*; kijk dan in die mailbox.

## Melding niet aangemaakt?

- Controleer of de mailbox **Actief** is en wanneer hij voor het laatst is opgehaald (kolom **Laatst opgehaald**).
- Kijk in het **Logboek** van de mailbox. Staat de mail er niet in, dan is hij niet in de opgegeven map aangekomen. Bij *Laten staan, als gelezen markeren* wordt een mail die iemand al heeft geopend overgeslagen.
- Staat *Alleen bekende afzenders* aan, dan moet de afzender als persoon met dat mailadres in TicketFox staan.
- Afwezigheidsberichten, mail van jullie eigen afzenderadres en mail die al eerder is verwerkt, worden bewust overgeslagen. Stuurt één afzender heel veel mail, dan kan *Te veel mail van één afzender* (Spampreventie) die tijdelijk tegenhouden.

Kom je er niet uit? Neem contact op met de beheerder van jullie TicketFox-installatie. Gebruik je ticketfox.cloud, neem dan contact op met de support van ticketfox.cloud. Vermeld de volledige foutmelding.

## Zie ook

- [Hoe verstuurt TicketFox e-mail?](/nl/email/how-email-works)
- [Mailimport: van binnenkomende mail automatisch een melding maken](/nl/email/mail-import)
- [Mail beperken in een test- of acceptatieomgeving](/nl/email/restrict-mail)
