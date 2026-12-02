---
title: "Mailimport: afwijkende instellingen per ontvangend adres en extra mappen"
description: "Mail aan een bepaald adres, zoals een alias storingen&#64;, automatisch bij een andere behandelaarsgroep, categorie of map laten uitkomen. Met uitleg over Standaard voor nieuwe meldingen, Afwijkend per adres en extra mappen."
source: "KI 000068"
---

# Mailimport: afwijkende instellingen per ontvangend adres en extra mappen

Veel organisaties hebben meer dan één adres dat in dezelfde mailbox uitkomt, bijvoorbeeld `servicedesk@organisatie.nl`, `storingen@organisatie.nl` en `websitebeheer@organisatie.nl`. Met **Afwijkend per adres** geef je mail aan zo'n adres eigen waarden: een andere lijn, behandelaarsgroep, categorie, soort melding, urgentie of impact, en een eigen map waar de mail na verwerken naartoe gaat. Je hebt dan maar één mailbox nodig.

## Voordat je begint

- Je hebt het recht **Mailimport (mailboxen die meldingen aanmaken)** met schrijfrechten nodig.
- De mailbox is al ingesteld en de verbinding werkt. Zie [Mailimport: van binnenkomende mail automatisch een melding maken](/nl/email/mail-import).
- De aliassen komen uit in deze mailbox. Dat stel je in bij je mailprovider, niet in TicketFox.

## Standaard voor nieuwe meldingen

Rechts op de mailboxkaart staat het blok **Standaard voor nieuwe meldingen**. Deze waarden gelden voor elke nieuwe melding uit de mailbox, tenzij een adresregel iets anders zegt:

- **Lijn** – eerstelijns of tweedelijns melding.
- **Behandelaarsgroep** – verplicht.
- **Categorie** en **Subcategorie**, **Soort melding**, **Soort binnenkomst** (standaard *E-mail*), **Impact** en **Urgentie**.

## Een adresregel toevoegen

1. Open de mailbox via **Modules → Meldingenbeheer → Mailimport (mailboxen)**.
2. Klik in het blok **Afwijkend per adres** op **Adres toevoegen**.
3. Vul het ontvangende adres in, bijvoorbeeld `storingen@organisatie.nl`.
4. Vul alleen de velden in die anders moeten dan de standaard. Een leeg veld (—) neemt de waarde van *Standaard voor nieuwe meldingen* over.
5. Kies eventueel bij **Na verwerken naar map** een eigen map (zie hieronder).
6. Klik op **Opslaan**.

Met **Regel weghalen** (het kruisje rechts naast het adres) haal je een regel weer weg.

## Welke velden kun je per adres instellen?

| Veld | Wat het doet |
| --- | --- |
| Lijn | Eerstelijns of tweedelijns melding. |
| Behandelaarsgroep | De groep die de melding krijgt. |
| Categorie en Subcategorie | De subcategorie kies je uit de subcategorieën van de gekozen categorie. |
| Soort melding | Bijvoorbeeld Storing of Vraag. |
| Urgentie en Impact | Samen bepalen ze via de prioriteitenmatrix de prioriteit en doorlooptijd. |
| Na verwerken naar map | De map waar de mail na verwerken naartoe gaat. Leeg = zoals ingesteld bij de mailbox. |
| Geen limiet | Mail aan dit adres telt niet mee voor *Te veel mail van één afzender* (Spampreventie). Handig voor monitoring: bij een storing komen er veel meldingen tegelijk binnen. |

## Hoe TicketFox een regel kiest

- Het adres moet in **Aan** of **CC** van de mail staan. TicketFox kijkt daarnaast naar de afleveradressen die de mailserver in de kopregels van de mail zet.
- Passen er meer regels, dan telt de **eerste** regel in de lijst.
- Past er geen regel, dan gelden de waarden van *Standaard voor nieuwe meldingen*.
- Past er een regel, dan staat in het logboek *Adresregel …* en in de omschrijving van de originele mail bij de melding *Originele aanvraag per e-mail, binnengekomen op …*.
- De waarden van een adresregel gelden alleen voor **nieuwe** meldingen. Een reactie op een bestaande melding komt altijd bij die melding, ongeacht het adres. De map bij *Na verwerken naar map* geldt wel voor elke mail aan het adres, ook voor reacties.

## Na verwerken naar een eigen map

Per adres kun je de mail na verwerken naar een eigen map laten gaan, bijvoorbeeld `Verwerkt/Storingen`. Zo blijft de mailbox ook voor wie er zelf in kijkt overzichtelijk.

1. Klik bij **Na verwerken naar map** op het mapje *Mappen ophalen uit de mailbox*. TicketFox toont de mappen die in de mailbox staan, ook submappen, bijvoorbeeld `Infra / Monitoring`.
2. Kies een map, of typ een nieuwe naam. Een submap typ je met een schuine streep, bijvoorbeeld `Infra/Monitoring`. Bestaat de map nog niet, dan maakt TicketFox hem aan.

Laat je het veld leeg, dan gebeurt er met de mail wat bij **Na verwerken** van de mailbox staat. Staat de mailbox op *Laten staan, als gelezen markeren* of *Verwijderen*, dan wordt een mail met een eigen map toch naar die map verplaatst.

## Extra mappen ophalen

Standaard haalt TicketFox alleen mail op uit de map bij **Map**, meestal Postvak IN. Sorteren jullie mail met regels in de mailbox al in mappen, dan kun je in het blok **Mappen** extra mappen laten ophalen, elk met een eigen **Lijn**, **Behandelaarsgroep** en **Categorie**.

1. Sla de mailbox eerst op.
2. Klik in het blok **Mappen** op **Mappen ophalen**.
3. Kies bij **Map toevoegen…** de map die TicketFox ook moet ophalen.
4. Stel per map de lijn, behandelaarsgroep en categorie in. Leeg = de standaard van de mailbox.
5. Klik op **Opslaan**.

## Voorbeeld

| Adres | Lijn | Behandelaarsgroep | Na verwerken naar map |
| --- | --- | --- | --- |
| servicedesk@organisatie.nl (standaard) | Eerstelijns | Servicedesk | Verwerkt |
| storingen@organisatie.nl | Tweedelijns | Infrabeheer | Verwerkt/Storingen |
| websitebeheer@organisatie.nl | Tweedelijns | Webteam | Verwerkt/Website |

## Veelvoorkomende problemen

- **Een mail aan de alias krijgt toch de standaardwaarden** – het adres stond niet in Aan, CC of de afleverkopregels, bijvoorbeeld omdat de mail via een doorstuurregel binnenkwam. Kijk in het **Logboek** van de mailbox of er *Adresregel …* bij de mail staat.
- **De mappen konden niet worden opgehaald.** – de verbinding met de mailbox werkt niet. Klik op **Verbinding testen** en los eerst die fout op.
- **Er staat geen knop Mappen ophalen** – de mailbox is nog niet opgeslagen. Sla eerst op.

## Zie ook

- [Mailimport: van binnenkomende mail automatisch een melding maken](/nl/email/mail-import)
- [Spampreventie bij de mailimport](/nl/email/spam-prevention)
- [Categorieën en standaard behandelaarsgroep instellen](/nl/tickets/categories)
- [Prioriteitenmatrix en doorlooptijden (SLA)](/nl/tickets/priority-matrix)
