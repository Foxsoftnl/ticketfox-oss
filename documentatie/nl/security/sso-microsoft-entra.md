---
title: "Single sign-on (SSO) met Microsoft Entra ID instellen"
description: "Behandelaars en aanmelders laten inloggen met hun Microsoft-werkaccount. Je maakt een app-registratie in Microsoft Entra en vult de gegevens in bij de inloginstellingen van TicketFox."
source: "KI 000017"
---

# Single sign-on (SSO) met Microsoft Entra ID instellen

Met single sign-on (SSO) loggen behandelaars en aanmelders in met hetzelfde Microsoft-account waarmee ze ook Outlook en Teams gebruiken. Ze hoeven geen apart TicketFox-wachtwoord te onthouden en jullie beheren de toegang centraal in Microsoft Entra ID (voorheen Azure AD). TicketFox gebruikt hiervoor de standaard OpenID Connect.

Je kunt SSO apart instellen voor behandelaars en voor de selfserviceportal. Per groep kies je of SSO een extra mogelijkheid is naast het gewone inloggen, of de enige manier.

## Voordat je begint

- In TicketFox heb je het recht *Inloggen en beveiliging (inloginstellingen, wachtwoordbeleid, SSO)* (schrijven) nodig.
- In Microsoft Entra heb je een account nodig dat app-registraties mag aanmaken, bijvoorbeeld de rol *Toepassingsbeheerder* of *Globale beheerder*.
- Zorg dat de e-mailadressen van behandelaars en personen in TicketFox gelijk zijn aan de adressen in Microsoft. Daarop worden accounts gekoppeld.
- Zoek het omleidingsadres (redirect-URI) op: in TicketFox staat het in de uitleg boven het blok **Single sign-on (SSO)** bij de inloginstellingen. Het eindigt op `/sso/callback`, bijvoorbeeld `https://jullienaam.ticketfox.cloud/sso/callback`.

## Stap 1: app-registratie in Microsoft Entra

