---
title: "Spampreventie bij de mailimport"
description: "Ongewenste mail tegenhouden voordat er een melding van wordt: op afzender, domein, landcode, woorden in onderwerp of tekst, bijlagen of het spamkenmerk van de mailserver. Met uitleg over het inlichten van de afzender en de beveiliging tegen mail-lussen."
source: "KI 000069"
---

# Spampreventie bij de mailimport

Komt er spam of phishing binnen op het servicedeskadres, dan wordt daar zonder spampreventie een melding van gemaakt. Met het tabblad **Spampreventie** op de mailbox houd je die mail tegen. Tegengehouden mail wordt nooit een melding, wordt altijd als gelezen gemarkeerd en komt met de reden in het logboek van de mailbox.

## Voordat je begint

- Je hebt het recht **Mailimport: spampreventie** nodig (onder *Beheer*). Met leesrecht zie je de instellingen, met schrijfrecht pas je ze aan.
- Wil je de afzender een bericht sturen, dan heb je ook schrijfrecht op **Actiebeheer (e-mailacties en gebeurtenissen)** nodig.

## Spampreventie aanzetten

1. Open het hoofdmenu en kies **Modules → Meldingenbeheer → Mailimport (mailboxen)**. Open de mailbox.
2. Ga naar het tabblad **Spampreventie**.
3. Vink **Aan** aan.
4. Vul de regels in (zie hieronder) en kies bij **Wat ermee doen** waar de mail naartoe gaat.
5. Klik op **Opslaan**. De regels gelden vanaf de volgende keer ophalen.

## De regels

| Instelling | Wat het doet |
| --- | --- |
| Mailserver volgen | Mail die de mailserver (bijvoorbeeld Microsoft 365) al als spam heeft gemarkeerd, wordt ook overgeslagen. |
| Afzenders – Tegenhouden | Mail van deze afzenders wordt tegengehouden. Zie de schrijfwijze hieronder. |
| Afzenders – Altijd toestaan | Mail van deze afzenders wordt nooit als spam gezien. Dit gaat voor alle andere regels. |
| Woorden in het onderwerp | Mail met een van deze woorden of zinsdelen in het onderwerp wordt tegengehouden. |
| Woorden in de tekst | Mail met een van deze woorden of zinsdelen in de tekst wordt tegengehouden. |
| Bijlagen tegenhouden | Mail met een bijlage met een van deze extensies wordt tegengehouden, bijvoorbeeld `exe, js, scr, bat, vbs, iso`. |

## Afzenders: zo schrijf je een regel

Zet bij **Tegenhouden** en **Altijd toestaan** één regel per regel. Hoofd- en kleine letters maken niet uit.

| Regel | Houdt tegen |
| --- | --- |
| `spam@voorbeeld.nl` | Precies dit adres. |
| `@nieuwsbrief.example` | Alle adressen van dit domein. |
| `.cn` | Alle adressen waarvan het domein op `.cn` eindigt, dus alle Chinese domeinen. |
| `*@*.ru` | Een patroon: `*` staat voor willekeurige tekst. Dit voorbeeld houdt alle adressen met een domein op `.ru` tegen, ook subdomeinen. |
| `nieuwsbrief*@*` | Alle adressen die met *nieuwsbrief* beginnen, bij elk domein. |

Bij **Altijd toestaan** werkt dezelfde schrijfwijze. Zet hier bijvoorbeeld het domein van jullie eigen organisatie of van een vaste leverancier, zodat hun mail nooit per ongeluk wordt tegengehouden.

## Woorden en zinsdelen

- Zet één woord of zinsdeel per regel. Alleen een nieuwe regel (Enter) scheidt ze. Spaties en komma's horen bij het zinsdeel: *win een iPhone* houdt alleen mail tegen waarin die drie woorden achter elkaar staan.
- Hoofd- en kleine letters maken niet uit. Meerdere spaties of een regelovergang in de mail tellen als één spatie.
- Een woord wordt ook gevonden als deel van een langer woord. *coin* vindt dus ook *bitcoin*. Kies daarom woorden die in gewone meldingen niet voorkomen.

## Wat er met tegengehouden mail gebeurt

Bij **Wat ermee doen** kies je:

- **Naar een aparte map verplaatsen, als gelezen markeren** – de mail gaat naar de map bij **Aparte map**, bijvoorbeeld `Ongewenste e-mail` of `Verwijderde items`. Bestaat de map niet, dan maakt TicketFox hem aan.
- **Gewoon verplaatsen zoals de adresregel of de mailbox, als gelezen markeren** – de mail gaat naar dezelfde map als een gewone verwerkte mail.

In beide gevallen wordt de mail nooit verwijderd en nooit een melding. In het **Logboek** van de mailbox staat de mail met het resultaat *Genegeerd* en een toelichting, bijvoorbeeld *Spamfilter: afzender .cn* of *Spamfilter: "bitcoin" in de tekst*. Zo zie je altijd waarom een mail is tegengehouden.

## Te veel mail van één afzender

Dit blok beveiligt tegen mail-lussen, bijvoorbeeld twee systemen die elkaar automatisch blijven antwoorden. Het werkt ook als de spampreventie uit staat.

- **Meer dan (mails)** – stuurt één adres meer mails dan dit aantal binnen de tijd hieronder, dan wordt mail van dat adres een tijd niet verwerkt. `0` = uit.
- **Binnen (minuten)** – de periode waarin wordt geteld.
- **Dan blokkeren (minuten)** – hoe lang mail van dat adres daarna wordt overgeslagen. Elke overgeslagen mail komt met de reden in het logboek.

Adressen met **Geen limiet** bij *Afwijkend per adres* tellen niet mee, bijvoorbeeld een adres waarop monitoring storingen meldt.

## De afzender inlichten

Je kunt de afzender laten weten dat de mail niet in behandeling is genomen. Dat is handig als een echte klant per ongeluk tegen een regel aanloopt, bijvoorbeeld met een bijlage die je tegenhoudt.

1. Klik op de mailboxkaart op **Meer → Spam-mailactie aanmaken**. TicketFox maakt in Actiebeheer de mailactie *Spampreventie → Afzender*, koppelt die aan de mailbox en opent hem in een tabblad. Bestaat de gekoppelde mailactie al, dan wordt die geopend.
2. Pas de tekst van de mailactie aan als je wilt. Je kunt deze velden gebruiken:

    | Veld | Wordt |
    | --- | --- |
    | `[Reden]` | De regel waarop de mail is tegengehouden, bijvoorbeeld *bijlage .exe*. |
    | `[Afzender]` | Het mailadres van de afzender. Dit staat standaard bij *Aan*. |
    | `[Onderwerp_mail]` | Het onderwerp van de tegengehouden mail. |

3. Vink op het tabblad Spampreventie in het blok **Afzender inlichten** de optie **Bericht sturen** aan en controleer bij **Mailactie** dat de juiste mailactie is gekozen.
4. Klik op **Opslaan**.

Spam komt vaak van vervalste afzenders. Om te voorkomen dat jullie mailserver dan zelf ongewenste mail naar onschuldige adressen stuurt (*backscatter*), stuurt TicketFox in deze gevallen geen bericht:

- bij mail die de mailserver als spam heeft gemarkeerd;
- naar noreply- en andere systeemadressen;
- naar adressen van jullie eigen domein;
- als dezelfde afzender in de afgelopen 24 uur al een bericht kreeg.

Is de afzender ingelicht, dan staat in het logboek achter de reden *· afzender ingelicht*.

## Veelvoorkomende problemen

- **Een echte melding is tegengehouden** – kijk in het logboek welke regel de mail tegenhield. Pas die regel aan, of zet de afzender bij **Altijd toestaan**. De mail staat in de aparte map of de gewone map; stuur hem opnieuw naar de mailbox om er alsnog een melding van te maken.
- **Spam komt nog steeds binnen** – controleer of **Aan** is aangevinkt en of de mailbox na het aanpassen is opgeslagen. Kijk in het logboek wat de afzender en het onderwerp precies waren en maak daar een regel voor.
- **De afzender krijgt geen bericht** – de mail viel onder een van de uitzonderingen hierboven, of de mailactie staat niet op actief.
- **Je ziet geen tabblad Spampreventie** – je mist het recht *Mailimport: spampreventie*.

## Zie ook

- [Mailimport: van binnenkomende mail automatisch een melding maken](/nl/email/mail-import)
- [Mailimport: afwijkende instellingen per ontvangend adres en extra mappen](/nl/email/mail-import-per-address)
- [Rechtengroepen: bepalen wie wat mag](/nl/people/permission-groups)
