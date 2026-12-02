---
title: "Opzoeklijsten beheren: waarden toevoegen, ordenen, standaard kiezen en archiveren"
description: "De keuzelijsten in TicketFox, zoals soort melding, status en reden voor archiveren, vul je zelf: waarden toevoegen, de volgorde bepalen, een standaardwaarde kiezen en waarden archiveren die je niet meer gebruikt."
source: "beheer-opzoeklijsten"
---

# Opzoeklijsten beheren: waarden toevoegen, ordenen, standaard kiezen en archiveren

Veel velden in TicketFox zijn een keuzelijst, bijvoorbeeld *Soort melding*, *Status*, *Impact* of *Reden voor archiveren*. De waarden in die lijsten heten opzoeklijsten en stel je zelf in. Zo gebruikt TicketFox de woorden die jullie organisatie gewend is.

## Voordat je begint

- Voor de algemene opzoeklijsten heb je het recht *Algemene instellingen* met Schrijven nodig (rechtengroep, onderdeel Beheer).
- Voor de opzoeklijsten van een module heb je het instellingenrecht van die module nodig, bijvoorbeeld *Instellingen meldingenbeheer*, *Instellingen probleembeheer* of *Wijzigingssjablonen en instellingen wijzigingsbeheer*.
- Met alleen Lezen zie je de lijsten, maar kun je niets wijzigen. Rechtsboven staat dan *Alleen lezen*.

## Waar vind je het

Hoofdmenu (TicketFox-logo) → **Instellingen**. De opzoeklijsten staan in de boom links op vier plekken:

- **Functionele instellingen → Algemene opzoeklijsten** – lijsten die voor alle onderdelen gelden, zoals *Reden voor archiveren*.
- **Module-instellingen → Meldingenbeheer → Opzoeklijsten** – onder meer Soort melding, Soort binnenkomst, Impact, Urgentie, Prioriteit, Doorlooptijd, Status, Afmeldcode, Objecten zonder assetkaart en de redenen van escalatie en de-escalatie.
- **Module-instellingen → Wijzigingsbeheer → Opzoeklijsten** – onder meer Soort wijziging, Status wijziging en Status activiteit.
- **Module-instellingen → Probleembeheer → Opzoeklijsten** – onder meer Soort probleem, Probleemstatus, Afsluitcode probleem en de lijsten voor bekende fouten.

Je vindt een lijst ook snel door de naam te typen in het zoekveld *Zoek een instelling…*. Staat een functie uit (Hoofdmenu → Instellingen → Functies (aan/uit)), dan zie je de opzoeklijsten van die functie niet.

## Stap voor stap

1. Open de opzoeklijst. Bovenaan staat *Opzoeklijst:* met de naam van de lijst.
2. Klik op **Toevoegen** voor een nieuwe waarde en typ de **Naam**. Bestaande namen pas je aan door erin te klikken en te typen.
3. Bepaal de volgorde met de pijltjes *Omhoog* en *Omlaag*. In deze volgorde staan de waarden ook in de keuzelijsten.
4. Wil je dat een waarde vooraf wordt ingevuld op een nieuwe kaart, kies hem dan in de kolom **Standaard**. Klik nog een keer op hetzelfde rondje om de standaardwaarde weer weg te halen.
5. Vul de extra kolommen in als de lijst die heeft (zie hieronder).
6. Klik rechtsboven op **Opslaan** of druk op **Ctrl+S**.

## Opties boven de lijst

- **Alfabetisch sorteren** – de waarden staan op alfabet, in de instellingen én in de keuzelijsten. De pijltjes verdwijnen dan.
- **Gearchiveerde tonen** – laat ook de gearchiveerde waarden zien (lichter weergegeven), zodat je ze weer kunt de-archiveren.

## Extra kolommen

Sommige lijsten hebben naast de naam extra kolommen. Die bepalen hoe TicketFox met de waarde rekent. Bijvoorbeeld:

