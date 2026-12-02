---
title: "Assets aanmaken, toewijzen en koppelen"
description: "Een asset vastleggen, toewijzen aan een persoon of locatie, koppelen aan andere assets en terugvinden in het assetoverzicht, met bulkbewerking en export."
source: "KI 000038, aanvulling-ki-000038-assets, aanvulling-ki-000038-importeren, assets-aanvulling-ki-000038-archiveren, assets-aanvulling-ki-000038-boomweergaven, assets-aanvulling-ki-000038-datasets-en-middel-id, assets-aanvulling-ki-000038-overzicht"
---

# Assets aanmaken, toewijzen en koppelen

Een asset (in TicketFox ook *middel* genoemd) is een ding dat jullie beheren: een laptop, telefoon, printer, server of licentie. Op de assetkaart leg je de gegevens vast, zie je aan wie of waar het is toegewezen, welke andere assets ermee verbonden zijn en welke meldingen erover zijn gemaakt. Welke velden en blokken er op de kaart staan, bepaalt de middelsoort.

## Voordat je begint

- Je hebt het recht *Assets* nodig: lezen om te bekijken, aanmaken voor nieuwe assets, schrijven om te wijzigen of toe te wijzen. Er kan ook per middelsoort een eigen recht zijn.
- Er moet minstens één middelsoort bestaan (zie [Middelsoorten (sjablonen) inrichten in de sjabloondesigner](/nl/assets/asset-types)).

## Een asset aanmaken

1. Hoofdmenu → **Nieuw ▸ Asset**, of in het assetoverzicht **Aanmaken** (Ctrl+N).
2. Kies de middelsoort. Typ een deel van de naam en druk op Enter om de eerste te kiezen, of klik erop.
3. Vul de velden in. Velden met een sterretje zijn verplicht.
4. **Middel-ID**: bij automatische nummering zie je *Wordt bij opslaan automatisch toegekend*. Anders vul je het zelf in; elk middel-ID kan maar één keer voorkomen.
5. Sla op. Pas daarna kun je het asset toewijzen en koppelen.

## Tabellen (datasets) invullen

Staat er een dataset op de kaart, bijvoorbeeld *Geïnstalleerde software* of *Onderhoudsbeurten*, dan voeg je regels toe met **Regel toevoegen** en verwijder je een regel met het prullenbakje (*Regel verwijderen*). Lege regels worden bij opslaan weggelaten. Per asset passen er maximaal 500 regels in een dataset. In de geschiedenis zie je hoeveel regels er voor en na de wijziging waren.

## Middel-ID wijzigen

Klik op het potloodje naast het middel-ID in het blok **Algemeen** (*Middel-ID wijzigen*), pas het aan en sla op. Elk middel-ID kan maar één keer voorkomen; anders zie je *Dit middel-ID bestaat al.* De wijziging komt in de geschiedenis. Klik op het middel-ID in de kop van de kaart om het te kopiëren.

## Bladeren door het overzicht

Met de pijltjes *Vorige* en *Volgende* linksboven op de kaart blader je door de assets van het assetoverzicht dat je het laatst bekeek, zonder terug te gaan naar de lijst.

## Toewijzen aan een persoon of locatie

In het blok **Toewijzingen**:

- **Persoon toewijzen** – zoek de persoon op naam of nummer en klik op **Toewijzen**.
- **Locatie toewijzen** – kies eerst een **Organisatie**, daarna eventueel een **Vestiging** en daarbinnen eventueel een **Locatie** (ruimte, bijvoorbeeld A2.05). Alleen een organisatie is ook goed, bijvoorbeeld voor een licentie van de hele organisatie.
- Verhuist het asset, gebruik dan het potlood bij de toewijzing (*Verplaatsen*) om organisatie, vestiging of locatie in één keer te wijzigen.
- Met *Koppeling verwijderen* bij een toewijzing haal je die weg.

Een asset kan aan meerdere personen en locaties tegelijk zijn toegewezen. Elke toewijzing komt in de geschiedenis.

## Koppelen aan andere assets

1. Klik in het blok **Relaties** op **Middelen koppelen**.
2. Kies hoe de middelen bij dit asset horen:
    - *Als kind* – het andere middel hangt onder dit middel, bijvoorbeeld een monitor aan een pc.
    - *Als ouder* – dit middel hangt onder het andere, bijvoorbeeld een server in een rack.
    - *Gewoon gekoppeld* – gelijkwaardig, zonder richting.
3. Zoek een of meer middelen (bijvoorbeeld op middel-ID) en voeg ze toe.
4. Klik op **Selectie koppelen**.

Ontkoppelen: vink de middelen aan en klik op **Middelen ontkoppelen**. Met de knop **Boom** bovenaan de kaart zie je alle ouders en kinderen als boomstructuur, inclusief welke middelen niet operationeel zijn of geraakt worden door een storing erboven.

In de boom kies je tussen vier weergaven: **Lijst**, **Organogram**, **Universum** en **Impact**. Rechts staat een zijpaneel met de gegevens van het asset waarop je klikt; in het universum zie je daar alle velden, ook de lege. Impact laat zien welke assets geraakt worden als dit asset uitvalt. Zie [Samenhang van assets bekijken: lijst, organogram, universum en impact](/nl/assets/relationship-views).

## Koppelen aan problemen, wijzigingsactiviteiten en kennisitems

Je kunt een asset ook koppelen aan een probleem, een wijzigingsactiviteit of een kennisitem. Op de assetkaart zie je die dan bij de gebeurtenissen. Zie [Objecten koppelen aan problemen, wijzigingsactiviteiten en kennisitems](/nl/assets/link-to-problems-changes-knowledge).

## Geschiedenis

