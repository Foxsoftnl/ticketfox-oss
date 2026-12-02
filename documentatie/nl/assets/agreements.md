---
title: "Overeenkomsten bij uitgeleende assets: laten ondertekenen, uitreiken en innemen"
description: "Een overeenkomst laten ondertekenen bij een uitgeleend asset (bijvoorbeeld een leenlaptop), met regels per assetsoort, ondertekenen in de selfserviceportal en uitreiken en innemen op de assetkaart."
source: "overeenkomsten"
---

# Overeenkomsten bij uitgeleende assets: laten ondertekenen, uitreiken en innemen

Leen je een laptop of telefoon uit, dan wil je vaak dat de persoon eerst een overeenkomst ondertekent. TicketFox zet die overeenkomst klaar zodra je het asset aan iemand toewijst. De persoon ondertekent in de selfserviceportal, en op de assetkaart leg je vast wanneer het asset is uitgereikt en weer ingenomen.

## Voordat je begint

- Overeenkomsten horen bij Contractbeheer, dat standaard uit staat. Zet het aan via **Instellingen → Functionele instellingen → Functies (aan/uit)**.
- Voor het werken met overeenkomsten heb je het recht *Overeenkomsten (opstellen, versturen, op papier registreren)* nodig. Voor sjablonen en regels heb je *Instellingen contractbeheer (ook sjablonen en regels voor overeenkomsten)* nodig.

## Instellen

1. Maak een sjabloon via Hoofdmenu → **Modules → Contractbeheer → Overeenkomstsjablonen**. Bij **Soort** kies je *Tekst* (je stelt de tekst in TicketFox op) of *Pdf-bestand* (zie hieronder).
2. Leg vast wanneer een overeenkomst nodig is via **Instellingen → Module-instellingen → Contractbeheer → Overeenkomsten**. Per regel kies je de **Assetsoort**, eventueel een **Organisatie**, de **Overeenkomst bij uitreiken** (*Geen*, *Waarschuwen* of *Verplicht*) en het **Sjabloon**. Een regel voor een organisatie gaat voor de regel voor alle organisaties.
3. Bij **Samenvoegen** stel je in binnen hoeveel minuten assets die op naam van dezelfde persoon komen, in één overeenkomst komen.

Op naam zetten kan altijd. De regel telt pas bij **Uitreiken** op de assetkaart: bij *Waarschuwen* krijg je een melding maar mag je uitreiken, bij *Verplicht* kan uitreiken pas als de overeenkomst is ondertekend.

## Ondertekenen in de selfserviceportal

Zodra er een overeenkomst klaarstaat, krijgt de persoon een mail met een link. In de selfserviceportal staat bovenaan *Er staat een overeenkomst voor je klaar* met **Overeenkomst ondertekenen**. De persoon:

1. leest de tekst,
2. vinkt **Ik heb de overeenkomst gelezen en ga akkoord** aan,
3. typt de eigen naam,
4. tekent eventueel een handtekening met vinger of muis,
5. klikt op **Ondertekenen**.

TicketFox legt datum en tijd, de naam en het account vast en maakt er een pdf van. Die staat bij de overeenkomst en de persoon kan hem in het portaal bekijken onder **Overeenkomsten**.

De mail is een gebeurtenis in Actiebeheer: *Overeenkomst klaar om te ondertekenen*, met de e-mailactie *Overeenkomst ondertekenen → Persoon*. Pas daar de tekst aan of zet de mail uit. Met het veld `[Link_overeenkomst]` komt de link naar de overeenkomst in de mail.

## Op papier ondertekend

1. Open de overeenkomst en upload de scan bij **Pdf en scans**.
2. Klik op **Ondertekend op papier**, vul de naam in van wie ondertekende en klik op **Vastleggen**.

Wil je de mail nog eens sturen, klik dan op **Overeenkomst versturen**.

## Uitreiken en innemen op de assetkaart

In het blok **Toewijzingen** staat bij een persoon of het asset al is uitgereikt en wat de status van de overeenkomst is. Is er nog niet getekend, dan staat er *Overeenkomst nog niet ondertekend*.

- **Uitreiken** – legt vast dat het asset is overhandigd, met datum en wie het deed. Bij *Verplicht* zonder handtekening kan dit nog niet.
- **Innemen** – het asset komt terug: de toewijzing aan de persoon vervalt. Zijn alle assets van een overeenkomst ingenomen, dan wordt de overeenkomst *Beëindigd*. De geschiedenis blijft bewaard.

## Overzicht

Onder **Modules → Contractbeheer → Overeenkomsten** staan alle overeenkomsten, met een filter op status: *Te ondertekenen*, *Ondertekend* en *Beëindigd*. Een overeenkomst die langer dan een week niet is ondertekend, staat in rood. Op de persoonskaart staan de overeenkomsten onder **Koppelingen → Overeenkomsten**. Na ondertekenen ligt de tekst vast; latere wijzigingen in het sjabloon veranderen een ondertekende overeenkomst niet.

## Een eigen pdf als overeenkomst

Heb je de overeenkomst al als document? Zet bij het sjabloon **Soort** op **Pdf-bestand**, sla op en upload de pdf. In de selfserviceportal leest de persoon de pdf in een viewer en ondertekent daaronder. TicketFox bewaart het origineel ongewijzigd bij de overeenkomst, met een ondertekeningsbewijs (pdf) met naam, datum en tijd, de handtekening en een vingerafdruk (SHA-256) van het document. Zo is altijd aan te tonen welk document is ondertekend.

Op het profiel in het portaal ziet iedereen zijn eigen overeenkomsten en de contracten waarbij hij contactpersoon of betrokkene is. Moet er iets ondertekend worden, dan staat bovenin het menu **Ondertekenen**.

## Zie ook

- [Contractbeheer: contracten, herinneringen en verlengen](/nl/contracts/contracts)
- [Assets aanmaken, toewijzen en koppelen](/nl/assets/create-and-link)
- [Actiebeheer: automatisch e-mailen bij meldingen en assets](/nl/automations/how-automations-work)
