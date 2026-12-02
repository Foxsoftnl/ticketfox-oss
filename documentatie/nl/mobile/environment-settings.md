---
title: "Mobiele app instellen voor de hele omgeving"
description: "Als beheerder bepaal je of TicketFox Mobiel aan staat en wat behandelaars in de app mogen: meldingen aanmaken, vegen, assets bekijken, scannen, wijzigen en aanmaken, en hoe apparaten beveiligd zijn."
source: "mobiel-instellingen-omgeving"
---

# Mobiele app instellen voor de hele omgeving

TicketFox Mobiel gebruikt dezelfde rechten als de werkplek. Wat een behandelaar op de computer niet mag, mag hij in de app ook niet. Daarnaast bepaal je als beheerder wat de app zelf toestaat. Zo kun je bijvoorbeeld scannen aanzetten maar assets aanmaken alleen op de computer laten doen.

## Voordat je begint

- Voor de app-instellingen heb je het recht **Mobiele app (instellingen TicketFox Mobiel)** (onderdeel Beheer) met schrijven nodig.
- Om de app helemaal aan of uit te zetten heb je het recht **Functies aan/uit** nodig.
- Voor pushmeldingen voor de hele omgeving heb je het recht **Algemene instellingen (algemeen, land en taal, opzoeklijsten, standaardweergaven, takennotificaties, servicewindows)** nodig.

## De app aan- of uitzetten

1. Ga naar Hoofdmenu (TicketFox-logo) → **Instellingen** → **Functionele instellingen → Functies (aan/uit)**.
2. Zet **Mobiele app (TicketFox Mobiel voor telefoon en tablet, pushmeldingen)** aan of uit. Standaard staat die aan.
3. Klik op **Opslaan**.

Staat de functie uit, dan opent TicketFox op een telefoon de gewone werkplek, worden er geen pushmeldingen meer verstuurd en verdwijnt de pagina Mobiele app uit de instellingen.

## Wat de app toestaat

Ga naar Hoofdmenu → **Instellingen** → **Functionele instellingen → Mobiele app**. Je kunt ook *mobiel* typen in het zoekveld van de instellingen.

| Instelling | Standaard | Wat het doet |
| --- | --- | --- |
| Op een telefoon automatisch de mobiele app openen | Aan | Een behandelaar die TicketFox op een telefoon opent, komt direct in de app. Uit: op de telefoon opent de werkplek. |
| Meldingen aanmaken in de app | Aan | De knop **Nieuw** in de onderbalk. Daarnaast is het recht *Aanmaken* op eerstelijns of tweedelijns meldingen nodig. |
| Vegen in de lijst om op te pakken of gereed te melden | Aan | In de lijst Tickets een melding naar rechts vegen om hem op te pakken, of naar links om hem gereed te melden. |
| Assets bekijken in de app | Aan | De knop **Assets** in de onderbalk en assets in de zoekresultaten. Alleen als ook Asset Management aan staat. |
| Scannen met de camera (QR-label of barcode) | Aan | De scanknop bij Assets en bij het veld Object van een nieuwe melding. |
| Assets wijzigen in de app (operationeel, toewijzen) | Aan | De status operationeel omzetten en personen toewijzen of ontkoppelen. |
| Assets aanmaken in de app | Uit | Een nieuwe asset aanmaken vanuit de app, met de velden van de gekozen middelsoort. |

De asset-instellingen zie je alleen als *Assets bekijken in de app* aan staat.

## Apparaten en pincode

In het blok **Apparaten** bepaal je hoe telefoons en tablets beveiligd zijn:

- **Vragen of het een eigen of gedeeld apparaat is** – standaard aan. Na het inloggen kiest de behandelaar *Mijn eigen apparaat* of *Gedeeld apparaat*.
- **Eigen apparaat: ingelogd blijven en ontgrendelen met een pincode van 6 cijfers** – standaard aan. Uit: op een eigen apparaat blijft de behandelaar ingelogd zonder pincode.
- **Eigen apparaat: bij openen van de app altijd om de pincode vragen** – standaard aan.
- **Eigen apparaat: vergrendelen na (minuten niet gebruikt)** – standaard 15, van 1 tot 1440.
- **Gedeeld apparaat: uitloggen na (minuten niet gebruikt)** – standaard 30, van 5 tot 1440.

Klik op **Opslaan**. De instellingen gelden direct voor alle behandelaars.

## Pushmeldingen voor de hele omgeving

Pushmeldingen staan apart, bij **Functionele instellingen → Takennotificaties**: **Pushmeldingen op telefoon en tablet (TicketFox Mobiel)**, standaard aan. Zie [Mobiele app: pushmeldingen en notificaties](/nl/mobile/push-notifications).

## Rechten in de app

Er is geen apart recht om de app te gebruiken. Wat een behandelaar in de app kan, volgt uit zijn rechtengroepen:

- **Eerstelijns meldingen** en **Tweedelijns meldingen** – welke meldingen hij ziet, wijzigt en aanmaakt.
- **Meldingen escaleren / de-escaleren** – de lijn wisselen in het scherm Behandeling.
- **E-mail versturen vanuit een melding** – de mailknop op een melding. Zie [E-mail versturen vanuit een melding](/nl/email/send-from-ticket).
- **Middelen** en **Middelsoort: …** – welke assets hij ziet, wijzigt en aanmaakt.
- **Personen** – personen toewijzen aan een asset.

## Veelvoorkomende problemen

- **Een behandelaar mist de knop Nieuw** – *Meldingen aanmaken in de app* staat uit, of hij mag geen meldingen aanmaken.
- **Een behandelaar mist de knop Assets** – Asset Management of *Assets bekijken in de app* staat uit, of hij heeft geen leesrecht op middelen.
- **Vegen doet niets** – *Vegen in de lijst om op te pakken of gereed te melden* staat uit.

## Zie ook

- [Functies (modules) aan- of uitzetten](/nl/getting-started/modules)
- [Rechtengroepen: bepalen wie wat mag](/nl/people/permission-groups)
- [Mobiele app: eigen of gedeeld apparaat en de pincode](/nl/mobile/pin-and-shared-devices)
- [Mobiele app: assets opzoeken, scannen en aanmaken](/nl/mobile/assets-and-scanning)
