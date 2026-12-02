---
title: "Een probleem aanmaken en meldingen koppelen"
description: "Een probleem registreren (ook vanuit een melding), meldingen, kennisitems en objecten koppelen, meldingen aanmaken vanuit een probleem en de widget Huidige problemen."
source: "problemen-aanmaken-en-koppelen"
---

# Een probleem aanmaken en meldingen koppelen

Krijg je meerdere meldingen met dezelfde oorzaak, of wil je de oorzaak van een storing structureel oplossen, registreer dan een **probleem**. Aan het probleem koppel je alle meldingen die erdoor komen. Zo hoef je de oorzaak maar één keer uit te zoeken en kun je straks alle meldingen in één keer afmelden.

## Voordat je begint

- De functie *Probleembeheer* staat aan. Zie [Functies (modules) aan- of uitzetten](/nl/getting-started/modules).
- Je hebt in je rechtengroep onder **Probleembeheer** het recht **Problemen (probleembehandelaar)**: *Aanmaken* om een probleem te maken en *Schrijven* om het bij te werken en te koppelen.

## Een probleem aanmaken

1. Kies Hoofdmenu (TicketFox-logo) → **Nieuw ▸ Probleem**.
2. Vul de **Korte omschrijving** in (verplicht) en beschrijf het probleem rechts in de **Probleemomschrijving**.
3. Vul onder *Details* de **Soort**, **Categorie** en **Subcategorie** in, en onder *Object/locatie* het **Object** of de **Vestiging**.
4. Vul onder *Planning* **Impact** en **Urgentie** in. De **Prioriteit** volgt uit de prioriteitenmatrix. Kies de **Probleembeheerder**, een **Doorlooptijd** en eventueel een **Streefdatum**.
5. Kies onder *Afhandeling* de **Behandelaarsgroep**, de **Behandelaar** en de **Status**.
6. Klik op **Opslaan**.

## Een probleem vanuit een melding

1. Open de melding en kies **Aanmaken → Probleem**. Dit kan ook op het tabblad **Koppelingen → Problemen** van de melding met **Nieuw probleem**.
2. Het probleem neemt de korte omschrijving, categorie, subcategorie, impact, urgentie, prioriteit, behandelaarsgroep, het object, de vestiging en het verzoek van de melding over.
3. Sla het probleem op. De melding is dan gekoppeld.

## Meldingen koppelen

Een melding kan aan één probleem gekoppeld zijn. Er zijn twee manieren:

- **Vanaf het probleem**: ga naar **Koppelingen → Meldingen**, klik op **Koppelmagiër**, zoek de meldingen en klik op **Koppelen**.
- **Vanaf de melding**: kies **Meer → Koppelen aan probleem…**, of op het tabblad **Koppelingen → Problemen** de knop **Koppelen aan probleem**. Is de melding al aan een ander probleem gekoppeld, dan heet de knop **Ander probleem koppelen**.

Op het probleem staat in de tijdlijn *Melding … gekoppeld*, op de melding *Gekoppeld aan probleem …*. Bovenaan de melding staat dan een blok *Probleem:* met het nummer en de korte omschrijving. Is het probleem een bekende fout, dan staat daar ook de workaround. Ontkoppelen doe je op het probleem met *Ontkoppelen* achter de melding, of op de melding met **Ontkoppelen** op het tabblad Koppelingen → Problemen.

## Een melding aanmaken vanuit een probleem

Meldt iemand zich met hetzelfde probleem, kies dan op het probleem **Aanmaken → Eerstelijns melding** of **Tweedelijns melding**. De melding neemt de korte omschrijving, categorie, subcategorie, het object, de vestiging en de impact van het probleem over. Bestaat er een meldingsoort *Storing*, dan krijgt de melding die soort. Bij opslaan wordt de melding direct aan het probleem gekoppeld.

## Kennisitems, objecten en wijzigingen

