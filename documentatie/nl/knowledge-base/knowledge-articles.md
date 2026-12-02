---
title: "Kennisitems maken en publiceren in de selfserviceportal"
description: "Kennisitems schrijven, ordenen in mappen en zichtbaar maken voor aanmelders in de selfserviceportal. Met uitleg over de velden, de status, de beschikbaarheid in het portaal en de instellingen van het kennissysteem."
source: "KI 000040, kennis-aanvulling-ki-000040-beschikbaar-voor, kennis-aanvulling-ki-000040-bijlagen-en-koppelingen"
---

# Kennisitems maken en publiceren in de selfserviceportal

Een kennisitem is een korte uitleg of oplossing voor een vraag die vaker voorkomt. Behandelaars krijgen kennisitems als suggestie in een melding, en aanmelders kunnen ze zelf vinden in de kennisbank van de selfserviceportal. Goede kennisitems schelen dus meldingen en tijd.

Elk kennisitem krijgt automatisch een nummer, bijvoorbeeld `KI 0012`. Op dat nummer kun je zoeken, zowel in TicketFox als in het portaal.

## Voordat je begint

- Voor kennisitems heb je het recht *Kennisitems* nodig (aanmaken en schrijven; voor archiveren en verwijderen zijn er aparte rechten).
- Voor het aanmaken, hernoemen en archiveren van mappen en voor de instellingen heb je het recht *Mappen en instellingen kennissysteem* nodig.
- De functie *Kennissysteem (kennisitems en nieuws)* moet aan staan. Wil je kennisitems in het portaal tonen, dan moet ook de functie *Selfserviceportal* aan staan.

## Mappen aanmaken

Kennisitems staan altijd in een map. Bedenk vooraf een indeling die aanmelders begrijpen, bijvoorbeeld per onderwerp of per applicatie.

1. Open **Hoofdmenu → Overzicht ▸ Kennisbank ▸ Kennisbank**, of de knop *Kennisbank* in je zijbalk.
2. Klik in het paneel **Mappen** op **+** (*Nieuwe map*) voor een hoofdmap. Voor een submap gebruik je het plusje naast een bestaande map (*Submap*).
3. Typ de naam en druk op **Enter**. Met **Esc** annuleer je.

- Mappen gaan maximaal drie lagen diep: map → submap → submap.
- Met *Hernoemen* pas je de naam aan.
- Alleen een lege map kun je archiveren (*Lege map archiveren*). Verplaats eerst de kennisitems en submappen. Zet je het filter *Gearchiveerd* aan, dan kun je een gearchiveerde map terugzetten met *Map herstellen*.

## Een kennisitem maken

1. Klik in het overzicht op **Nieuw kennisitem**, of kies **Hoofdmenu → Nieuw ▸ Kennisbank ▸ Kennisitem**. Sta je in een map, dan wordt die map alvast ingevuld.
2. Vul op het tabblad **Algemeen** de velden in (zie hieronder).
3. Stel op het tabblad **Publiceren** in of het kennisitem in het portaal komt.
4. Kies op het tabblad **Informatie** de **Beheerder** en de **Status**.
5. Klik op **Opslaan** of druk op **Ctrl+S**.

## De velden op het tabblad Algemeen

- **Titel** (verplicht) – kort en concreet, het liefst in de woorden van de aanmelder. Bijvoorbeeld "Printer geeft papierstoring" in plaats van "Storingen HP".
- **Bovenliggende map** (verplicht) – de map waarin het kennisitem staat. Typ om aan te vullen.
- **Omschrijving** – het probleem of de vraag, zoals een aanmelder die zou beschrijven. Dit is ook de samenvatting in zoekresultaten.
- **Inhoud** – de oplossing of het antwoord. Gebruik kopjes, genummerde stappen en waar het helpt een tabel. Met de knop **Tabel invoegen** in de werkbalk zet je een tabel neer; staat de cursor erin, dan pas je hem aan met **+ rij**, **+ kolom**, **− rij**, **− kolom** en **Tabel weg**. Tabellen zijn ook zichtbaar in de selfserviceportal.
- **Toelichting voor behandelaars** – extra informatie die alleen behandelaars zien, bijvoorbeeld wat je moet controleren voordat je de oplossing geeft. Dit veld is nooit zichtbaar in het portaal.
- **Steekwoorden** – extra zoektermen, gescheiden door komma's. Denk aan synoniemen, merknamen en veelgemaakte schrijffouten. Steekwoorden tellen zwaar mee bij de suggesties in meldingen.

## Publiceren in de selfserviceportal

Op het tabblad **Publiceren** kies je een van drie mogelijkheden. Een nieuw kennisitem staat standaard op *Niet beschikbaar*.

- **Niet beschikbaar in de selfserviceportal** – alleen behandelaars zien het.
- **Beschikbaar in de selfserviceportal** – aanmelders kunnen het vinden.
- **Beschikbaar in de selfserviceportal voor een bepaalde periode** – vul de datums *Van* en *tot en met* in. Buiten die periode is het kennisitem niet zichtbaar in het portaal.

