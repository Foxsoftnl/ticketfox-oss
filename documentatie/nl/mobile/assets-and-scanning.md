---
title: "Mobiele app: assets opzoeken, scannen en aanmaken"
description: "Op locatie een asset opzoeken of het label scannen met de camera, de status en toewijzing bijwerken, en (als dat aan staat) een nieuwe asset aanmaken."
source: "mobiel-assets-en-scannen"
---

# Mobiele app: assets opzoeken, scannen en aanmaken

Sta je bij een laptop, printer of telefoon, dan wil je direct weten welke asset het is, aan wie hij is toegewezen en welke meldingen erop lopen. In TicketFox Mobiel zoek je een asset op of scan je het label met de camera van je telefoon. Vanaf de asset maak je meteen een melding.

## Voordat je begint

- Asset Management moet aan staan, en bij Instellingen → Functionele instellingen → Mobiele app moet *Assets bekijken in de app* aan staan.
- Je hebt leesrecht nodig op **Middelen** of op de betreffende **Middelsoort**. Om te wijzigen of aan te maken heb je ook schrijf- of aanmaakrecht nodig.
- Scannen, wijzigen en aanmaken zet de beheerder elk apart aan. Assets aanmaken in de app staat standaard uit.

## Een asset opzoeken

1. Tik in de onderbalk op **Assets**. Zonder zoektekst zie je de assets die het laatst zijn gewijzigd.
2. Typ in het veld **Asset-ID, naam of serienummer**. De lijst past zich aan terwijl je typt.
3. Tik op een asset om hem te openen. Een asset die niet operationeel is, heeft het label *Niet operationeel*.

## Scannen

1. Tik in het zoekveld op het scanicoon. De camera opent.
2. Sta toe dat TicketFox de camera gebruikt, als de telefoon dat vraagt.
3. Richt de camera op het QR-label of de barcode van de asset. Is het donker, zet dan de **Zaklamp** aan (als je telefoon dat kan).
4. Bij één treffer opent de asset direct. Bij meer treffers zie je *Meerdere assets gevonden. Kies de juiste:*. Tik op de juiste of kies **Opnieuw scannen**.

De scanner herkent een QR-code met de link naar de asset in TicketFox, het asset-ID (streepjes en spaties maken niet uit) en het serienummer. Lukt scannen niet, tik dan op **Code typen**, typ het asset-ID, serienummer of de naam en tik op **Zoeken**. Met **Camera gebruiken** ga je terug naar de camera.

Je kunt ook scannen bij het veld **Object** als je een nieuwe melding aanmaakt. De gescande asset wordt dan het object van de melding.

## De asset bekijken en bijwerken

- **Algemeen** – asset-ID, samenvatting en de status. Met de schakelaar zet je de asset op operationeel of niet operationeel. Met **Melding maken** maak je een melding met deze asset als object.
- **Toewijzingen** – aan wie of wat de asset is toegewezen. Met **Persoon toewijzen** koppel je een persoon, met het kruisje haal je een toewijzing weg.
- **Huidige gebeurtenissen** – het aantal staat erachter. Dit zijn de meldingen die op deze asset lopen. Tik erop om ze te openen.
- Daaronder de blokken van de middelsoort en de **Notities**.

De statusschakelaar zie je alleen als *Status van middelen bijhouden (operationeel / niet operationeel)* aan staat (Instellingen → Module-instellingen → Asset Management → Algemeen). Wijzigen kan alleen als *Assets wijzigen in de app (operationeel, toewijzen)* aan staat en je schrijfrecht hebt op deze middelsoort.

## Een asset aanmaken

1. Tik bij **Assets** rechtsboven op het plusteken. Zie je dat niet, dan staat *Assets aanmaken in de app* uit.
2. Kies de middelsoort. Je ziet alleen middelsoorten die je mag aanmaken.
3. Vul het **Asset-ID** in. Nummert de middelsoort automatisch, dan mag je het leeg laten.
4. Vul de velden van het sjabloon in. Verplichte velden moeten gevuld zijn.
5. Tik rechtsboven op **Opslaan**. De nieuwe asset opent.

Tabelblokken van het sjabloon en koppelingen vul je daarna aan op de werkplek.

## Veelvoorkomende problemen

- **"Geen toegang tot de camera. Sta de camera toe voor deze site, of typ de code."** – de camera is geweigerd. Sta de camera voor TicketFox toe in de instellingen van je telefoon of browser.
- **"Geen asset gevonden voor "…"."** – de code hoort niet bij een asset die je mag zien. Controleer het label of zoek op naam.
- **"Je hebt geen rechten voor assets."** – je hebt geen leesrecht op middelen.
- **De statusschakelaar is grijs** – je mag deze asset niet wijzigen, de asset is gearchiveerd, of *Assets wijzigen in de app (operationeel, toewijzen)* staat uit.

## Zie ook

- [Assets aanmaken, toewijzen en koppelen](/nl/assets/create-and-link)
- [Middelsoorten (sjablonen) inrichten in de sjabloondesigner](/nl/assets/asset-types)
- [Status van assets automatisch bepalen op basis van storingen](/nl/assets/automatic-status)
- [Mobiele app: een melding aanmaken](/nl/mobile/create-ticket)
