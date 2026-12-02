---
title: "Aanmelders toegang geven tot de selfserviceportal"
description: "Zo geef je personen toegang tot de selfserviceportal, bepaal je wat ze zien en stuur je een inloglink of stel je een portaalwachtwoord in."
source: "KI 000024, portaal-aanvulling-ki-000024-mijn-aanvragen-en-objecten"
---

# Aanmelders toegang geven tot de selfserviceportal

Een aanmelder logt in op de selfserviceportal met zijn persoonskaart in TicketFox. Of iemand mag inloggen, hangt af van de instelling **Wie mag inloggen** en van het vinkje **Toegang** op de persoonskaart. Daarna kies je per persoon wat hij in het portaal van anderen te zien krijgt en hoe hij de eerste keer inlogt.

## Voordat je begint

- De selfserviceportal staat aan (**Instellingen → Functionele instellingen → Functies (aan/uit)**).
- Je hebt het recht **Personen** (onderdeel Relaties) met *Schrijven* nodig om persoonskaarten aan te passen.
- De persoon heeft een e-mailadres als hij met een inloglink gaat inloggen.

## Stap voor stap

1. Open de **persoonskaart** (Hoofdmenu → Overzicht ▸ Relaties → Personen) of maak een nieuwe persoon aan.
2. Vul bij **Contactgegevens** het **E-mail** in.
3. Zet in het blok **Selfserviceportaal** het vinkje **Toegang** aan.
4. Laat in het blok **Inloggen** het veld **Inlognaam** leeg om het e-mailadres als inlognaam te gebruiken, of vul een eigen inlognaam in.
5. Kies bij **'Mijn aanvragen' toont** en **'Mijn objecten' toont** wat de persoon ziet (zie hieronder).
6. Sla de kaart op.
7. Klik op het sleutelpictogram naast **Inlognaam**. Kies **Inloglink mailen** of vul een **Nieuw wachtwoord** in en klik op **Instellen**.

## Inloglink of portaalwachtwoord

- **Inloglink mailen** – opent het tabblad *Inloglink versturen* met een voorbeeldmail. Je kunt de tekst aanpassen voordat je verstuurt. De link wordt pas bij versturen gemaakt, werkt 20 minuten en één keer.
- **Portaalwachtwoord** – de persoon logt in met zijn inlognaam (of e-mailadres) en dit wachtwoord. Handig voor een gedeeld account, zoals het storingsaccount van een klant. Na het instellen is de persoon op andere apparaten niet meer automatisch ingelogd.

Welke manieren van inloggen beschikbaar zijn, bepaal je bij **Inloggen met** in de portaalinstellingen. Aanmelders kunnen op het inlogscherm ook zelf een inloglink aanvragen.

Is de persoon gekoppeld aan een behandelaar, dan is er één account. Hij logt dan in met de inlognaam en het wachtwoord van de behandelaar.

## Wat ziet de aanmelder

**'Mijn aanvragen' toont** bepaalt welke meldingen en aanvragen de persoon in het portaal ziet:

- **Alleen eigen aanvragen** – standaard.
- **Afdeling** of **Kostenplaats** – ook die van collega's met dezelfde afdeling of kostenplaats.
- **Organisatie**, **Organisatie + dochterorganisaties** of **Alle organisaties**.

**'Mijn objecten' toont** heeft de keuzes *Alleen eigen objecten*, *Organisatie* en *Organisatie + dochterorganisaties*. Dit veld zie je alleen als Asset Management aan staat.

## Meer over Mijn aanvragen

- Ziet iemand meer dan zijn eigen aanvragen, dan staat in het portaal bij Mijn aanvragen de schakelaar **Alleen mijn aanvragen tonen**. Daarmee filtert hij snel op zijn eigen meldingen. Ook kan hij filteren op *Open*, *Gesloten* of *Alle*, en bij **Soort aanvraag** op *Meldingen* of *Aanvragen (wijzigingen)*.
- Staat in de portaalinstellingen **Ook meldingen van collega's (zelfde organisatie) tonen** aan, dan geldt dat voor iedereen met *Alleen eigen aanvragen*: zij zien dan de aanvragen van hun hele organisatie. Wil je per persoon kiezen, laat die instelling dan uit en gebruik het veld op de persoonskaart.
- Een manager ziet daarnaast de aanvragen van zijn medewerkers en zijn vestiging, als in de portaalinstellingen *Managers zien de aanvragen van hun mensen* aan staat. Zie [Akkoord van de manager bij aanvragen](/nl/self-service-portal/manager-approval).

## Meer over Mijn objecten

- **Alleen eigen objecten** toont de objecten die aan de persoon zelf of aan zijn vestiging zijn toegewezen.
- **Organisatie** (of **Organisatie + dochterorganisaties**) toont daarnaast alles wat aan de organisatie, haar vestigingen of haar mensen is toegewezen.
- In de portaalinstellingen beperk je met *Welke soorten objecten (niets aangevinkt = alle)* voor iedereen welke soorten er staan.
- Een hele assetsoort verberg je in de sjabloondesigner met **Dit assettype niet weergeven in de selfserviceportal**. Daar stel je ook de **Omschrijving in de selfserviceportal** in: de tekst onder het vetgedrukte middel-ID in Mijn objecten.

## Zelf een wachtwoord instellen

Een aanmelder die met een inloglink binnenkomt, kan in het portaal via **Mijn profiel** zelf een wachtwoord instellen (*Wachtwoord instellen* of *Wachtwoord wijzigen*). Daarna kan hij ook direct inloggen met zijn inlognaam of e-mailadres, als bij *Inloggen met* een wachtwoord is toegestaan. Is de persoon gekoppeld aan een behandelaar, dan is dit hetzelfde wachtwoord als voor het behandelaarsgedeelte. Inloggen met single sign-on stel je in bij de inloginstellingen; zie [Single sign-on (SSO) met Microsoft Entra ID instellen](/nl/security/sso-microsoft-entra).

## Standaard voor nieuwe personen

Ga naar Hoofdmenu (TicketFox-logo) → **Instellingen** → **Module-instellingen → Ondersteunende bestanden → Personen**. In het blok **Nieuwe personen** zet je *Toegang selfserviceportaal* standaard aan en kies je de standaard voor 'Mijn aanvragen' en 'Mijn objecten'. Dit geldt alleen voor personen die je daarna aanmaakt.

Staat **Wie mag inloggen** op *Iedere persoon met een e-mailadres of portaalwachtwoord*, dan is het vinkje Toegang niet nodig.

## Veelvoorkomende problemen

- **De aanmelder krijgt geen inloglink** – Er staat geen of een verkeerd e-mailadres op de kaart, of de mail is in de spam beland. Controleer het adres en vraag de aanmelder in de map Ongewenst te kijken.
- **"Deze inloglink is verlopen of al gebruikt."** – De link is ouder dan 20 minuten of al een keer gebruikt. Stuur een nieuwe link of laat de aanmelder er zelf een aanvragen.
- **Inloggen lukt niet, ook met de juiste gegevens** – Het vinkje Toegang staat uit, de persoon is gearchiveerd of het account is tijdelijk geblokkeerd na te veel pogingen. Gebruik op de persoonskaart **Inlogpogingen resetten**.

## Zie ook

- [Selfserviceportal aanzetten en inrichten](/nl/self-service-portal/set-up)
- [Personen, organisaties en vestigingen aanmaken](/nl/people/people-organisations-sites)
- [Akkoord van de manager bij aanvragen](/nl/self-service-portal/manager-approval)
- [Account geblokkeerd of wachtwoord vergeten](/nl/security/account-locked)
