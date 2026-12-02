---
title: "Diensten en formulieren maken in de selfserviceportal"
description: "Diensten zijn de tegels in de selfserviceportal. Per dienst maak je een of meer formulieren die bij indienen een melding of eenvoudige wijziging aanmaken, of doorlinken naar een andere website."
source: "KI 000025, portaal-aanvulling-ki-000025-formulieren, relaties-aanvulling-ki-000025-zichtbaar-voor"
---

# Diensten en formulieren maken in de selfserviceportal

Met diensten en formulieren maak je vaste aanvragen makkelijk voor aanmelders, zoals "Hardware aanvragen" of "Nieuwe medewerker". Een **dienst** is de tegel in het portaal. Onder een dienst hangen een of meer **formulieren** met eigen vragen. Bij indienen maakt TicketFox een melding of eenvoudige wijziging aan, met de antwoorden netjes in het verzoek en de juiste categorie en behandelaarsgroep al ingevuld.

## Voordat je begint

- Je hebt het recht **Selfserviceportal: diensten en formulieren** nodig.
- Zorg dat categorieën, behandelaarsgroepen en eventueel wijzigingssjablonen al bestaan. Die kies je in het formulier.

## Een dienst maken

1. Ga naar Hoofdmenu → **Modules → Selfserviceportal → Diensten en formulieren** en klik op **Nieuwe dienst**, of open een bestaande dienst.
2. Vul de velden in:
    - **Naam** (verplicht) – bijvoorbeeld "Hardware aanvragen".
    - **Omschrijving** – staat op de tegel en bovenaan de dienst.
    - **Pictogram** – het plaatje op de tegel.
    - **Zoekwoorden** – extra woorden waarop aanmelders de dienst vinden, bijvoorbeeld "laptop, muis, headset, webcam".
    - **Tonen in portaal** – vink *Actief* aan om de dienst te tonen.
    - **Zichtbaar voor** – *Iedereen* of *Specifiek* (zie hieronder).
3. Sla op. Een nieuwe dienst komt meteen als tegel op de startpagina van het portaal. In de SSP-designer verplaats je hem of haal je hem weg.

In het overzicht van diensten versleep je de tegels om de volgorde te wijzigen. Een dienst die je niet meer gebruikt, archiveer je. Je vindt hem terug bij *Gearchiveerde diensten*.

## Wie ziet de dienst of het formulier

In het blok **Zichtbaar voor** van een dienst kies je bij **Wie**:

- **Iedereen** – elke aanmelder die in het portaal kan inloggen.
- **Specifiek** – vul **Organisaties** en/of **Persoonsgroepen** in. Vul je beide in, dan moet de persoon bij één van de organisaties horen *én* in één van de persoonsgroepen zitten. Een leeg veld beperkt niets.

Bij een formulier staat dezelfde keuze onder **Beschikbaar voor**, met *Iedereen die de dienst ziet* of *Specifiek*. Wie de dienst of het formulier niet mag zien, vindt hem ook niet via het zoekveld van het portaal. Persoonsgroepen maak je via Hoofdmenu → **Nieuw ▸ Relaties** → *Persoonsgroep*. Zie [Persoonsgroepen maken en gebruiken](/nl/people/person-groups).

## Een formulier maken

1. Klik op de dienstkaart bij **Formulieren** op **Nieuw formulier**.
2. Vul rechts bij **Formulier en resultaat** de naam en eventueel een **Introductie** in. Laat **Actief (zichtbaar in het portaal)** aan.
3. Kies bij **Bij indienen maak je** wat er moet gebeuren:
    - **Eerstelijns melding** of **Tweedelijns melding** – voor storingen, vragen en verzoeken.
    - **Eenvoudige wijziging** – voor autorisaties en echte ICT-wijzigingen. Alleen beschikbaar als Wijzigingsbeheer aan staat.
    - **Link naar een website** – verwijst door, er wordt niets aangemaakt.
4. Kies onder **Vult in op de kaart** de standaardwaarden: soort, categorie, subcategorie, behandelaarsgroep en voor meldingen impact en urgentie. Voor een wijziging kies je ook een wijzigingssjabloon en coördinator.
5. Voeg vragen toe uit het palet en sla op.

## Vraagtypen

- **Vragen** – Tekstregel, Open vraag, Keuzelijst, Keuzerondjes, Aankruisvakje en Datum.
- **Slim** – *Mijn object* (kies uit eigen objecten of alle objecten van de organisatie, eventueel alleen bepaalde sjablonen), *Collega* (kies een collega van de organisatie of vestiging) en *Bijlage*. Bijlagen kunnen alleen bij formulieren die een melding maken.
- **Opmaak** – Kopje en Informatietekst, om het formulier in te delen.

