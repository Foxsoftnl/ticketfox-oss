---
title: "Single sign-on met Authentik, Google of een andere OpenID Connect-provider"
description: "TicketFox koppelen aan Authentik, Google, Keycloak of een andere identity provider die OpenID Connect ondersteunt, zodat gebruikers met hun bestaande account inloggen."
source: "KI 000018"
---

# Single sign-on met Authentik, Google of een andere OpenID Connect-provider

TicketFox ondersteunt single sign-on via OpenID Connect, een open standaard. Naast Microsoft Entra ID werkt het dus ook met andere identity providers, zoals Authentik, Keycloak of Google. Deze pagina beschrijft wat je bij de provider en in TicketFox instelt. De werking (koppelen op e-mailadres, keuze per doelgroep, noodtoegang) is gelijk aan die bij Microsoft en staat uitgebreider in [Single sign-on (SSO) met Microsoft Entra ID instellen](/nl/security/sso-microsoft-entra).

## Voordat je begint

- In TicketFox heb je het recht *Inloggen en beveiliging (inloginstellingen, wachtwoordbeleid, SSO)* (schrijven) nodig.
- Bij de provider heb je beheerrechten nodig om een applicatie (client) aan te maken.
- Zoek het omleidingsadres (redirect-URI) op: in TicketFox staat het in de uitleg boven het blok **Single sign-on (SSO)** bij de inloginstellingen. Het eindigt op `/sso/callback`. Hetzelfde adres geldt voor behandelaars en de selfserviceportal.

## Wat TicketFox van de provider verwacht

- **Discovery** – de provider publiceert zijn instellingen op `<issuer-url>/.well-known/openid-configuration`. Open dat adres in je browser: zie je JSON-tekst, dan is de Issuer-URL goed.
- **Vertrouwelijke client** – met een Client-ID en een clientgeheim. TicketFox stuurt het geheim mee in het tokenverzoek (methode `client_secret_post`) en gebruikt daarnaast PKCE.
- **Scopes** – `openid email profile`.
- **E-mailadres** – TicketFox zoekt het e-mailadres in de claim `email`, anders in `preferred_username` of `upn`, en anders via het userinfo-adres van de provider. Zonder e-mailadres kan niemand inloggen.

## Stap 1: applicatie aanmaken bij de provider

### Authentik

1. Maak onder **Applications → Providers** een *OAuth2/OpenID Provider* aan met clienttype *Confidential*.
2. Vul bij de redirect-URI's het adres uit TicketFox in.
3. Maak onder **Applications → Applications** een applicatie aan, bijvoorbeeld met slug `ticketfox`, en koppel de provider.
4. Noteer Client ID en Client Secret. De Issuer-URL is `https://auth.jullieorganisatie.nl/application/o/ticketfox/` (met jullie domein en slug).

### Google Workspace

1. Maak in de Google Cloud Console onder **API's en services → Inloggegevens** een *OAuth-client-ID* van het type *Webapplicatie*. Stel zo nodig eerst het OAuth-toestemmingsscherm in (type *Intern* als alleen jullie eigen domein mag inloggen).
2. Voeg het adres uit TicketFox toe bij **Geautoriseerde omleidings-URI's**.
3. Noteer client-ID en clientgeheim. De Issuer-URL is `https://accounts.google.com`.

### Keycloak

1. Maak in de juiste realm een client van het type *OpenID Connect* met *Client authentication* aan.
2. Vul bij **Valid redirect URIs** het adres uit TicketFox in.
3. Noteer client-ID en geheim (tabblad *Credentials*). De Issuer-URL is `https://<server>/realms/<realm>`.

## Stap 2: instellen in TicketFox

1. Hoofdmenu (TicketFox-logo) → **Instellingen** → **Functionele instellingen → Inloginstellingen**, blok **Single sign-on (SSO)**.
2. Zet **SSO gebruiken** aan.
3. Vul **Tekst op de knop** in, bijvoorbeeld `Authentik` of `Google`. De knop heet dan "Inloggen met Authentik". Standaard staat er `Microsoft`, pas dat dus aan.
4. Vul **Issuer-URL**, **Client-ID** en **Clientgeheim** in.
5. Kies bij **Behandelaars** en **Selfserviceportal** hoe SSO wordt gebruikt: *Geen SSO*, naast de gewone inlogmanier, of *Alleen via SSO*.
6. Laat de noodtoegang aan staan, sla op en test in een privévenster.

## Tips

- Er wordt nooit automatisch een account aangemaakt. Behandelaars en personen moeten al in TicketFox staan, met hetzelfde e-mailadres als bij de provider.
- Test eerst met SSO naast wachtwoord. Kies pas daarna *Alleen via SSO*.
- Wie via SSO inlogt, krijgt geen extra tweestapsverificatie van TicketFox. Regel de tweede factor bij de provider.
- Kom je er bij de eerste koppeling niet uit? Neem contact op met de beheerder van jullie TicketFox-installatie. Gebruik je ticketfox.cloud, neem dan contact op met de support van ticketfox.cloud.

## Veelvoorkomende problemen

- **"De identity provider is niet bereikbaar of de issuer-URL klopt niet."** – Het discovery-adres geeft geen geldige instellingen terug. Controleer de Issuer-URL in je browser met `/.well-known/openid-configuration` erachter.
- **"De identity provider gaf geen e-mailadres door."** – De provider stuurt geen e-mailadres mee. Zorg dat de scope `email` is toegestaan en dat gebruikers een e-mailadres hebben.
- **"Aanmelden bij de identity provider mislukt: …"** – Meestal een verkeerd clientgeheim, een redirect-URI die niet exact klopt, of een provider die het geheim alleen via een andere methode accepteert.
- **"Het antwoord van de identity provider is ongeldig."** – Vaak een verkeerde Client-ID, of een issuer die niet overeenkomt met wat de provider in zijn tokens zet.

## Zie ook

- [Single sign-on (SSO) met Microsoft Entra ID instellen](/nl/security/sso-microsoft-entra)
- [Inloginstellingen: wachtwoordbeleid, tweestapsverificatie en automatisch uitloggen](/nl/security/login-settings)
- [Account geblokkeerd of wachtwoord vergeten](/nl/security/account-locked)