1. Ga naar [entra.microsoft.com](https://entra.microsoft.com) → **Identiteit → Toepassingen → App-registraties → Nieuwe registratie**.
2. Geef de registratie een herkenbare naam, bijvoorbeeld `TicketFox SSO`.
3. Kies bij **Ondersteunde accounttypen**: *Alleen accounts in deze organisatiemap*.
4. Kies bij **Omleidings-URI** het platform **Web** en plak het adres uit TicketFox (eindigt op `/sso/callback`). Klik op **Registreren**.
5. Noteer op de overzichtspagina de **Toepassings-id (client)** en de **Map-id (tenant)**.
6. Ga naar **Certificaten en geheimen → Nieuw clientgeheim**. Kies een geldigheidsduur en kopieer direct de **Waarde** (niet de geheim-id). De waarde is later niet meer te zien. Noteer ook de vervaldatum.
7. Controleer bij **API-machtigingen** dat de gedelegeerde machtigingen `openid`, `email` en `profile` aanwezig zijn. Voeg ze anders toe via **Een machtiging toevoegen → Microsoft Graph → Gedelegeerde machtigingen**.

## Stap 2: instellen in TicketFox

1. Hoofdmenu (TicketFox-logo) → **Instellingen** → **Functionele instellingen → Inloginstellingen**. Scrol naar het blok **Single sign-on (SSO)**.
2. Zet **SSO gebruiken** aan. De overige velden verschijnen.
3. Vul de velden in (zie hieronder) en kies per doelgroep hoe SSO wordt gebruikt.
4. Laat de noodtoegang aan staan en sla op.
5. Test in een privévenster van de browser: kies op het inlogscherm *Behandelaar* of *Selfserviceportal* en klik op **Inloggen met Microsoft**.

## De velden

- **Tekst op de knop** – wat er na "Inloggen met" op de knop staat. Standaard: `Microsoft`.
- **Issuer-URL** – `https://login.microsoftonline.com/<map-id>/v2.0`, met jullie Map-id (tenant) uit stap 1.
- **Client-ID** – de Toepassings-id (client) uit stap 1.
- **Clientgeheim** – de waarde van het clientgeheim uit stap 1.
- **Behandelaars** – *Geen SSO*, *SSO naast wachtwoord en passkey* (standaard) of *Alleen via SSO*.
- **Selfserviceportal** – *Geen SSO*, *SSO naast inloglink per e-mail* (standaard) of *Alleen via SSO*.
- **Noodtoegang: beheerders (recht Instellingen omgeving) mogen altijd met wachtwoord inloggen** – standaard aan. Zie hieronder.

Wil je boven de SSO-knop een eigen zin tonen, zoals "Medewerkers loggen in met hun werkaccount"? Dat stel je in bij **Look & Feel (huisstijl)** → **Tekst boven de SSO-knop**.

## Hoe het koppelen werkt

- TicketFox koppelt op **e-mailadres**. Er worden nooit automatisch accounts aangemaakt: de behandelaar of persoon moet al in TicketFox bestaan, met hetzelfde e-mailadres.
- Een behandelaar moet actief zijn en *Heeft toegang* hebben.
- Een aanmelder moet actief zijn en toegang hebben tot de selfserviceportal.
- TicketFox gebruikt het e-mailadres dat Microsoft meestuurt. Ontbreekt dat, dan gebruikt TicketFox de inlognaam (UPN). Wijkt de UPN af van het e-mailadres in TicketFox, dan lukt het inloggen niet.

## Alleen via SSO en noodtoegang

Kies je *Alleen via SSO*, dan verdwijnen wachtwoord, passkey en "Wachtwoord vergeten" van het inlogscherm (bij het portaal ook de inloglink). Met de noodtoegang aan staat er voor behandelaars een link *Noodtoegang voor beheerders* op het inlogscherm. Daarmee kunnen beheerders met schrijfrecht op *Inloggen en beveiliging* nog met hun wachtwoord inloggen, bijvoorbeeld als Microsoft een storing heeft of het clientgeheim is verlopen. Andere behandelaars krijgen bij een wachtwoordpoging de melding "Inloggen gaat via Microsoft."

## Tweestapsverificatie

Wie via SSO inlogt, krijgt geen extra tweestapsverificatie van TicketFox, ook niet als *Tweestapsverificatie verplicht* aan staat. De tweede factor regelt Microsoft, bijvoorbeeld met MFA of voorwaardelijke toegang.

## Tips

- Begin met *SSO naast wachtwoord en passkey*. Zet pas *Alleen via SSO* aan als iedereen succesvol via Microsoft heeft ingelogd.
- Zorg dat minstens één beheerder een werkend wachtwoord heeft voordat je *Alleen via SSO* kiest.
- Zet een herinnering voor de vervaldatum van het clientgeheim. Maak op tijd een nieuw geheim aan in Entra en vul het in TicketFox in.
- Loggen alle behandelaars via SSO in? Dan kun je bij de inloginstellingen **"Wachtwoord vergeten" voor behandelaars** uitzetten.

## Veelvoorkomende problemen

- **"Er is geen behandelaar met e-mailadres … die mag inloggen."** – Het e-mailadres in Microsoft komt niet overeen met dat in TicketFox, of de behandelaar is gearchiveerd of heeft geen *Heeft toegang*. Pas het e-mailadres aan of zet de toegang aan.
- **"Je hebt (nog) geen toegang tot de selfserviceportal met …"** – De persoon bestaat niet met dit e-mailadres, is gearchiveerd of heeft geen portaaltoegang.
- **"De identity provider is niet bereikbaar of de issuer-URL klopt niet."** – Controleer de Issuer-URL: map-id goed en eindigend op `/v2.0`.
- **"Aanmelden bij de identity provider mislukt: …"** – Meestal een fout of verlopen clientgeheim, of een omleidings-URI die niet exact overeenkomt met het adres in TicketFox.
- **"Het antwoord van de identity provider is ongeldig."** – Vaak een verkeerde Client-ID, of een Issuer-URL van een andere tenant.
- **"De inlogpoging is verlopen. Probeer het opnieuw."** – Tussen klikken op de knop en terugkomen zat te veel tijd (meer dan 15 minuten). Probeer opnieuw.

## Zie ook

- [Single sign-on met Authentik, Google of een andere OpenID Connect-provider](/nl/security/sso-openid-connect)
- [Inloginstellingen: wachtwoordbeleid, tweestapsverificatie en automatisch uitloggen](/nl/security/login-settings)
- [Account geblokkeerd of wachtwoord vergeten](/nl/security/account-locked)
- [Huisstijl instellen: logo, kleur en inlogscherm](/nl/getting-started/branding)