- **Prioriteit** – *Doorlooptijd 1e lijn*, *Doorlooptijd 2e lijn* en *Kleur*.
- **Doorlooptijd** – *Duur (werkminuten)*.
- **Status** – *On hold (SLA pauzeert)*, *Betekent gereed* en *Betekent afgemeld*.
- Statuslijsten van problemen, bekende fouten, wijzigingen en activiteiten – vinkjes zoals *Betekent gereed*, *Betekent afgemeld* of *Betekent afgerond*.

Wat deze kolommen precies doen, lees je op de pagina's over die onderdelen, zoals [Prioriteitenmatrix en doorlooptijden (SLA)](/nl/tickets/priority-matrix).

## De algemene lijsten Reden van wijziging, Attentie en Reden voor tijdregistratie

- **Reden van wijziging** – de keuzelijst **Reden** op een wijziging, onder Soort. Zodra de lijst een waarde heeft, staat het veld op de wijzigingskaart. Via *Wijzigingsbeheer → Velden* zet je het veld per soort wijziging aan of uit en maak je het verplicht. In rapportages over wijzigingen kun je op *Reden van wijziging* groeperen.
- **Attentie** – bijvoorbeeld *VIP* of *Alleen telefonisch bereikbaar*. Kies de attentie op een persoon of organisatie (veld **Attentie**). Bij een melding of wijziging van die aanmelder staat de attentie dan opvallend bij de aanmelder, in de kleur die je in de kolom *Kleur* kiest. Een attentie op de organisatie geldt voor al haar personen. In de overzichten van personen en organisaties filter je op **Attentie**. Op de persoonskaart kun je het veld verbergen of verplicht maken via *Module-instellingen → Ondersteunende bestanden → Personen*.
- **Reden voor tijdregistratie** – staat bij Module-instellingen → Meldingenbeheer → Algemeen, blok Bestede tijd, *Reden vragen (korte toelichting bij de tijd)* aan, dan kies je in het venster **Bestede tijd** een reden uit deze lijst en vul je eventueel een toelichting in. Is de lijst leeg, dan typ je de reden zelf. In de rapportage Bestede tijd groepeer je op *Reden* of op *Toelichting*.

## Archiveren in plaats van verwijderen

Een waarde verwijder je niet, je archiveert hem met het archiefknopje achteraan de regel. Een gearchiveerde waarde:

- staat niet meer in de keuzelijsten en kan niet meer de standaardwaarde zijn;
- blijft staan op kaarten die hem al hebben, zodat oude meldingen en rapportages blijven kloppen.

Met hetzelfde knopje (*De-archiveren*) zet je een waarde weer terug. Zet daarvoor eerst *Gearchiveerde tonen* aan.

## Veelvoorkomende problemen

- **"Deze naam komt dubbel voor."** – twee waarden in dezelfde lijst hebben dezelfde naam (hoofdletters tellen niet mee). Ook een gearchiveerde waarde telt mee; zet *Gearchiveerde tonen* aan om hem te zien, en de-archiveer hem in plaats van een nieuwe toe te voegen.
- **"Naam is verplicht."** – een regel is leeg. Vul een naam in of laat de regel weg door de pagina te verlaten zonder op te slaan.
- **Een waarde staat niet in de keuzelijst op een kaart** – de waarde is gearchiveerd. De-archiveer hem.
- **Een nieuwe kaart krijgt niet de standaardwaarde** – er is geen standaard gekozen, of de standaardwaarde is gearchiveerd.

## Zie ook

- [Redenen voor archiveren instellen](/nl/administration/archive-reasons)
- [Prioriteitenmatrix en doorlooptijden (SLA)](/nl/tickets/priority-matrix)
- [Categorieën en standaard behandelaarsgroep instellen](/nl/tickets/categories)
- [Inrichting overzetten naar een andere omgeving (exporteren en importeren)](/nl/administration/transfer-configuration)
