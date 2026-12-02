---
title: "Samenhang van assets bekijken: lijst, organogram, universum en impact"
description: "Met de knop Boom op de assetkaart zie je welke assets boven en onder een asset hangen en wat een storing raakt, als lijst, organogram, universum of impactoverzicht."
source: "assets-boomweergaven-lijst-organogram-universum-impact"
---

# Samenhang van assets bekijken: lijst, organogram, universum en impact

Assets hangen vaak aan elkaar: een monitor aan een pc, een server in een rack, een switch boven een hele verdieping. Met de knop **Boom** op de assetkaart zie je die samenhang in één oogopslag: welke assets erboven hangen (ouders), welke eronder (kinderen) en welke er gelijkwaardig aan gekoppeld zijn. Je ziet ook meteen wat een storing raakt. Er zijn vier weergaven: **Lijst**, **Organogram**, **Universum** en **Impact**.

## Voordat je begint

- Je hebt leesrecht nodig op *Assets* of op de middelsoort van het asset (rechtengroep, onderdeel Asset Management).
- Assets van middelsoorten die je niet mag lezen, worden in de weergaven weggelaten.
- De koppelingen leg je vast in het blok **Relaties** van de assetkaart, met **Middelen koppelen** (als kind, als ouder of gewoon gekoppeld). Zie [Assets aanmaken, toewijzen en koppelen](/nl/assets/create-and-link).

## Waar vind je het

1. Open een asset, bijvoorbeeld via Hoofdmenu → **Overzicht ▸ Assetoverzicht**.
2. Klik rechtsboven naast **Opslaan** op **Boom**. Met **Kaart** ga je terug naar de gewone kaart.
3. Kies bovenaan de weergave: **Lijst**, **Organogram**, **Universum** of **Impact**. TicketFox onthoudt je keuze; de volgende keer opent de boom in dezelfde weergave.

## Kleuren en meldingen bovenaan

- **Rood** – het asset is zelf *niet operationeel*.
- **Oranje** – het asset werkt zelf, maar wordt *geraakt*: iets erboven is niet operationeel. Je ziet bijvoorbeeld *Geraakt door SW-0012*.
- **Rode stippellijn** – hier loopt de storing door, van een kapot of geraakt asset naar zijn kinderen.
- **Rode stip met storing eronder** – in een ingeklapte tak zit een asset dat niet operationeel is.

Boven de weergave staat een balk als er iets aan de hand is, bijvoorbeeld *SW-0012 is niet operationeel. Daardoor worden 14 middelen eronder geraakt.*, *… wordt geraakt: … erboven is niet operationeel* of *Onder … zijn 2 middelen niet operationeel*. Een geraakt asset houdt zijn eigen status; de kleur is alleen een waarschuwing. Hoe de status zelf wordt bepaald, lees je in [Status van assets automatisch bepalen op basis van storingen](/nl/assets/automatic-status).

## Het zijpaneel

Bij Lijst, Organogram en Universum staat rechts een zijpaneel. Klik op een asset in de weergave en het paneel toont dat asset: middel-ID, soort, samenvatting, status, de ingevulde velden per blok, **Toegewezen aan**, het aantal ouders, kinderen en gekoppelde assets, de **Openstaande meldingen** (klik op een nummer om de melding te openen) en de aantekeningen. Met het pijltje rechtsboven open je de assetkaart in een eigen tabblad; met het kruisje sluit je het paneel.

Bij **Universum** toont het paneel **alle** velden van de kaart, ook de lege. Zo zie je meteen welke gegevens nog ontbreken.

## Lijst

Een uitklapbare lijst, zoals een verkenner.

- Bovenaan **Ouders**, in het midden het asset zelf (omkaderd), daaronder **Kinderen** en onderaan **Gekoppeld** (gelijkwaardig gekoppelde assets).
- Klap een tak in of uit met het pijltje. Bij een ouder toon je met *Ouders tonen* de ouders daarvan, en met *Andere kinderen tonen* de andere assets die onder dezelfde ouder hangen.
- Een tak met een storing eronder springt vanzelf open.
- Met het pijltje aan het eind van een regel (zichtbaar als je de muis erop houdt) open je de kaart van dat asset.

