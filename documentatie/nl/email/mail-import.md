---
title: "Mailimport: van binnenkomende mail automatisch een melding maken"
description: "Hoe de mailimport werkt: welke mail een nieuwe melding wordt, wanneer een mail als reactie bij een bestaande melding komt, welke mail wordt overgeslagen en waar je het resultaat terugziet."
source: "KI 000005, aanvulling-ki-000005-mailimport"
---

# Mailimport: van binnenkomende mail automatisch een melding maken

Met de mailimport haalt TicketFox elke minuut nieuwe mail op uit een of meer mailboxen, bijvoorbeeld `servicedesk@organisatie.nl`. Van een nieuwe mail wordt een melding gemaakt. Een reactie op een bestaande melding komt als actie bij die melding. Zo hoeft niemand mail over te typen en raakt er geen mail kwijt.

## Voordat je begint

- Je hebt het recht **Mailimport (mailboxen die meldingen aanmaken)** nodig (onder *Beheer*). Met leesrecht kun je de verbinding testen, met schrijfrecht kun je instellingen wijzigen en direct ophalen.
- Je hebt de gegevens van de mailbox nodig. Welke dat zijn, hangt af van de provider (zie onderaan).

## Waar stel je het in?

Open het hoofdmenu en kies **Modules → Meldingenbeheer → Mailimport (mailboxen)**. Je ziet een overzicht met per mailbox de kolommen **Naam**, **Mailbox**, **Soort**, **Actief**, **Nieuwe melding**, **Laatst opgehaald** en **Status**. Met **Nieuwe mailbox** voeg je er een toe.

## De instellingen per mailbox

- **Naam** en **Actief** – alleen een actieve mailbox wordt elke minuut automatisch opgehaald. Nieuwe mailboxen staan standaard op actief.
- **Soort** (blok **Verbinding**) – *Microsoft 365 (OAuth)* of *IMAP (gebruikersnaam en wachtwoord)*.
- **Map** – de map waaruit mail wordt opgehaald, meestal `INBOX` of `inbox`.
- **Mappen** – extra mappen uit dezelfde mailbox om ook op te halen, elk met een eigen lijn, behandelaarsgroep en categorie. Met **Mappen ophalen** kies je ze uit de mailbox.
- **Na verwerken** – wat er met een verwerkte mail gebeurt (zie de tabel hieronder).
- **Standaard voor nieuwe meldingen** – de waarden voor meldingen uit deze mailbox: **Lijn** (eerste- of tweedelijns), **Behandelaarsgroep** (verplicht), **Categorie** en **Subcategorie**, **Soort melding**, **Soort binnenkomst** (standaard *E-mail*), **Impact** en **Urgentie**.
- **Afwijkend per adres** – andere waarden en een eigen map voor mail aan een bepaald adres, bijvoorbeeld een alias `storingen@`. Zie [Mailimport: afwijkende instellingen per ontvangend adres en extra mappen](/nl/email/mail-import-per-address).
- **Regels** – **Afzenders**: *Alleen bekende afzenders (mail van adressen die niet bij een persoon horen wordt genegeerd)*, standaard uit. **Heropenen bij reactie**: een gereedgemelde melding weer openen als de aanmelder reageert (standaard aan).
- Tabblad **Spampreventie** – ongewenste mail tegenhouden en een beveiliging tegen mail-lussen (*Te veel mail van één afzender*). Zie [Spampreventie bij de mailimport](/nl/email/spam-prevention).

## Na verwerken

| Keuze bij Na verwerken | Wat er met de mail gebeurt |
| --- | --- |
| Verplaatsen naar map | De mail gaat naar de map bij **Naar map** (standaard `Verwerkt`). Bestaat die map niet, dan maakt TicketFox hem aan. Standaardkeuze. |
| Verplaatsen naar map én als gelezen markeren | Hetzelfde, en de mail staat daarna als gelezen in de map. |
| Laten staan, als gelezen markeren (gelezen mail wordt niet geïmporteerd) | De mail blijft in de map staan. TicketFox haalt dan alleen ongelezen mail op: een mail die iemand al heeft geopend, wordt niet geïmporteerd. |
| Verwijderen | De mail wordt na verwerken verwijderd. Bij de melding blijft hij bewaard. |

Op de mailboxkaart staan twee knoppen. **Verbinding testen** controleert of inloggen en het openen van de map werken. **Nu ophalen** haalt direct op zonder op de volgende minuut te wachten.

## Nieuwe melding of reactie?

