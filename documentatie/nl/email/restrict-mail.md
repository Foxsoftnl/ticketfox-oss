---
title: "Mail beperken in een test- of acceptatieomgeving"
description: "Met de Restricties bij de e-mailinstellingen voorkom je dat echte klanten of medewerkers mail krijgen vanuit een test- of acceptatieomgeving, en de mailimport in acceptatie staat na verversen uit."
source: "KI 000010"
---

# Mail beperken in een test- of acceptatieomgeving

In een acceptatieomgeving (`naam-acc.ticketfox.cloud`) staan vaak echte personen en mailadressen, omdat het een kopie van productie is. Mail wordt daar standaard gewoon verstuurd. Test je bijvoorbeeld het gereedmelden van een melding, dan krijgt de echte aanmelder een mail. Met de **Restricties** bij de e-mailinstellingen voorkom je dat.

## Voordat je begint

- Je hebt in de acceptatieomgeving het recht **E-mailinstellingen (uitgaande mail, afzender, toegestane domeinen)** (onder *Beheer*) met schrijfrechten nodig.
- Bedenk naar welk adres niet-toegestane mail mag gaan, bijvoorbeeld een gezamenlijke testmailbox. Dan kun je nog steeds zien wat er verstuurd zou worden.

## Stap voor stap

1. Log in op de acceptatieomgeving. Controleer de adresbalk, zodat je niet per ongeluk productie aanpast.
2. Open het hoofdmenu en kies **Instellingen → Functionele instellingen → E-mailinstellingen**. Scrol naar het blok **Restricties**.
3. Kies bij **Mail versturen naar** een van de opties (zie hieronder).
4. Kies je *Alleen de onderstaande domeinen*, vul dan bij **Toegestane domeinen** per regel een domein in, bijvoorbeeld `jullieorganisatie.nl`.
5. Vul eventueel bij **Niet-toegestane mail omleiden naar** een testadres in.
6. Sla op. Test het door vanuit een melding een mail te sturen naar een adres buiten de toegestane domeinen.

## De opties

- **Iedereen** – standaard. Er wordt niets tegengehouden.
- **Alleen de onderstaande domeinen** – alleen mail aan adressen binnen de opgegeven domeinen wordt verstuurd. Het domein moet precies overeenkomen: `jullieorganisatie.nl` geldt niet voor `mail.jullieorganisatie.nl`. Hoofdletters maken niet uit en een `@` voor het domein mag.
- **Niemand (mail wordt niet verstuurd)** – er gaat geen mail naar buiten, tenzij je een omleidadres invult.
- **Niet-toegestane mail omleiden naar** – heeft een mail een ontvanger die niet is toegestaan, dan gaat de hele mail naar dit adres. CC en BCC vervallen dan. Leeg betekent dat niet-toegestane mail niet wordt verstuurd.

## Hoe werkt het precies?

- De controle kijkt naar de ontvangers in het veld *Aan*.
- Zijn alle ontvangers toegestaan, dan gaat de mail gewoon weg.
- Is er een omleidadres, dan gaat een mail met een niet-toegestane ontvanger in zijn geheel naar het omleidadres.
- Is er geen omleidadres, dan worden de niet-toegestane ontvangers uit het veld Aan gehaald. Blijft er niemand over, dan wordt de mail niet verstuurd.
- De restricties gelden voor alle mail uit deze omgeving, ook voor de testmail. Wordt de testmail tegengehouden, dan zie je *Niet verstuurd: de restricties (Mail versturen naar) houden mail aan … tegen.* Wordt hij omgeleid, dan zie je *Testmail omgeleid naar …*.

## Tips

- Vul in acceptatie altijd een omleidadres in. Dan gaat er nooit iets naar echte ontvangers, ook niet via CC, en zie je toch welke mail er verstuurd zou worden.
- Gebruik in de testmailbox de onderwerpregel om te zien voor wie een mail bedoeld was, of open de melding in TicketFox.

## Mailimport in acceptatie

Na elke verversing van de acceptatieomgeving (een nieuwe kopie van productie) zet TicketFox de mailboxen van de mailimport in acceptatie automatisch uit. Anders zouden productie en acceptatie mail uit dezelfde mailbox halen, en zou mail bij acceptatie verdwijnen in plaats van een melding in productie te worden. Wil je de mailimport testen? Koppel dan in acceptatie een aparte testmailbox en zet alleen die op **Actief**.

## Zie ook

- [Acceptatieomgeving: testen zonder productie te raken](/nl/administration/acceptance-environment)
- [Hoe verstuurt TicketFox e-mail?](/nl/email/how-email-works)
- [Mailimport: van binnenkomende mail automatisch een melding maken](/nl/email/mail-import)