In het blok **Geschiedenis** zie je bij *Huidige gebeurtenissen* de open meldingen, wijzigingen, problemen en wijzigingsactiviteiten over het asset en de kennisitems die in gebruik zijn en bij *Oude gebeurtenissen* alles wat er eerder is gebeurd: aanmaken, wijzigingen van velden, toewijzingen, koppelingen en meldingen. Je kunt filteren op meldingen, wijzigingen of toewijzingen.

## Het assetoverzicht

Hoofdmenu → **Overzicht ▸ Assetoverzicht** opent *Alle middelen*.

- **Middelen zoeken** – zoeken in het overzicht.
- **Inrichting overzicht** – links: bij *Filters* kies je middelsoorten en *Toon gearchiveerde*; bij *Kolommen* kies je welke kolommen je ziet, ook velden uit de sjablonen.
- **Compacte weergave** – meer regels op het scherm.
- **Bulkbewerking** – vink middelen aan en kies *Veld invullen*, *Archiveren* of *De-archiveren*. Middelen waarvan het sjabloon het veld niet heeft, worden overgeslagen. Elke wijziging komt in de geschiedenis.
- **Exporteren** – een CSV-bestand (puntkomma als scheidingsteken) met de middelen volgens je zoekopdracht en filters, met Middel-ID, Soort, Samenvatting, Toegewezen aan, Status en de velden.

Het overzicht onthoudt je kolommen en de compacte weergave. Je sorteert door op een kolomkop te klikken en zoekt ook in alle ingevulde velden, zoals serienummers. Alle mogelijkheden staan in [Het assetoverzicht: zoeken, filteren, kolommen, bulkbewerking en exporteren](/nl/assets/overview).

## Veel assets tegelijk: importeren

Assets van één soort importeer je in één keer uit Excel of CSV via Hoofdmenu (TicketFox-logo) → **Modules → Asset Management** → blok **Importeren** → *Assets*. De kolommen sluiten aan op **Exporteren** in het assetoverzicht: een export kun je dus aanpassen en weer importeren, ook met *Toegewezen aan* en *Status*. Zie [Personen, organisaties, vestigingen, leveranciers en assets importeren uit Excel of CSV](/nl/administration/import-from-excel).

## Archiveren en verwijderen

Via **Meer** op de kaart kun je een asset **Archiveren** (later te herstellen) of definitief verwijderen. Bij verwijderen verdwijnen ook de toewijzingen, relaties en geschiedenis. Meldingen, wijzigingen en problemen blijven bestaan, maar zonder dit object. Archiveren is meestal de betere keuze.

Bij archiveren kies je een **Reden voor archiveren**, bijvoorbeeld *Defect*; die staat daarna in de kop van de kaart (*Gearchiveerd · Defect*) en in de geschiedenis. Een gearchiveerd asset is alleen te lezen, niet te kiezen als object bij een melding en niet zichtbaar in de selfserviceportal. Terughalen doe je met **Meer → De-archiveren**. Archiveren vraagt het recht Archiveren, verwijderen het recht Verwijderen. Zie [Assets archiveren, de-archiveren en verwijderen](/nl/assets/archive-and-delete).

## Assets bij meldingen en in het portaal

- Op een melding kies je een asset als **Object**. Dat object wordt ook automatisch gekoppeld onder Koppelingen → Middelen, en de melding verschijnt in de geschiedenis van het asset.
- Aanmelders zien in de selfserviceportal onder *Mijn objecten* de assets die aan hen of aan hun vestiging zijn toegewezen, als dat bij de portaalinstellingen aan staat. Op de persoonskaart stel je met *'Mijn objecten' toont* in of iemand alleen eigen objecten ziet of die van de hele organisatie.

## Alleen de objecten van de aanmelder

Met **Instellingen → Module-instellingen → Meldingenbeheer → Algemeen → Objecten bij een melding** bepaal je welke objecten je in het veld **Object** van een melding kunt kiezen zodra er een aanmelder is:

- **Alle objecten** (standaard).
- **Alleen van de aanmelder (en zijn vestiging)**.
- **Van de organisatie van de aanmelder**.

Staat het filter aan, dan staat onderin de keuzelijst **Andere objecten tonen**. Klik erop om toch een ander object te kiezen. Met **Alleen objecten van de aanmelder tonen** ga je terug. Heeft de aanmelder geen objecten, dan zie je meteen alle objecten.

## Contracten op de assetkaart

Is een asset gekoppeld aan een contract, dan staat het contract in het blok **Geschiedenis**: een lopend contract bij *Huidige gebeurtenissen*, een verlopen contract bij *Oude gebeurtenissen*. Klik erop om het contract te openen. Zie [Contractbeheer: contracten, herinneringen en verlengen](/nl/contracts/contracts).

## Veelvoorkomende problemen

- **Ik zie geen blok Toewijzingen of Relaties** – Het blok staat niet in het sjabloon van deze middelsoort. Voeg het toe in de sjabloondesigner.
- **"… is al in gebruik bij …"** – Het veld is uniek ingesteld en de waarde staat al bij een ander asset, mogelijk een gearchiveerd asset.

## Zie ook

- [Middelsoorten (sjablonen) inrichten in de sjabloondesigner](/nl/assets/asset-types)
- [Objecten koppelen aan problemen, wijzigingsactiviteiten en kennisitems](/nl/assets/link-to-problems-changes-knowledge)
- [Status van assets automatisch bepalen op basis van storingen](/nl/assets/automatic-status)
- [Personen, organisaties en vestigingen aanmaken](/nl/people/people-organisations-sites)
- [Selfserviceportal aanzetten en inrichten](/nl/self-service-portal/set-up)
