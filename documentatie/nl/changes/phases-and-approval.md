---
title: "Fasen van een wijziging goedkeuren, afwijzen of heropenen"
description: "Hoe een wijziging door de fasen gaat, wie een fase mag goedkeuren of afwijzen (de wijzigingscoördinator), hoe je een wijziging zonder implementatie afsluit of heropent, en hoe je een toelichting achteraf aanpast."
source: "wijzigingen-fasen-goedkeuren"
---

# Fasen van een wijziging goedkeuren, afwijzen of heropenen

Een wijziging gaat stap voor stap door een aantal fasen. Pas als een fase is goedgekeurd, begint de volgende. Zo weet je zeker dat niets wordt uitgevoerd zonder akkoord en zie je achteraf precies wie wat heeft besloten.

## Voordat je begint

- Je hebt minstens het recht *Lezen* op **Wijzigingen (behandelaar wijzigingen)**.
- Om fasen goed te keuren of af te wijzen moet je zijn aangewezen (zie *Wie mag goedkeuren*) of het recht **Wijzigingscoördinator (fasen goedkeuren/afwijzen, ook zonder aangewezen te zijn)** hebben.

## De fasen

| Fase | Wat er gebeurt |
| --- | --- |
| Aanvraag (Wijzigingsaanvraag) | De wijziging wordt beoordeeld. Goedkeuren van deze fase is de autorisatie: de **Autorisatiedatum** wordt gezet. |
| Acceptatie | Alleen bij een uitgebreide wijziging met **Met acceptatiefase**: de wijziging wordt eerst geïnstalleerd en getest op acceptatie. |
| Evaluatie acceptatie | De uitkomst van de acceptatietest wordt beoordeeld. |
| In uitvoering | De wijziging wordt geïmplementeerd. |
| Evaluatie | Alleen bij een uitgebreide wijziging met **Met evaluatiefase**: terugkijken na de implementatie. Bij het ingaan van deze fase wordt de **Implementatiedatum** gezet. |
| Gesloten | De wijziging is klaar. |
| Afgewezen | De wijziging gaat niet door. |

Een eenvoudige wijziging kent alleen Aanvraag, In uitvoering en Gesloten. De acceptatie- en evaluatiefase zet je aan of uit op het tabblad **Algemeen** onder *Details*. Zit de wijziging al in die fase of is hij er voorbij, dan kun je het vinkje niet meer uitzetten.

De balk bovenaan de kaart toont de fasen: groen is afgerond, de huidige fase is gemarkeerd.

## Wie mag goedkeuren

- Behandelaars met het recht **Wijzigingscoördinator** mogen altijd goedkeuren en afwijzen.
- Daarnaast, als dat aan staat in de instellingen: de **Coördinator** van de wijziging, de behandelaar bij **Autorisatie door** en de leden van de behandelaarsgroep bij **Autorisatie door**. *Autorisatie door* vul je in op het tabblad **Beheer**.

Wie dat precies mag, stel je in bij Instellingen → Module-instellingen → Wijzigingsbeheer → Algemeen, blok **Fasen goedkeuren**.

## Een fase goedkeuren

1. Sla eerst eventuele wijzigingen op de kaart op.
2. Klik op **Fase goedkeuren** (of **Meer → Fase goedkeuren / afwijzen…**).
3. Het venster toont naar welke fase de wijziging gaat. Staan er in de huidige fase nog activiteiten open, dan zie je die onder *Nog open in deze fase*; klik erop om de activiteit te openen.
4. Vul eventueel een toelichting in en klik op **Goedkeuren**.

De wijziging gaat naar de volgende fase en krijgt de status die bij die fase hoort. Autorisatieactiviteiten van de nieuwe fase vragen nu hun goedkeurders om akkoord. In de tijdlijn komt een regel als *Uitgebreide wijziging: Wijzigingsaanvraag goedgekeurd → In uitvoering*, met je toelichting als actie eronder.

Keur je de laatste fase goed, dan wordt de wijziging gesloten. Velden die *Verplicht bij sluiten* zijn, moeten dan ingevuld zijn.

## Een eenvoudige wijziging afronden

Bij een eenvoudige wijziging vink je op het tabblad **Algemeen** onder *Afhandeling* **Gestart** en **Geïmplementeerd** aan. Daarna kun je **Gesloten** aanvinken en opslaan; de wijziging gaat dan door de resterende fasen naar Gesloten. Vink je Gesloten weer uit, dan wordt de wijziging heropend.

## Een fase afwijzen

