---
title: "Inloginstellingen: wachtwoordbeleid, tweestapsverificatie en automatisch uitloggen"
description: "Uitleg van alle beveiligingsinstellingen voor het inloggen: verplichte tweestapsverificatie, automatisch uitloggen, blokkeren na foute pogingen, &#34;Wachtwoord vergeten&#34; en het wachtwoordbeleid."
source: "KI 000019"
---

# Inloginstellingen: wachtwoordbeleid, tweestapsverificatie en automatisch uitloggen

Bij de inloginstellingen bepaal je hoe streng TicketFox is bij het inloggen. Je stelt in of behandelaars tweestapsverificatie moeten gebruiken, na hoeveel tijd zonder activiteit ze worden uitgelogd, wanneer een account tijdelijk wordt geblokkeerd en aan welke eisen wachtwoorden moeten voldoen. Single sign-on (SSO) stel je op dezelfde pagina in; dat staat op aparte pagina's.

## Voordat je begint

- Je hebt het recht *Inloggen en beveiliging (inloginstellingen, wachtwoordbeleid, SSO)* (schrijven) nodig, onder *Beheer*.
- Ga naar Hoofdmenu (TicketFox-logo) → **Instellingen** → **Functionele instellingen → Inloginstellingen**. Je kunt ook in het veld *Zoek een instelling…* typen op bijvoorbeeld "wachtwoord" of "2fa".
- Wijzigingen gelden direct na **Opslaan** (Ctrl+S).

## Blok Behandelaars

- **Tweestapsverificatie verplicht** – standaard uit. Staat dit aan, dan moet elke behandelaar zonder tweestapsverificatie die eerst instellen. Tot die tijd komt hij na het inloggen alleen op de pagina waar hij tweestapsverificatie aanzet. Wie via SSO inlogt, valt hierbuiten: daar regelt de identity provider de tweede factor. Aanbevolen: aan.
- **Automatisch uitloggen na (minuten inactief)** – standaard 480 minuten (8 uur), instelbaar van 15 tot 10.080 minuten (7 dagen). Na deze tijd zonder activiteit moet de behandelaar opnieuw inloggen.
- **Inlogpogingen voordat het account tijdelijk geblokkeerd wordt** – standaard 5, instelbaar van 3 tot 20.
- **Account geblokkeerd na te veel pogingen (minuten)** – standaard 3 minuten, instelbaar van 1 tot 120. Geldt voor behandelaars én de selfserviceportal, want het is hetzelfde account.
- **"Wachtwoord vergeten" voor behandelaars** – standaard aan. Zet je dit uit, dan staat de link *Wachtwoord vergeten?* niet meer op het inlogscherm voor behandelaars. Handig als iedereen via SSO inlogt.
- **Bestaan van gebruikersgegevens verbergen** – standaard aan. Bij "Wachtwoord vergeten" krijgt iedereen dezelfde melding, of het e-mailadres nu bekend is of niet. Zo is niet uit te proberen welke e-mailadressen een account hebben.

## Blok Wachtwoordbeleid

Het beleid geldt voor elk nieuw of gewijzigd wachtwoord: als een behandelaar zijn eigen wachtwoord wijzigt, bij een resetlink, als een beheerder een wachtwoord instelt en voor portaalwachtwoorden. Bestaande wachtwoorden blijven geldig tot ze worden gewijzigd.

De eisen staan in beeld waar iemand een wachtwoord kiest en vinken af tijdens het typen. Zie [Eenmalig wachtwoord instellen voor een behandelaar of persoon](/nl/security/one-time-password).

- **Minimale lengte** – standaard 12 tekens, instelbaar van 8 tot 64.
- **Hoofd- én kleine letters verplicht** – standaard aan.
- **Cijfer verplicht** – standaard aan.
- **Speciaal teken verplicht** – standaard uit.
- **Uitgelekte wachtwoorden weigeren (controle via Have I Been Pwned, anoniem)** – standaard aan. TicketFox controleert of het wachtwoord voorkomt in een bekend datalek. Het wachtwoord zelf wordt daarbij niet verstuurd, alleen het begin van een onherleidbare vingerafdruk (hash) ervan. Laat dit aan.

## Hoe blokkeren werkt

- TicketFox telt mislukte pogingen per account. Alle inlognamen van een account tellen samen: e-mailadres, personeelsnummer en de inlognaam voor het portaal.
- Is het maximum bereikt, dan ziet de gebruiker: *"Te veel mislukte inlogpogingen. Probeer het over … minuten opnieuw, of vraag de servicedesk om je inlogpogingen te resetten."*
- Na de ingestelde tijd kan hij het opnieuw proberen. Een beheerder kan de blokkade direct opheffen via **Meer → Inlogpogingen resetten** op de behandelaars- of persoonskaart.

## Tips

- Lengte maakt een wachtwoord sterker dan speciale tekens. Een minimum van 12 of meer met de controle op uitgelekte wachtwoorden is een goede basis.
- Zet **Tweestapsverificatie verplicht** pas aan nadat je behandelaars hebt laten weten dat ze een authenticator-app nodig hebben.
- Een korte uitlogtijd is veiliger, maar behandelaars moeten dan vaker inloggen. 480 minuten dekt een werkdag.

## Zie ook

- [Je eigen account: wachtwoord, tweestapsverificatie, passkey en weergave](/nl/getting-started/your-account)
- [Account geblokkeerd of wachtwoord vergeten](/nl/security/account-locked)
- [Single sign-on (SSO) met Microsoft Entra ID instellen](/nl/security/sso-microsoft-entra)
- [Single sign-on met Authentik, Google of een andere OpenID Connect-provider](/nl/security/sso-openid-connect)
