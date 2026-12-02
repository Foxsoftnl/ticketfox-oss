---
title: "Checklist: een nieuwe TicketFox-omgeving inrichten"
description: "De aanbevolen volgorde om een nieuwe TicketFox-omgeving in te richten, van functies en huisstijl tot e-mail, het portaal en de AVG. Per stap staat waar je het instelt en welke pagina je verder helpt."
source: "KI 000013, aanvulling-ki-000013-importeren"
---

# Checklist: een nieuwe TicketFox-omgeving inrichten

Een nieuwe omgeving richt je het makkelijkst in een vaste volgorde in. Sommige stappen bouwen op elkaar voort: categorieën verwijzen naar behandelaarsgroepen, en streefdatums hangen af van werktijden en de prioriteitenmatrix. Volg je deze volgorde, dan hoef je weinig terug te gaan.

Je hoeft niet alles in één keer te doen. De stappen onder *Basis* en *Mensen en rechten* en de eerste stap onder *Meldingen* heb je nodig om meldingen te kunnen behandelen. De rest kun je daarna inrichten.

## Voordat je begint

- Je hebt een behandelaarsaccount met de rechten voor de instellingen die je inricht, zoals *Algemene instellingen*, *Huisstijl*, *Inloggen en beveiliging* en *E-mailinstellingen* (lezen en schrijven). Een SaaS Admin heeft die altijd. Voor de instellingen van meldingen heb je ook *Instellingen meldingenbeheer* nodig.
- Bijna alles staat onder **Hoofdmenu (TicketFox-logo) → Instellingen**. Gebruik het zoekveld *Zoek een instelling…* als je een pagina niet kunt vinden. Je kunt ook **Hoofdmenu → Modules** gebruiken: daar staan per module de overzichten en instellingen bij elkaar.
- Werk je met een acceptatieomgeving, dan kun je daar eerst proberen. Bij ticketfox.cloud regelt de hosting een acceptatieomgeving op verzoek. Zie [Acceptatieomgeving: testen zonder productie te raken](/nl/administration/acceptance-environment).

## Basis

1. **Functies aan of uit** – bepaal welke onderdelen jullie gebruiken, zoals Wijzigingsbeheer, Probleembeheer, Kennissysteem, Asset Management, Contractbeheer, Taken, Mobiele app en Selfserviceportal. Wat uit staat, hoef je ook niet in te richten. *Instellingen → Functionele instellingen → Functies (aan/uit)*. Zie [Functies (modules) aan- of uitzetten](/nl/getting-started/modules).
2. **Algemeen** – de naam van jullie organisatie en hoe namen worden weergegeven. *Instellingen → Functionele instellingen → Algemeen*.
3. **Huisstijl** – huisstijlkleur, logo, foto en teksten op het inlogscherm. *Instellingen → Functionele instellingen → Look & Feel (huisstijl)*. Zie [Huisstijl instellen: logo, kleur en inlogscherm](/nl/getting-started/branding).
4. **Land en taal** – tijdzone, werkdagen, begin en einde van de werkdag, feestdagen en eigen sluitingsdagen. Deze bepalen hoe streefdatums worden berekend. *Instellingen → Functionele instellingen → Land en taal*. Zie [Werktijden, feestdagen en servicewindows](/nl/tickets/working-hours).

## Mensen en rechten

1. **Personen, organisaties en vestigingen** – de aanmelders en de organisaties en vestigingen waar ze bij horen. Zie [Personen, organisaties en vestigingen aanmaken](/nl/people/people-organisations-sites).
2. **Behandelaars, behandelaarsgroepen en rechtengroepen** – maak eerst de rechtengroepen (wie mag wat) en behandelaarsgroepen (wie pakt welk werk op). Maak daarna de behandelaars aan, koppel ze en verstuur de uitnodigingen. Zie [Rechtengroepen: bepalen wie wat mag](/nl/people/permission-groups), [Behandelaarsgroepen en automatisch toewijzen](/nl/people/operator-groups) en [Nieuwe behandelaar toevoegen en uitnodigen](/nl/people/add-operator).