Onder de titel van het kennisitem zie je steeds welke keuze actief is. In het overzicht staat dit in de kolom *SSP*.

Een kennisitem is alleen zichtbaar in het portaal als het aan al deze voorwaarden voldoet:

- Het staat op *Beschikbaar*, of de periode loopt.
- De status is niet *Concept* en niet *Verouderd*. Concepten zijn nooit zichtbaar in het portaal, ook niet als ze al op Beschikbaar staan.
- Het is niet gearchiveerd.
- In de portaalinstellingen staat *Kennisitems en nieuws tonen* aan (*Instellingen → Module-instellingen → Selfserviceportal → Algemeen*).

## Beschikbaar voor

Staat een kennisitem in de selfserviceportal, dan kies je op het tabblad **Publiceren** bij **Beschikbaar voor** wie het ziet:

- **Iedereen** – iedereen met toegang tot de selfserviceportal. Dit is de standaard.
- **Specifiek** – kies een of meer **organisaties**, **vestigingen** en/of **persoonsgroepen**.

Een persoon ziet het kennisitem als hij bij één van de gekozen organisaties of vestigingen hoort. Heb je ook een persoonsgroep gekozen, dan moet hij daarnaast in één van die persoonsgroepen zitten. Kies je alleen persoonsgroepen, dan telt alleen de persoonsgroep.

Wie niet bij de doelgroep hoort, ziet het kennisitem nergens in het portaal: niet in de kennisbank, niet bij zoeken, niet op de startpagina en niet bij een formulier. Een directe link geeft de melding dat de pagina niet bestaat. Behandelaars zien het kennisitem in de werkplek altijd; in het kennisoverzicht staat in de kolom *SSP* dan *Alleen: …* met de doelgroep.

De doelgroep geldt per kennisitem, niet per map. Wil je op de startpagina van het portaal ook tegels per groep tonen, gebruik dan *Zichtbaar voor* in de SSP-designer (zie [Startpagina van het portaal indelen (SSP-designer)](/nl/self-service-portal/portal-designer)).

## Status

- **Concept** – nog in bewerking. Nooit zichtbaar in het portaal.
- **In gebruik** – klaar en bruikbaar. Zet een kennisitem hierop zodra het af is.
- **Gemarkeerd voor controle** – blijft bruikbaar, maar valt op in het overzicht zodat de beheerder het nakijkt. Met het filter *Gemarkeerd voor controle* zie je alleen deze kennisitems.
- **Verouderd** – niet meer geldig. Verschijnt niet meer als suggestie en niet in het portaal.

## Zo ziet de aanmelder het

In het portaal bladert de aanmelder door de kennisbank per map: eerst de hoofdmappen, dan de submappen en de kennisitems, met een kruimelpad bovenin. Mappen zonder zichtbare kennisitems worden niet getoond. Bij elk kennisitem staat het KI-nummer. In het zoekveld *Zoek in de kennisbank of op KI-nummer…* kan de aanmelder zoeken op woorden of op nummer, zoals `KI 0012`, `ki12` of alleen `12`.

## Kennisitems gebruiken in meldingen en formulieren

- In een melding staat rechtsonder het paneel *Kennisitems* met *Suggesties voor deze melding*. Het vult zichzelf op basis van de omschrijving, het verzoek en de acties. Met **Toepassen** zet je de oplossing in het actieveld en koppel je het kennisitem aan de melding. Met *Nuttig* en *Niet nuttig* geef je feedback.
- Aan een formulier in het portaal kun je kennisitems koppelen ("misschien helpt dit al"). De aanmelder ziet ze voordat hij een melding doet.
- In het blok **Objecten** koppel je het kennisitem aan assets. Op de assetkaart staat het kennisitem dan bij de gebeurtenissen.
- Op het tabblad **Informatie** zie je hoe vaak het kennisitem is bekeken door behandelaars, de feedback en de meldingen waaraan het gekoppeld is.

## Bijlagen toevoegen

Aan een opgeslagen kennisitem kun je bestanden hangen, bijvoorbeeld een pdf-handleiding of een formulier. Het blok **Bijlagen** staat op het tabblad **Algemeen**, onder de steekwoorden.

1. Sla een nieuw kennisitem eerst op; daarna verschijnt het blok Bijlagen.
2. Klik op **Bijlage toevoegen** en kies een of meer bestanden (maximaal 20 tegelijk, elk maximaal 25 MB).
3. Met het prullenbakje (*Bijlage verwijderen*) haal je een bijlage weg.

Een pdf of afbeelding opent in de browser, andere bestanden worden gedownload. Staat het kennisitem in de selfserviceportal, dan kan de aanmelder de bijlagen daar ook downloaden. Een gearchiveerd kennisitem kun je geen bijlagen geven.

