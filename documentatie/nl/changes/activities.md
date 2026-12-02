---
title: "Wijzigingsactiviteiten en autorisaties"
description: "Werk binnen een wijziging verdelen met activiteiten, akkoord vragen met autorisatieactiviteiten, activiteiten afronden of overslaan en ze koppelen aan objecten en andere kaarten."
source: "wijzigingen-activiteiten"
---

# Wijzigingsactiviteiten en autorisaties

Een wijziging bestaat vaak uit meerdere taken voor verschillende mensen: een server klaarzetten, gebruikers informeren, testen. Die taken zijn **activiteiten**. Moet iemand vooraf toestemming geven, dan gebruik je een **autorisatieactiviteit**. Elke activiteit hoort bij een fase van de wijziging en kan pas worden afgerond als die fase loopt.

## Voordat je begint

- Je hebt onder **Wijzigingsbeheer** het recht **Wijzigingsactiviteiten**: *Aanmaken* om activiteiten toe te voegen, *Schrijven* om ze bij te werken en *Verwijderen* om ze te verwijderen.
- De wijziging is opgeslagen.

## Een activiteit aanmaken

1. Open de wijziging en kies **Aanmaken → Activiteit**, of klik op het tabblad **Activiteiten** op **Nieuwe activiteit**.
2. Vul de **Korte omschrijving** in (verplicht) en beschrijf rechts wat er moet gebeuren.
3. Kies bij **Gepland voor fase** in welke fase de activiteit valt. Je ziet alleen de fasen die deze wijziging doorloopt. Bij een eenvoudige wijziging vallen gewone activiteiten in *In uitvoering*.
4. Moet de activiteit wachten op een andere, kies die bij **Na activiteit**.
5. Vul **Geplande startdatum** en **Geplande einddatum** in, of vink **Z.s.m.** aan.
6. Kies onder *Afhandeling* de **Behandelaarsgroep** en eventueel de **Behandelaar**.
7. Klik op **Opslaan**. De behandelaar, of anders de groep, krijgt een notificatie.

Op het tabblad **Overzicht activiteiten** van een activiteit zie je alle activiteiten van dezelfde wijziging. Met **Meer → Wijziging openen** ga je terug naar de wijziging.

## Een autorisatieactiviteit: akkoord vragen

1. Kies op de wijziging **Aanmaken → Autorisatieactiviteit** of **Nieuwe autorisatieactiviteit**. Loopt de aanvraagfase nog, dan wordt de autorisatie standaard in die fase gepland, zodat het akkoord er is vóór de uitvoering.
2. Kies bij **Akkoord nodig van**:
    - **Eén persoon** – een behandelaar, of een persoon die via de selfserviceportal beslist (*Persoon (SSP)*).
    - **Meerdere personen** – klik op **Kiezen…** en voeg behandelaars, de behandelaars van een behandelaarsgroep of personen toe. Kies daarna **Iedereen moet akkoord geven** of **Eén akkoord is genoeg**.
3. Klik op **Opslaan**.

Zodra de fase van de activiteit begint, vraagt TicketFox het akkoord: een behandelaar krijgt een notificatie *Je akkoord is nodig*, een persoon krijgt een akkoordverzoek in de selfserviceportal. Bij de goedkeurders staat hoeveel akkoorden er al binnen zijn, met per persoon het besluit en de toelichting.

## Als goedkeurder beslissen

1. Open de activiteit vanuit de notificatie.
2. Vul onder **Jouw besluit** eventueel een toelichting in. Bij afwijzen is die verplicht.
3. Klik op **Akkoord** of **Afgewezen**.

Wijst één goedkeurder af, dan is de autorisatie afgewezen. Anders is hij akkoord als iedereen akkoord heeft gegeven, of bij *Eén akkoord is genoeg* na het eerste akkoord. Openstaande verzoeken in het portaal vervallen dan. De behandelaar en de coördinator van de wijziging krijgen een notificatie.

Zijn er geen goedkeurders gekozen, dan leg je het besluit zelf vast op de activiteit: klik bij **Besluit** op **Akkoord** of **Afgewezen** en sla op. Een toelichting die je in het actieveld zet, komt bij het besluit.

