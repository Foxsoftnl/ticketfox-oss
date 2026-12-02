---
title: "Assets tonen in de selfserviceportal (Mijn objecten)"
description: "Aanmelders zien in de selfserviceportal onder Mijn objecten welke assets aan hen, hun vestiging of hun organisatie zijn toegewezen. Je bepaalt welke soorten, welke tekst en welke assets ze zien."
source: "assets-in-de-selfserviceportal-mijn-objecten"
---

# Assets tonen in de selfserviceportal (Mijn objecten)

In de selfserviceportal staat onder **Mijn objecten** een lijst van de assets die bij de aanmelder horen: zijn laptop en telefoon, en bijvoorbeeld de printer op zijn vestiging. Zo weet de aanmelder welk apparaat hij heeft en kan hij makkelijker een melding maken. Klopt er iets niet, dan meldt hij dat met de link *Laat het ons weten*.

Je regelt dit op drie plekken: de portaalinstellingen (aan/uit en welke soorten), de middelsoort (welke tekst de aanmelder ziet, of de soort helemaal verbergen) en de persoon (alleen eigen objecten of die van de organisatie).

## Voordat je begint

- De functies *Asset Management* en *Selfserviceportal* staan aan (zie [Functies (modules) aan- of uitzetten](/nl/getting-started/modules)).
- Voor de portaalinstellingen heb je het recht *Selfserviceportal: instellingen (algemeen, zoektermen)* nodig, voor de middelsoort *Sjabloondesigner en instellingen Asset Management* (Schrijven), en voor de persoon Schrijven op *Personen*.
- De assets moeten zijn toegewezen aan een persoon, vestiging of organisatie (blok **Toewijzingen** op de assetkaart).

## Welke assets ziet de aanmelder

- Assets die aan de aanmelder zelf zijn toegewezen, onder **Van mij**.
- Assets die aan zijn vestiging zijn toegewezen, onder **Op mijn vestiging**.
- Staat op zijn persoonskaart *'Mijn objecten' toont* op *Organisatie* of *Organisatie + dochterorganisaties*, dan ziet hij ook de assets die zijn toegewezen aan die organisatie(s), aan hun vestigingen en aan collega's van die organisatie(s). Die staan ook in het tweede blok.
- Gearchiveerde assets en assets van een verborgen middelsoort ziet hij nooit.

Per asset ziet de aanmelder het icoon van de middelsoort, het middel-ID (vet), een omschrijving en de naam van de soort. De aanmelder kan in het portaal niets aan de assets wijzigen.

## Stap 1: Mijn objecten aanzetten en soorten kiezen

1. Hoofdmenu (TicketFox-logo) → **Instellingen** → **Module-instellingen → Selfserviceportal → Algemeen**.
2. Zet in het blok **Wat de aanmelder ziet** de schakelaar **Mijn objecten tonen (aan de persoon of zijn vestiging toegewezen)** aan. Standaard staat die aan. Uit: de pagina Mijn objecten verdwijnt uit het portaal.
3. Vink bij **Welke soorten objecten (niets aangevinkt = alle)** de middelsoorten aan die aanmelders mogen zien, bijvoorbeeld alleen Laptop en Mobiele telefoon. Niets aangevinkt betekent: alle soorten.
4. Klik op **Opslaan**.

## Stap 2: de omschrijving per middelsoort

Standaard staat onder het middel-ID de samenvatting van het asset. Die is vaak technisch (serienummers, versies). Per middelsoort kun je een eigen, begrijpelijke tekst voor het portaal instellen.

1. Hoofdmenu → **Modules → Asset Management → Sjabloondesigner** en kies de middelsoort.
2. Klik in het blok **Algemeen** op **Omschrijving SSP instellen**.
3. Typ de tekst en voeg velden in met **Veld invoegen**, op de plek van de cursor. Bijvoorbeeld: `{Merk} {Model}` of `Telefoon {Telefoonnummer}`. Is een veld leeg, dan valt het weg samen met de tekst ervoor.
4. Klik op **Omschrijving instellen** en daarna op **Publiceren**.

Laat je de tekst leeg, dan ziet de aanmelder de samenvatting. In het blok Algemeen van de sjabloondesigner zie je onder de samenvatting de ingestelde portaaltekst, voorafgegaan door *SSP:*.

## Een middelsoort verbergen in het portaal

Sommige soorten horen niet in het portaal, zoals servers, switches of licenties. Vink in hetzelfde venster (**Omschrijving SSP instellen**) **Dit assettype niet weergeven in de selfserviceportal** aan en publiceer. In de sjabloondesigner staat dan *SSP: niet weergegeven*. Dit werkt los van de soorten die je bij de portaalinstellingen hebt aangevinkt: een verborgen soort is nooit zichtbaar.

## Stap 3: eigen objecten of die van de organisatie

Op de persoonskaart staat in het blok **Selfserviceportaal** het veld **'Mijn objecten' toont**:

- **Alleen eigen objecten** – assets van de persoon zelf en van zijn vestiging. Dit is de standaard.
- **Organisatie** – ook alle assets van zijn organisatie, de vestigingen ervan en collega's.
- **Organisatie + dochterorganisaties** – hetzelfde, inclusief de dochterorganisaties.

Gebruik Organisatie bijvoorbeeld voor een contactpersoon of ICT-coördinator van een klant. Welke waarde nieuwe personen krijgen, stel je in bij Hoofdmenu → **Instellingen** → **Module-instellingen → Ondersteunende bestanden → Personen**, blok **Nieuwe personen**, veld **'Mijn objecten' toont**.

## Veelvoorkomende problemen

- **De aanmelder ziet "Er zijn geen objecten aan je toegewezen."** – er is niets aan hem of zijn vestiging toegewezen, of de soorten zijn uitgesloten. Controleer de toewijzingen op de assetkaart, de vestiging op de persoonskaart, de aangevinkte soorten en of de soort verborgen is.
- **Mijn objecten staat niet in het portaal** – *Mijn objecten tonen* staat uit, of de functie Asset Management staat uit.
- **Een nieuwe middelsoort verschijnt niet** – bij *Welke soorten objecten* is een selectie gemaakt waar de nieuwe soort niet bij zit. Vink hem aan.
- **"Onbekend veld in de omschrijving voor de selfserviceportal"** – de tekst bevat een veld dat niet bestaat. Voeg velden in met *Veld invoegen* in plaats van ze te typen.
- **Een gearchiveerd asset staat er niet meer** – klopt: gearchiveerde assets worden in het portaal niet getoond.

## Zie ook

- [Selfserviceportal aanzetten en inrichten](/nl/self-service-portal/set-up)
- [Aanmelders toegang geven tot de selfserviceportal](/nl/self-service-portal/access-for-requesters)
- [Middelsoorten (sjablonen) inrichten in de sjabloondesigner](/nl/assets/asset-types)
- [Assets aanmaken, toewijzen en koppelen](/nl/assets/create-and-link)