## Organogram

Een schema van boven naar beneden: de ouders erboven, het asset in het midden, de kinderen eronder. Gelijkwaardig gekoppelde assets staan rechts ernaast, verbonden met een stippellijn.

- Kinderen zonder eigen kinderen staan onder elkaar, zodat de tekening niet te breed wordt.
- Onder een kaartje met kinderen staat een rondje: **−** klapt de tak in, **+3** klapt hem weer uit. Is het rondje rood, dan zit er in de ingeklapte tak een storing.
- Rechtsboven zoom je met **−** en **+**. **Passend** verkleint het schema zo dat het in beeld past.
- Houd de muis op een kaartje en klik op het pijltje (*Kaart openen*) om de assetkaart te openen.

## Universum

Het asset staat als groot bolletje in het midden, met de gekoppelde assets in een kring eromheen. Een pijl loopt van ouder naar kind; een lijn zonder pijl is een gelijkwaardige koppeling. Kinderen worden onder hun ouder geschoven, zodat je ziet wat boven wat hangt. Het universum is handig om een groot netwerk stap voor stap te verkennen.

- **Uitbreiden** – klik op de **+** rechtsonder op een bolletje (*Koppelingen hiervan tonen*). De koppelingen van dat asset verschijnen eromheen. Met **−** (*Inklappen*) haal je ze weer weg, inclusief wat daaronder was uitgeklapt. De + staat er alleen als er nog iets te tonen is; een rode + betekent dat er een storing onder zit.
- **Selecteren** – klik op een bolletje om het in het zijpaneel te zien.
- **Openen** – dubbelklik op een bolletje, of klik op het pijltje rechtsboven (*Openen in een nieuw tabblad*).
- **Schikken** – sleep een bolletje naar een andere plek; het blijft daar staan en wat het raakt schuift opzij. Sleep de achtergrond om te verschuiven en scrol om in en uit te zoomen.
- **Alles in beeld** zoomt zo dat alle bolletjes zichtbaar zijn. **Opnieuw schikken** zet alles terug in de beginopstelling.

## Impact

Impact beantwoordt de vraag: wat ligt er allemaal plat als dit asset uitvalt?

- Bovenaan staat bijvoorbeeld *Als SW-0012 uitvalt, raakt dat 14 middelen*, met een telling per soort (*8 × Werkplek, 6 × Printer*). Is het asset al niet operationeel, dan staat er *SW-0012 ligt eruit: 14 middelen geraakt*.
- Daaronder staan alle assets die (direct of via andere assets) onder dit asset hangen, gegroepeerd per soort. Bij assets die niet direct onder dit asset hangen, zie je de weg ernaartoe, bijvoorbeeld *via SW-0012 → PP-0003*.
- Rechts staat **… is afhankelijk van**: alle assets erboven, de dichtstbijzijnde eerst. Assets die niet operationeel zijn, zijn rood gemarkeerd.
- Klik op een middel-ID om de assetkaart te openen.

## Veelvoorkomende problemen

- **De knop Boom ontbreekt** – het asset is nog niet opgeslagen. Sla het eerst op.
- **Er staat niets boven of onder het asset** – er zijn geen ouder- of kindkoppelingen. Gelijkwaardig gekoppelde assets staan alleen bij *Gekoppeld*, in het organogram rechts en in het universum; ze tellen niet mee voor de impact.
- **Een asset dat ik verwacht, staat er niet tussen** – je hebt geen leesrecht op die middelsoort.
- **Een asset is oranje, maar werkt prima** – oranje betekent alleen dat iets erboven niet operationeel is. Klopt de status van dat asset niet meer, pas die dan aan of meld de storing gereed.

## Zie ook

- [Assets aanmaken, toewijzen en koppelen](/nl/assets/create-and-link)
- [Status van assets automatisch bepalen op basis van storingen](/nl/assets/automatic-status)
- [Rechten per middelsoort: wie mag welke assets zien en wijzigen](/nl/assets/permissions-per-asset-type)