## Koppelen aan problemen, wijzigingen en activiteiten

- Op een probleem of wijziging koppel je kennisitems op het tabblad **Koppelingen → Kennisitems**, bijvoorbeeld de workaround van een bekende fout of de handleiding van een nieuwe functie. Klik op een gekoppeld kennisitem om het te openen.
- Is het kennisitem gekoppeld aan een wijzigingsactiviteit, dan staat op het tabblad Algemeen het blok **Activiteiten** met die activiteiten.
- Op een melding zie je de gekoppelde kennisitems op het tabblad **Koppelingen**. Op het tabblad **Informatie** van het kennisitem staan de *Gekoppelde meldingen*.

## Een kennisitem op je startpagina

Met de widget **Kennisitem** zet je één kennisitem helemaal op de startpagina van behandelaars, bijvoorbeeld een werkinstructie of storingsprocedure. Een kennisitem met de status *Verouderd* of dat gearchiveerd is, toont de widget niet.

## Feedback en populariteit

- *Nuttig* en *Niet nuttig* geven behandelaars in het paneel *Kennisitems* van een melding. Aanmelders geven in het portaal geen feedback. Op het tabblad Informatie zie je de totalen onder **Feedback**.
- Het blok **Bekeken in het behandelaarsgedeelte** telt deze week, vorige week, de laatste 30 dagen en in totaal.
- Ook het lezen in het portaal wordt geteld. De widget *Populaire kennisitems* in het portaal toont de meest bekeken kennisitems van de afgelopen 90 dagen.

## Instellingen van het kennissysteem

Ga naar **Hoofdmenu → Instellingen → Module-instellingen → Kennisbeheer → Algemeen**.

- **Voorvoegsel** – standaard `KI`.
- **Spatie tussen voorvoegsel en nummer** – standaard aan (`KI 0001`).
- **Aantal cijfers** – standaard 4.
- **Startnummer** – standaard 1. Bestaande nummers blijven zoals ze zijn; nieuwe kennisitems tellen door vanaf het hoogste nummer met dit voorvoegsel, of vanaf het startnummer als dat hoger is.
- **Status van een nieuw kennisitem** – Concept, In gebruik (standaard) of Gemarkeerd voor controle. Kies Concept als nieuwe kennisitems eerst nagekeken moeten worden.
- **Kennisitems automatisch markeren voor controle als ze zo lang niet zijn bijgewerkt** – na hoeveel maanden zonder wijziging een kennisitem op Gemarkeerd voor controle komt. 0 betekent nooit (standaard).

## Archiveren en verwijderen

Via **Meer** op het kennisitem kies je **Archiveren** (terug te zetten met *Meer → De-archiveren*) of **Verwijderen**. Verwijderen is definitief: ook de koppelingen met meldingen en problemen verdwijnen. Archiveren is meestal de betere keuze.

## Tips

- Kijk regelmatig bij *Instellingen → Module-instellingen → Selfserviceportal → Zoektermen*. Daar zie je waarop aanmelders de afgelopen 90 dagen hebben gezocht en wat ze niet vonden. Dat zijn goede onderwerpen voor nieuwe kennisitems of extra steekwoorden.
- Schrijf één onderwerp per kennisitem. Een kort item wordt beter gevonden dan een lang item over vijf onderwerpen.
- Gebruik de toelichting voor behandelaars voor interne details, zodat de inhoud geschikt blijft voor aanmelders.

## Veelvoorkomende problemen

- **Een aanmelder kan een kennisitem niet vinden.** Oorzaak: het staat nog op Concept, staat op Niet beschikbaar, de periode is verlopen, de aanmelder valt buiten de doelgroep bij *Beschikbaar voor*, of het is Verouderd of gearchiveerd. Oplossing: controleer de status op het tabblad Informatie en de keuzes op het tabblad Publiceren.
- **Er staat geen kennisbank in het portaal.** Oorzaak: *Kennisitems en nieuws tonen* staat uit in de portaalinstellingen, of de functie Kennissysteem staat uit. Oplossing: zet beide aan.
- **Het tabblad Publiceren ontbreekt.** Oorzaak: de functie Selfserviceportal staat uit. Oplossing: zet de functie aan via *Functies (aan/uit)*.
- **Een map kan niet gearchiveerd worden.** Oorzaak: er staan nog kennisitems of submappen in. Oplossing: verplaats die eerst naar een andere map.

## Zie ook

- [Nieuwsberichten plaatsen](/nl/knowledge-base/news)
- [Objecten koppelen aan problemen, wijzigingsactiviteiten en kennisitems](/nl/assets/link-to-problems-changes-knowledge)
- [Diensten en formulieren maken in de selfserviceportal](/nl/self-service-portal/services-and-forms)
- [Selfserviceportal aanzetten en inrichten](/nl/self-service-portal/set-up)
- [Functies (modules) aan- of uitzetten](/nl/getting-started/modules)