1. Klik op **Fase goedkeuren**.
2. Vul bij **Toelichting** de reden in. Standaard is die verplicht bij afwijzen.
3. Klik op **Afwijzen**.

De wijziging krijgt de fase *Afgewezen* en de status die *Betekent gesloten*. De reden staat als actie in de tijdlijn en op het tabblad **Traject**.

## Afsluiten zonder implementatie

Gaat een wijziging niet door, bijvoorbeeld omdat hij overbodig is of dubbel is aangevraagd, kies dan **Meer → Afsluiten zonder implementatie…**. Bij een eenvoudige wijziging die nog niet geïmplementeerd is, staat naast **Gesloten** ook de link **Niet uitvoeren…**.

1. Kies een reden: *Overbodig*, *Geen akkoord*, *Dubbel aangevraagd*, *Ingetrokken door de aanvrager* of *Andere reden*.
2. Vul eventueel een toelichting in. Bij *Andere reden* is de toelichting de reden.
3. Klik op **Afsluiten**. De wijziging wordt afgewezen met de tekst *Afgesloten zonder implementatie: …*.

Hiervoor heb je *Schrijven* op Wijzigingen nodig.

## Heropenen

Een gesloten of afgewezen wijziging kun je heropenen, bijvoorbeeld als de implementatie storingen geeft. Je moet dan mogen goedkeuren.

1. Klik op **Heropenen**.
2. Kies naar welke fase de wijziging teruggaat, zoals *In uitvoering · Terugdraaien en opnieuw implementeren* of bij een uitgebreide wijziging *Wijzigingsaanvraag · Opnieuw beoordelen en goedkeuren*. Is er een terugvalscenario ingevuld, dan zie je dat in het venster.
3. Vul de reden in (verplicht) en klik op **Heropenen**.

## Het traject en de status per fase

Op het tabblad **Traject** staat elke faseovergang: van welke fase, *Goedgekeurd door*, *Afgewezen door* of *Heropend door*, de rol waarin (bijvoorbeeld *Coördinator*, *Behandelaarsgroep* of *Wijzigingscoördinator*) en wanneer.

Bij het ingaan van een fase krijgt de wijziging automatisch een status, ook bij heropenen. Welke status bij welke fase hoort, stel je in bij Instellingen → Module-instellingen → Wijzigingsbeheer → Algemeen, blok **Status per fase**. Tussendoor kun je de status zelf aanpassen.

## Een toelichting achteraf aanpassen

- Een besluit **Akkoord** of **Afgewezen** op een autorisatieactiviteit staat met een groen of rood icoon in de tijdlijn van de activiteit en van de wijziging. Ga met de muis over de toelichting en klik op het potloodje (*Toelichting aanpassen* of *Toelichting toevoegen*). Pas de tekst aan en klik op **Opslaan**.
- Het besluit zelf blijft altijd staan; alleen de tekst verandert. Achter de toelichting komt *(bewerkt)*.
- Je kunt alleen je eigen toelichting aanpassen. Een SaaS Admin kan elke toelichting van een behandelaar aanpassen. Een besluit dat via de selfserviceportal is genomen, kan niemand aanpassen.
- De toelichting bij het goedkeuren of afwijzen van een fase staat als gewone actie in de tijdlijn. Die pas je aan of verwijder je zoals je andere eigen acties.

## Veelvoorkomende problemen

- **De knop Fase goedkeuren ontbreekt** – je bent geen coördinator, niet aangewezen bij *Autorisatie door* en hebt het recht Wijzigingscoördinator niet. Of de wijziging is gesloten.
- **"Nog niet alle activiteiten van deze fase zijn klaar: …"** – rond de genoemde activiteiten af, sla ze over of laat de autorisatie akkoord geven. Een beheerder kan deze controle uitzetten met *Fase pas goedkeuren als alle activiteiten van die fase klaar zijn*.
- **"Vul eerst de verplichte velden in: …"** – bij het sluiten moeten velden die *Verplicht bij sluiten* zijn ingevuld zijn.
- **"Geef een reden voor het afwijzen."** – vul de toelichting in voordat je op Afwijzen klikt.
- **"Je mag deze fase niet goedkeuren."** – je hebt (niet meer) de rol om goed te keuren.

## Zie ook

- [Wijzigingsactiviteiten en autorisaties](/nl/changes/activities)
- [Wijzigingsbeheer instellen: algemeen, velden en opzoeklijsten](/nl/changes/settings)
- [Een wijziging aanmaken: eenvoudig of uitgebreid](/nl/changes/create)
- [Rechtengroepen: bepalen wie wat mag](/nl/people/permission-groups)
