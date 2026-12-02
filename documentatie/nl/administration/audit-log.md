---
title: "Auditlog en geschiedenis: nagaan wie wat wanneer heeft gedaan"
description: "Met de auditlog en het tabblad Geschiedenis zie je wie een kaart of instelling heeft aangemaakt, gewijzigd, gearchiveerd of verwijderd, met per veld de oude en de nieuwe waarde, en wie er heeft ingelogd."
source: "beheer-auditlog-en-geschiedenis"
---

# Auditlog en geschiedenis: nagaan wie wat wanneer heeft gedaan

TicketFox legt automatisch vast wat er in jullie omgeving gebeurt: elke kaart of instelling die wordt aangemaakt, gewijzigd, gearchiveerd, gedearchiveerd of verwijderd, elke koppeling, en elke keer dat iemand inlogt, uitlogt of tevergeefs probeert in te loggen. Bij een wijziging zie je per veld de oude en de nieuwe waarde. Zo kun je altijd nagaan wie wat wanneer heeft gedaan, bijvoorbeeld bij een vraag van een collega, een audit of een beveiligingsincident.

Je bekijkt deze gegevens op twee plekken:

- **Auditlog** (in het hoofdmenu) – alles van iedereen, met zoeken, filters en exporteren. Bedoeld voor beheerders.
- **Tabblad Geschiedenis** op een kaart – alleen wat er met die kaart is gebeurd.

## Voordat je begint

- Voor de auditlog heb je het recht *Auditlog inzien (alle acties van iedereen)* nodig (rechtengroep, onderdeel Beheer, alleen Lezen). Zonder dat recht staat Auditlog niet in het hoofdmenu.
- Het tabblad Geschiedenis op een kaart zie je als je de kaart zelf mag openen.
- Niemand kan regels in de auditlog wijzigen of verwijderen. Oude regels verdwijnen alleen via de bewaartermijn (zie hieronder).

## Waar vind je het

- Hoofdmenu (TicketFox-logo) → **Auditlog**. De auditlog opent in een eigen tabblad, met de nieuwste regels bovenaan.
- Op een kaart: tabblad **Geschiedenis**. Dat staat op onder meer personen, organisaties, vestigingen, locaties, leveranciers, persoonsgroepen, behandelaars, behandelaarsgroepen, rechtengroepen en contracten. Meldingen en assets hebben hun eigen geschiedenis; zie de pagina's over die onderdelen.

## Stap voor stap: iets terugzoeken in de auditlog

1. Open Hoofdmenu → **Auditlog**.
2. Typ in het zoekveld *Zoeken op kaart, naam, waarde of IP-adres* bijvoorbeeld een naam, een meldingnummer of een oude waarde. De lijst past zich aan terwijl je typt.
3. Maak de lijst kleiner met de filters (zie hieronder).
4. Klik op een regel om hem uit te klappen. Je ziet dan per veld **Oud** en **Nieuw**, en daaronder de toelichting, **Via** (waar de actie vandaan kwam) en het IP-adres.
5. Wil je alles van één kaart zien, klik dan in de uitgeklapte regel op **Alles van … tonen**. Je ziet dan de kaart zelf én alles wat eronder hangt, zoals acties en bijlagen. Boven de lijst staat *Alleen: …*; met het kruisje haal je dat filter weer weg.
6. Met **Filters wissen** begin je opnieuw. Met **Vernieuwen** haal je de nieuwste regels op.

Klik op de naam van een behandelaar of persoon, of op een kaart, om die in een nieuw tabblad te openen. Een verwijderde kaart kun je niet meer openen.

## De filters