Een formulier heeft maximaal 60 velden. Klik in het voorbeeld op een vraag om hem aan te passen. Per vraag stel je de tekst, **Uitleg onder de vraag** en **Verplicht** in. Bij keuzelijsten en keuzerondjes geef je minstens één keuze op.

## Velden die direct op de melding komen

In het palet staat ook de groep **Melding**, met velden die rechtstreeks op de melding komen:

- **Categorie** – de aanmelder kiest een categorie en eventueel subcategorie. Zijn keuze gaat voor de categorie die het formulier invult.
- **Soort melding** – de aanmelder kiest de soort melding. Ook die gaat voor de vaste soort van het formulier.
- **Telefoonnummer** – het nummer om terug te bellen. Het nummer van de persoonskaart staat al ingevuld; een nieuw nummer komt op de melding en wordt ook op de persoonskaart bijgewerkt.

## Mijn object en Collega instellen

- **Mijn object** – kies bij *Uit welke objecten kan de aanvrager kiezen?* tussen *Mijn objecten (eigen en van de vestiging)* en *Alle objecten van de eigen organisatie*. Met *Alleen deze sjablonen* beperk je de keuze tot bepaalde soorten; niets aangevinkt is alle. Objecten van een assetsoort die niet in het portaal getoond wordt, staan er nooit tussen.
- **Collega** – kies wie de aanvrager kan kiezen: *Collega's van de eigen organisatie* (standaard), *Collega's van de eigen vestiging* of *Iedereen*. De aanvrager zoekt op naam of personeelsnummer. Heeft de gekozen collega een personeelsnummer, dan moet de aanvrager dat ter bevestiging intypen. Zo wordt niet per ongeluk de verkeerde persoon met dezelfde naam gekozen.

## Een vraag dupliceren

Met **Dupliceren** (bij de gekozen vraag) maak je een kopie, bijvoorbeeld voor een tweede keuzelijst met bijna dezelfde keuzes. Vragen alleen tonen bij een bepaald antwoord, of de urgentie laten afhangen van een keuze, lees je in [Vragen alleen tonen bij een antwoord, en urgentie of impact per keuze](/nl/self-service-portal/conditional-questions).

## Wat de behandelaar krijgt

Bij een formulier dat een melding maakt, staat onderaan het verzoek de oorspronkelijke aanvraag ook als pdf-bijlage, met alle vragen en antwoorden en de namen van de bijlagen.

## Archiveren, herstellen en verwijderen

Een gearchiveerde dienst verdwijnt uit het portaal. In het overzicht vind je hem bij *Gearchiveerde diensten*. Op de kaart zet je hem terug met **De-archiveren**. Verwijderen kan ook vanaf de kaart. De dienst en zijn formulieren zijn dan definitief weg; meldingen en wijzigingen die ermee zijn gemaakt, blijven bestaan.

## Antwoord gebruiken als

Alle antwoorden komen als lijst in het verzoek van de kaart. Met **Antwoord gebruiken als** zet je een antwoord ook op een vaste plek:

- **Korte omschrijving van de kaart** – met *Naam van het formulier ervoor zetten bij een keuze* wordt dat bijvoorbeeld "Webcam aanvragen: Logitech C920".
- **Tekst bovenaan het verzoek** – bij een tekstregel of open vraag.
- **Object van de kaart** – bij Mijn object.
- **Spoed (noodwijziging / hoogste urgentie)** – bij een aankruisvakje. Aangevinkt krijgt een melding de hoogste urgentie.

## Kennisitems en akkoord

- **Kennisitems ("misschien helpt dit al")** – koppel tot 10 kennisitems die in het portaal openbaar zijn. De aanmelder ziet ze bij het formulier en lost het misschien zelf op.
- **Eerst akkoord van de manager** – de kaart staat op "Wacht op akkoord" tot de manager in het portaal beslist.

## Tips

- Sneltoetsen in de formulierbouwer: **Alt+↑** en **Alt+↓** verplaatsen de gekozen vraag, **Delete** verwijdert hem.
- Verwijder je een dienst of formulier, dan blijven de meldingen en wijzigingen die ermee gemaakt zijn bestaan.
- Kijk bij **Instellingen → Module-instellingen → Selfserviceportal → Zoektermen** waarop aanmelders zonder resultaat zoeken. Voeg die woorden toe als zoekwoorden bij de juiste dienst.

## Zie ook

- [Akkoord van de manager bij aanvragen](/nl/self-service-portal/manager-approval)
- [Startpagina van het portaal indelen (SSP-designer)](/nl/self-service-portal/portal-designer)
- [Categorieën en standaard behandelaarsgroep instellen](/nl/tickets/categories)
- [Kennisitems maken en publiceren in de selfserviceportal](/nl/knowledge-base/knowledge-articles)
- [Selfserviceportal aanzetten en inrichten](/nl/self-service-portal/set-up)