## Een activiteit afronden of overslaan

- Vink **Gestart** aan als je begint en **Afgerond** als je klaar bent, en sla op. Kies je een **Status** die *Betekent afgerond*, dan wordt de activiteit ook afgerond.
- Is een activiteit niet meer nodig, vink dan **Overgeslagen** aan en vul de **Reden voor overslaan** in.
- Staat tijdregistratie aan, vul dan de **Bestede tijd** in (uren:minuten).

Afronden, overslaan en beslissen kan pas als de fase van de activiteit loopt. Is de activiteit klaar, dan krijgen de behandelaar en de coördinator van de wijziging een notificatie. Standaard kun je een fase pas goedkeuren als al haar activiteiten klaar zijn.

## Het tabblad Activiteiten en de Planner

- Op de wijziging staan op het tabblad **Activiteiten** alle activiteiten met nummer, behandelaar, status en geplande einddatum. Bij een uitgebreide wijziging zijn ze gegroepeerd per fase, met *← huidige fase* bij de lopende fase. Een autorisatie toont *Wacht op akkoord*, *Akkoord* of *Niet akkoord*.
- Op het tabblad **Planner** (alleen uitgebreide wijzigingen) sleep je een balk om de activiteit te verplaatsen, of sleep je de rechterrand om de duur te veranderen. De wijziging komt in de tijdlijn van de activiteit en van de wijziging.

## Objecten en andere kaarten koppelen

- In het blok **Objecten** op de activiteit koppel je met **Object koppelen** de assets waar de activiteit over gaat. Zie [Objecten koppelen aan problemen, wijzigingsactiviteiten en kennisitems](/nl/assets/link-to-problems-changes-knowledge).
- Op het tabblad **Koppelingen** van de activiteit koppel je met de **Koppelmagiër** meldingen, problemen, wijzigingen, kennisitems en personen. Afspraken zie je hier ook; die koppel je op de afspraak zelf.

## Activiteiten terugvinden

- Hoofdmenu → **Overzicht ▸ Wijzigingen ▸ Wijzigingsactiviteiten**. Filter op **Behandelaar** (*Aan mij toegewezen*, *Mij en mijn groepen*, *Alle activiteiten*) en **Status** (*Te doen (fase gestart)*, *Niet afgerond*, *Afgerond*, *Alle*).
- De widget **Mijn taken** op de startpagina telt per behandelaarsgroep met de groepstaak Wijzigingsbehandelaar de activiteiten die aan jou zijn toegewezen en die nog aan niemand zijn toegewezen.

## Verwijderen

Met **Meer → Verwijderen** verwijder je een activiteit. Een afgeronde activiteit kun je niet verwijderen. In de tijdlijn van de wijziging blijft staan dat de activiteit is verwijderd.

## Veelvoorkomende problemen

- **"Deze activiteit is gepland voor de fase "…"; die is nog niet gestart."** – keur eerst de huidige fase van de wijziging goed, of plan de activiteit in de huidige fase.
- **"Wacht op …"** – de activiteit bij *Na activiteit* is nog niet klaar.
- **"De einddatum ligt vóór de startdatum."** – pas de geplande data aan.
- **"Geef aan waarom je afwijst."** – een toelichting is verplicht bij afwijzen.
- **"Een afgeronde activiteit kan niet worden verwijderd."** – zet de activiteit eventueel op Overgeslagen in plaats van haar te verwijderen.
- **De knoppen Akkoord en Afgewezen ontbreken** – je bent geen openstaande goedkeurder van deze activiteit, of de fase is nog niet begonnen (*wordt gevraagd zodra de fase begint*).

## Zie ook

- [Fasen van een wijziging goedkeuren, afwijzen of heropenen](/nl/changes/phases-and-approval)
- [Wijzigingssjablonen maken](/nl/changes/templates)
- [Objecten koppelen aan problemen, wijzigingsactiviteiten en kennisitems](/nl/assets/link-to-problems-changes-knowledge)
- [Notificaties: het belletje en browsermeldingen](/nl/tickets/notifications)