| Filter | Wat kies je |
| --- | --- |
| Wie | Een behandelaar, of *Systeem (automatisch)*, *Personen (selfserviceportal)* of *Onbekend (mislukte inlogpoging)*. |
| Actie | Bijvoorbeeld Aangemaakt, Gewijzigd, Verwijderd, Gearchiveerd, Gedearchiveerd, Gekoppeld, Ontkoppeld, Ingelogd, Uitgelogd, Inloggen mislukt, Geblokkeerd (te vaak mislukt), Wachtwoord hersteld, Tweestapsverificatie aan of uit, Geëxporteerd of Verstuurd. |
| Soort | Het soort kaart, bijvoorbeeld Melding, Persoon, Behandelaar, Categorie, Opzoeklijstwaarde of Instelling. Alleen soorten die in de auditlog voorkomen, staan in de lijst. |
| Van / Tot en met | Een periode op datum. |

Acties die extra aandacht verdienen (verwijderd, inloggen mislukt, geblokkeerd en tweestapsverificatie uit) staan in het rood.

## Wat zie je per regel

- **Tijdstip** en **Wie** – wanneer en door wie. Automatische acties staan op naam van *Systeem*; acties van aanmelders in de selfserviceportal op naam van de persoon.
- **Actie**, **Soort** en **Kaart** – wat er gebeurde en met welke kaart. Hoort de kaart bij een andere kaart (bijvoorbeeld een actie bij een melding), dan staat die erbij.
- **Wijziging** – een korte samenvatting, bijvoorbeeld *Status: In behandeling → Gereed*. Uitgeklapt zie je alle velden.
- **Via** – *TicketFox* (behandelaarsdeel), *Selfserviceportal*, *Systeem (geplande taak / mailimport)*, *Systeem (wachtrij)* of *Import* (met de naam van het importbestand als toelichting).

Wachtwoorden en andere geheime gegevens worden nooit getoond. Je ziet alleen dat ze *(gewijzigd)* of *(leeg gemaakt)* zijn.

## Exporteren

Klik rechtsboven op **Exporteren**. Je krijgt een CSV-bestand dat je in Excel opent, met dezelfde filters als op het scherm (maximaal 100.000 regels). Elke gewijzigde waarde staat op een eigen regel, met de kolommen Tijdstip, Wie, Actie, Soort, Kaart, Bij, Veld, Oud, Nieuw, Toelichting, Bron en IP-adres. Het exporteren wordt zelf ook in de auditlog vastgelegd.

## Het tabblad Geschiedenis op een kaart

Op het tabblad **Geschiedenis** staan de regels uit de auditlog over die kaart en wat eronder hangt, nieuwste eerst, met de kolommen **Datum**, **Door**, **Actie** en **Wat**. Klik op een regel voor de oude en nieuwe waarde per veld. Je ziet de laatste 300 regels; zoek oudere regels op in de auditlog.

## Hoe lang blijft het bewaard

- Standaard worden regels die ouder zijn dan **24 maanden** elke nacht verwijderd. Je past dat aan bij Hoofdmenu → **Instellingen** → **Functionele instellingen → Verantwoord datagebruik**, veld *Regels uit de auditlog verwijderen na (maanden)*. 0 betekent nooit verwijderen.
- Wordt een gearchiveerde persoon geanonimiseerd, dan verdwijnen ook in de auditlog de naam en de gewijzigde waarden van die persoon. De regels zelf blijven staan.

## Veelvoorkomende problemen

- **Auditlog staat niet in het hoofdmenu** – je hebt het recht *Auditlog inzien* niet. Vraag een beheerder het toe te voegen aan je rechtengroep.
- **Een oude wijziging is niet meer te vinden** – de regel is ouder dan de bewaartermijn en is opgeschoond.
- **Bij Wie staat een e-mailadres of inlognaam in plaats van een naam** – dat is een mislukte inlogpoging of een tijdelijke blokkade. Je vindt deze regels met het filter Wie op *Onbekend (mislukte inlogpoging)* of Actie *Inloggen mislukt*.

## Zie ook

- [AVG: anonimiseren en bewaartermijnen instellen](/nl/administration/gdpr)
- [Rechtengroepen: bepalen wie wat mag](/nl/people/permission-groups)
- [Account geblokkeerd of wachtwoord vergeten](/nl/security/account-locked)