**Bestaande gegevens overzetten** – komen jullie van een ander systeem, exporteer daar dan de organisaties, vestigingen, personen, leveranciers en assets naar Excel of CSV en importeer ze via Hoofdmenu → **Modules** → blok **Importeren** (bij Ondersteunende bestanden en Asset Management), in die volgorde. Zie [Personen, organisaties, vestigingen, leveranciers en assets importeren uit Excel of CSV](/nl/administration/import-from-excel).

## Meldingen

1. **Categorieën, prioriteiten en nummering** – categorieën en subcategorieën met een standaard behandelaarsgroep, de prioriteitenmatrix met doorlooptijden en eventueel een eigen meldingnummer. *Instellingen → Module-instellingen → Meldingenbeheer*. Zie [Categorieën en standaard behandelaarsgroep instellen](/nl/tickets/categories), [Prioriteitenmatrix en doorlooptijden (SLA)](/nl/tickets/priority-matrix) en [Meldingnummering aanpassen](/nl/tickets/numbering).
2. **E-mail** – kies of TicketFox verstuurt via *Mailserver van Foxsoft (standaard)*, de standaard mailserver van omgevingen op ticketfox.cloud, of via jullie eigen mailserver, en stel de mailimport in zodat binnenkomende mail automatisch een melding wordt. *Instellingen → Functionele instellingen → E-mailinstellingen*. Zie [Hoe verstuurt TicketFox e-mail?](/nl/email/how-email-works) en [Mailimport: van binnenkomende mail automatisch een melding maken](/nl/email/mail-import).
3. **Notificaties** – of behandelaars het belletje en browsermeldingen gebruiken en wat standaard aan staat. Zie [Notificaties: het belletje en browsermeldingen](/nl/tickets/notifications).

## Beveiliging

1. **Inloggen** – wachtwoordbeleid, tweestapsverificatie verplicht of niet, automatisch uitloggen en eventueel single sign-on. *Instellingen → Functionele instellingen → Inloginstellingen*. Zie [Inloginstellingen: wachtwoordbeleid, tweestapsverificatie en automatisch uitloggen](/nl/security/login-settings) en [Single sign-on (SSO) met Microsoft Entra ID instellen](/nl/security/sso-microsoft-entra).

## Selfserviceportal, kennis en assets

1. **Selfserviceportal** – wie mag inloggen, hoe nieuwe meldingen binnenkomen, diensten en formulieren en de startpagina. Zie [Selfserviceportal aanzetten en inrichten](/nl/self-service-portal/set-up), [Aanmelders toegang geven tot de selfserviceportal](/nl/self-service-portal/access-for-requesters) en [Diensten en formulieren maken in de selfserviceportal](/nl/self-service-portal/services-and-forms).
2. **Kennisbank** – mappen aanmaken en de eerste kennisitems schrijven. Zie [Kennisitems maken en publiceren in de selfserviceportal](/nl/knowledge-base/knowledge-articles).
3. **Assets** – middelsoorten inrichten in de sjabloondesigner en daarna de assets vastleggen. Zie [Middelsoorten (sjablonen) inrichten in de sjabloondesigner](/nl/assets/asset-types) en [Assets aanmaken, toewijzen en koppelen](/nl/assets/create-and-link).

## Afronden

1. **Verantwoord datagebruik** – bewaartermijnen en anonimiseren volgens de AVG. *Instellingen → Functionele instellingen → Verantwoord datagebruik*. Zie [AVG: anonimiseren en bewaartermijnen instellen](/nl/administration/gdpr).
2. **Proefdraaien** – maak een paar testmeldingen aan, zowel via mail als via het portaal. Controleer of ze bij de juiste behandelaarsgroep terechtkomen, of de streefdatum klopt en of de mails goed aankomen.

## Hulp bij de inrichting

Kom je er niet uit, neem dan contact op met de beheerder van jullie TicketFox-installatie; gebruik je ticketfox.cloud, neem dan contact op met de support van ticketfox.cloud.

## Zie ook

- [Wegwijs in TicketFox: hoofdmenu, zijbalk en tabbladen](/nl/getting-started/navigating)
- [Functies (modules) aan- of uitzetten](/nl/getting-started/modules)
- [Acceptatieomgeving: testen zonder productie te raken](/nl/administration/acceptance-environment)