- **Koppelingen → Kennisitems**: klik op **Koppelmagiër** en koppel kennisitems, bijvoorbeeld de uitleg van de workaround.
- **Koppelingen → Objecten**: koppel alle assets die door het probleem worden geraakt. Zie [Objecten koppelen aan problemen, wijzigingsactiviteiten en kennisitems](/nl/assets/link-to-problems-changes-knowledge).
- **Koppelingen → Wijzigingen**: toont de wijzigingen die dit probleem oplossen of veroorzaakten. Maak een wijziging met **Aanmaken → Eenvoudige wijziging** of **Uitgebreide wijziging**; die wordt automatisch gekoppeld.
- **Koppelingen → Activiteiten** en **Afspraken**: wijzigingsactiviteiten en afspraken die aan dit probleem zijn gekoppeld.

## Overige tabbladen

- **Bekende fout** – zie [Workaround en bekende fout registreren](/nl/problems/known-errors).
- **Beheer** – begrote en gerealiseerde tijd en kosten.
- **Aantekeningen** – interne aantekeningen bij het probleem.
- **Extra informatie** – **Afsluitcode**, **Extern nummer**, de **Workaround** en de **Oorzaak**.

## Problemen terugvinden

- Hoofdmenu → **Overzicht ▸ Problemen ▸ Problemen**. Filter op **Behandelaar** (*Aan mij toegewezen*, *Mij en mijn groepen*, *Alle problemen*) en **Status** (*Niet gereed*, *Bekende fouten*, *Gereed*, *Alle*).
- Hoofdmenu → **Overzicht ▸ Problemen ▸ Bekende fouten** toont de bekende fouten die nog niet zijn afgemeld.

## De widget Huidige problemen

Op de startpagina zet je met **Widget toevoegen** de widget **Huidige problemen** neer. Je ziet de problemen die nog niet gereed zijn, met de meeste gekoppelde meldingen bovenaan (maximaal 15). Per probleem staan het nummer, de korte omschrijving, de status en het aantal gekoppelde meldingen; een bekende fout is gemarkeerd. Met de meldingiconen achter een probleem maak je direct een eerstelijns of tweedelijns melding die aan dat probleem is gekoppeld. Die iconen zie je alleen als je meldingen van die lijn mag aanmaken.

## Instellingen probleembeheer

Bij Instellingen → Module-instellingen → **Probleembeheer** staan de **Nummering** en de **Opzoeklijsten**: *Soort probleem*, *Probleemstatus* (met *Betekent gereed (opgelost)* en *Betekent afgemeld*), *Afsluitcode probleem*, *Oorzaak bekende fout* en *Status bekende fout*. Daarvoor heb je het recht **Instellingen probleembeheer** nodig.

## Archiveren

Met **Meer → Archiveren** haal je een probleem uit de overzichten; daarvoor heb je het recht *Archiveren* nodig. Een gearchiveerd probleem is alleen te lezen. Met **Meer → De-archiveren** zet je het terug.

## Veelvoorkomende problemen

- **"Vul een korte omschrijving in."** – de korte omschrijving is verplicht.
- **Aanmaken → Probleem ontbreekt op de melding** – je hebt het recht *Aanmaken* op Problemen niet, of de functie Probleembeheer staat uit.
- **De widget Huidige problemen is leeg** – er zijn geen problemen die nog niet gereed zijn, of je hebt geen leesrecht op problemen.

## Zie ook

- [Workaround en bekende fout registreren](/nl/problems/known-errors)
- [Een probleem gereed- en afmelden met de Afmeldmagiër](/nl/problems/resolve-and-close)
- [Objecten koppelen aan problemen, wijzigingsactiviteiten en kennisitems](/nl/assets/link-to-problems-changes-knowledge)
- [Een wijziging aanmaken: eenvoudig of uitgebreid](/nl/changes/create)
- [Prioriteitenmatrix en doorlooptijden (SLA)](/nl/tickets/priority-matrix)
