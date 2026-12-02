---
title: "Namen en labels in TicketFox aanpassen"
description: "Overzicht van de namen, teksten en veldnamen die je zelf kunt aanpassen, zodat TicketFox de woorden van jullie organisatie gebruikt."
source: "beheer-namen-en-labels-aanpassen"
---

# Namen en labels in TicketFox aanpassen

Elke organisatie heeft haar eigen woorden: de een spreekt van een personeelsnummer, de ander van een klantnummer. Op een aantal plekken kun je de namen en teksten in TicketFox daarom zelf aanpassen. Deze pagina geeft een overzicht van wat je kunt aanpassen en waar.

## Voordat je begint

Voor elke instelling heb je het bijbehorende recht nodig (rechtengroep, onderdeel Beheer). Het recht staat hieronder per onderdeel.

## Wat je kunt aanpassen

| Wat | Waar (Hoofdmenu → Instellingen → …) | Recht |
| --- | --- | --- |
| Bedrijfsnaam in hoofdmenu, inlogscherm, portaal en rapporten | Functionele instellingen → Algemeen → *Bedrijfsnaam* | Algemene instellingen |
| Naamweergave van personen en behandelaars | Functionele instellingen → Algemeen → *Naamweergave* | Algemene instellingen |
| Titel op de startpagina van behandelaars | Functionele instellingen → Look & Feel (huisstijl) → *Titel startpagina* | Huisstijl |
| Welkomsttekst op het inlogscherm en tekst boven de SSO-knop | Functionele instellingen → Look & Feel (huisstijl) → blok *Inlogscherm* | Huisstijl |
| Naam van het nummerveld van personen (bv. Personeelsnummer of Klantnummer) | Module-instellingen → Ondersteunende bestanden → Personen → blok *Weergave* → *Naam van het nummerveld* | Instellingen personen |
| Namen van de twee vrije velden op de persoonskaart | Module-instellingen → Ondersteunende bestanden → Personen → *Naam vrij veld 1* en *Naam vrij veld 2* | Instellingen personen |
| De waarden in keuzelijsten (soort melding, status, afmeldcode, reden voor archiveren, …) | De opzoeklijsten onder Functionele instellingen en onder elke module | Algemene instellingen of het instellingenrecht van de module |
| Categorieën en subcategorieën | Module-instellingen → Meldingenbeheer → Categorieën en subcategorieën | Instellingen meldingenbeheer |
| Namen van middelsoorten en hun velden | Sjabloondesigner (Asset Management) | Sjabloondesigner en instellingen Asset Management |

## Namen die afhangen van het type omgeving

Bij het aanmaken van jullie omgeving is vastgelegd of jullie vooral eigen medewerkers helpen (interne servicedesk), vooral klanten (dienstverlener), of allebei. Daarvan hangen een paar standaardnamen af:

| Veld | Interne servicedesk | Dienstverlener | Allebei |
| --- | --- | --- | --- |
| Nummer van een persoon | Personeelsnummer | Klantnummer | Personeels-/klantnummer |
| Nummer van een organisatie | Kostenplaats | Debiteurennummer | Debiteurennummer |
| Standaard soort van een nieuwe persoon | Medewerker | Klant | Klant |

- De naam van het nummerveld van personen pas je zelf aan met *Naam van het nummerveld* (maximaal 40 tekens). Laat je het leeg, dan geldt weer de standaardnaam uit de tabel. De nieuwe naam staat op de persoonskaart, in het aanmelderblok van meldingen en in de selfserviceportal.
- De standaard soort van nieuwe personen kies je bij *Standaard soort* in het blok *Nieuwe personen* op dezelfde pagina.
- Past het type omgeving niet meer bij jullie, bijvoorbeeld omdat jullie ook klanten zijn gaan helpen? Neem dan contact op met de beheerder van jullie TicketFox-installatie; gebruik je ticketfox.cloud, neem dan contact op met de support van ticketfox.cloud.

## Wat je niet kunt aanpassen

De namen van menu's, knoppen, schermen en vaste velden (zoals *Korte omschrijving* en *Verzoek* op een melding) liggen vast. Je ziet ze in de taal die voor jou is ingesteld. Zie [Talen](/nl/administration/languages).

## Zie ook

- [Algemene instellingen: bedrijfsnaam, eigen organisatie en naamweergave](/nl/administration/general-settings)
- [Huisstijl instellen: logo, kleur en inlogscherm](/nl/getting-started/branding)
- [Opzoeklijsten beheren: waarden toevoegen, ordenen, standaard kiezen en archiveren](/nl/administration/lookup-lists)
- [Personen, organisaties en vestigingen aanmaken](/nl/people/people-organisations-sites)
- [Middelsoorten (sjablonen) inrichten in de sjabloondesigner](/nl/assets/asset-types)