- Staat er een **meldingnummer** in het onderwerp, bijvoorbeeld `Re: Uw melding M2611 001: Printer doet het niet`, dan komt de mail als actie bij die melding. De standaardmails van TicketFox hebben het meldingnummer in het onderwerp, dus een gewoon antwoord van de aanmelder komt vanzelf goed terecht.
- In de actie komt alleen het nieuwe deel van het antwoord. Het eerdere, geciteerde gesprek wordt weggelaten. De volledige mail wordt bewaard als bijlage *Originele e-mail* bij die actie, onzichtbaar voor de aanmelder. De mail staat ook onder **Bijlagen → E-mailberichten**.
- Is de melding **gereedgemeld** en staat *Heropenen bij reactie* aan, dan gaat de melding weer open.
- Is de melding nog open, dan kan hij een andere status krijgen. Dat stel je in bij **Instellingen → Module-instellingen → Selfserviceportal → Algemeen**, blok **Reacties, heropenen en sluiten**: kies een **Status bij reactie van de aanmelder** en zet **Deze status ook zetten bij een reactie per e-mail** aan. Staat die laatste uit (standaard), dan blijft de status staan bij een reactie per mail.
- Is de melding al **afgemeld** of **gearchiveerd**, dan komt er een nieuwe melding met een verwijzing naar de oude. Bij de oude melding komt een notitie met het nummer van de nieuwe.
- Staat er een nummer van een wijziging, activiteit of probleem in het onderwerp, dan komt de mail niet op die kaart. Er komt een nieuwe melding met bovenaan *Verwijst naar …*.
- In alle andere gevallen wordt het een nieuwe melding. Het onderwerp wordt de korte omschrijving (zonder `Re:` of `Fw:`). De volledige mail staat als bijlage *Originele e-mail* bij de melding, onzichtbaar voor de aanmelder. Past er een adresregel, dan staat in de omschrijving van die bijlage naar welk adres de mail is gestuurd (*Originele aanvraag per e-mail, binnengekomen op …*). Hoort het afzenderadres bij een persoon in TicketFox, dan wordt die persoon de aanmelder. Anders worden naam en mailadres van de afzender bij de melding opgeslagen.
- Wordt in het onderwerp of de tekst precies één object genoemd (op nummer, hostnaam of serienummer), dan koppelt TicketFox dat object aan de nieuwe melding. Dit werkt alleen als Asset Management aan staat.
- Bijlagen komen bij de melding onder Bijlagen. Geblokkeerde bestandstypen en bestanden groter dan 25 MB worden overgeslagen.

## Welke mail wordt overgeslagen?

- Afwezigheidsberichten en andere automatische antwoorden.
- Mail van het eigen adres van de mailbox of van het afzenderadres van TicketFox. Zo ontstaan er geen mail-lussen.
- Mail die al eerder is verwerkt.
- Mail die door de spampreventie wordt tegengehouden, of van een afzender die te veel mail stuurt (*Te veel mail van één afzender*). Die wordt altijd als gelezen gemarkeerd en nooit verwijderd.
- Als *Alleen bekende afzenders* aan staat: een nieuwe mail van een adres dat niet bij een persoon in TicketFox hoort. Een reactie met een meldingnummer in het onderwerp wordt wel verwerkt.

Massamail en nieuwsbrieven (herkend aan de mailheaders) worden wel verwerkt, maar de afzender krijgt geen bevestiging. In het logboek staat dan *Automatische mail: geen bevestiging*.

## Het logboek

Op het tabblad **Logboek** van de mailbox zie je de laatste 200 verwerkte mails met **Tijd**, **Resultaat**, **Van**, **Onderwerp**, de **Kaart** die is aangemaakt of bijgewerkt en een **Toelichting**. De kolom Resultaat toont *Nieuwe melding*, *Toegevoegd*, *Genegeerd* of *Fout*. De Toelichting legt uit waarom een mail is genegeerd, bijvoorbeeld *Spamfilter: afzender .cn*. Kijk hier eerst als iemand zegt dat zijn mail niet is aangekomen.

## Koppelen aan een provider

- [Mailimport instellen met Microsoft 365](/nl/email/mail-import-microsoft-365)
- [Mailimport instellen met Google Workspace of Gmail](/nl/email/mail-import-google)
- [Mailimport instellen met IMAP (overige providers)](/nl/email/mail-import-imap)

## Zie ook

- [E-mail werkt niet: veelvoorkomende foutmeldingen](/nl/email/troubleshooting)
- [Categorieën en standaard behandelaarsgroep instellen](/nl/tickets/categories)
- [Meldingnummering aanpassen](/nl/tickets/numbering)
- [Mailimport: afwijkende instellingen per ontvangend adres en extra mappen](/nl/email/mail-import-per-address)
- [Spampreventie bij de mailimport](/nl/email/spam-prevention)
