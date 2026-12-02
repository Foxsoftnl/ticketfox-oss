---
title: "Rechtengroepen: bepalen wie wat mag"
description: "Met rechtengroepen bepaal je per onderdeel wat behandelaars mogen lezen, schrijven, aanmaken, archiveren en verwijderen. Je koppelt ze aan behandelaarsgroepen of direct aan een behandelaar."
source: "KI 000036, aanvulling-ki-000036-rechtengroepen"
---

# Rechtengroepen: bepalen wie wat mag

Een rechtengroep is een set rechten met een herkenbare naam, zoals *Servicedesk*, *Wijzigingsbeheer* of *Alleen lezen*. Je geeft rechten nooit los per behandelaar, maar altijd via een rechtengroep. Zo houd je overzicht: als je een rechtengroep aanpast, geldt dat voor iedereen die hem heeft.

## Voordat je begint

- Je hebt het recht *Aanmaken* of *Schrijven* op **Rechtengroepen** nodig (onderdeel Beheer). SaaS Admins hebben dat altijd.
- Bedenk vooraf welke rollen jullie hebben. Een handvol rechtengroepen per rol werkt beter dan één groep per persoon.

## Stap voor stap

1. Ga naar Hoofdmenu → **Nieuw ▸ Beheer → Rechtengroep**. Het overzicht vind je onder **Modules → Ondersteunende bestanden → Rechtengroepen**.
2. Geef de groep een **Naam**. Die moet uniek zijn.
3. Vink in de matrix per onderdeel de acties aan die deze groep mag.
4. Klik op **Opslaan**.
5. Koppel de rechtengroep op het tabblad **Behandelaarsgroepen** met de knop **Koppelen**. Alle leden van die behandelaarsgroepen krijgen de rechten. Alleen voor uitzonderingen koppel je op het tabblad **Behandelaars (rechtstreeks)** een losse behandelaar.

## De acties

- **Lezen** – het onderdeel zien en openen.
- **Schrijven** – bestaande kaarten aanpassen.
- **Aanmaken** – nieuwe kaarten maken.
- **Archiveren** – kaarten archiveren en terughalen.
- **Verwijderen** – kaarten definitief verwijderen.

Niet elk onderdeel kent alle vijf acties. Bijvoorbeeld *Meldingen afmelden* en [E-mail versturen vanuit een melding](/nl/email/send-from-ticket) hebben alleen Schrijven, de auditlog alleen Lezen.

## De onderdelen

- **Meldingenbeheer** – eerstelijns en tweedelijns meldingen apart, escaleren en de-escaleren, afmelden, e-mail versturen, standaardoplossingen en de instellingen van meldingenbeheer.
- **Probleembeheer**, **Wijzigingsbeheer** – de kaarten, wijzigingsactiviteiten, de rol wijzigingscoördinator (fasen goedkeuren of afwijzen) en de instellingen.
- **Asset Management** – *Assets* geldt voor alle middelsoorten. Daaronder staat per middelsoort een eigen regel (*Middelsoort: …*). Zo geef je bijvoorbeeld telefoniebeheerders alleen schrijfrechten op de soort Mobiele telefoon.
- **Taken**, **Contractbeheer** – zie hieronder.
- **Kennissysteem**, **Planbord** – kennisitems, mappen, planbord, roosters en afspraken.
- **Rapportages** – Lezen is bekijken, Aanmaken is eigen rapporten opslaan, Schrijven is gedeelde rapporten beheren.
- **Relaties** – organisaties, vestigingen, personen en leveranciers.
- **Beheer** – behandelaars, wachtwoorden van behandelaars, behandelaarsgroepen, rechtengroepen, actiebeheer, auditlog, mailimport en de diensten en formulieren van de selfserviceportal, plus de instellingen per onderdeel (zie hieronder).

## Taken en contractbeheer

| Recht | Onderdeel | Wat het regelt |
| --- | --- | --- |
| Taken (operationele activiteiten) | Taken | Taken bekijken, aanmaken, bijwerken en afronden, archiveren en verwijderen. |
| Takenreeksen (terugkerende taken) | Taken | Reeksen bekijken, aanmaken, wijzigen, activeren en archiveren. Met *Aanmaken* maak je ook vanaf een taak een reeks (Terugkerend maken). |
| Instellingen taken | Taken | Vooruit plannen, afronden, bestede tijd, nummering en de opzoeklijsten Soort taak en Status taak. |
| Contracten | Contractbeheer | Contracten bekijken, aanmaken, wijzigen, verlengen, archiveren en verwijderen, en bijlagen en objecten beheren. |
| Overeenkomsten (opstellen, versturen, op papier registreren) | Contractbeheer | Overeenkomsten opstellen, versturen en registreren. |
| Instellingen contractbeheer | Contractbeheer | De standaard voor de herinneringsmelding (dagen vooraf, lijn, behandelaarsgroep), en de sjablonen en regels voor overeenkomsten. |

Een SaaS Admin heeft deze rechten altijd. Vink ze bij andere rechtengroepen aan als die groep ermee gaat werken.

## Instellingen per onderdeel

De instellingen van de omgeving hebben per onderdeel een eigen recht, met Lezen en Schrijven. Zo kan iemand bijvoorbeeld de huisstijl aanpassen zonder bij de inloginstellingen te kunnen.

| Recht | Wat valt eronder |
| --- | --- |
| Algemene instellingen | Algemeen, land en taal, opzoeklijsten, standaardweergaven, takennotificaties en servicewindows. |
| Huisstijl | Look & Feel, logo en foto's van het inlogscherm. |
| Inloggen en beveiliging | Inloginstellingen, wachtwoordbeleid en single sign-on. |
| E-mailinstellingen | Uitgaande mail, afzender en toegestane domeinen. |
| Functies aan/uit | Modules aan- en uitzetten. |
| Privacy en data | Verantwoord datagebruik en het dashboard dataopslag. |
| Inrichting exporteren / importeren | Inrichting overzetten naar of uit een andere omgeving. |
| Omgeving exporteren | De complete omgeving met alle gegevens exporteren, om te verhuizen naar een andere server. |
| Mobiele app | Instellingen van TicketFox Mobiel. |
| Instellingen personen | Instellingen voor personen en het aanmelderblok. |
| Selfserviceportal: instellingen | Algemene instellingen en zoektermen van het portaal. |
| Selfserviceportal: SSP-designer | De startpagina en tegels van het portaal. |
| Mailimport: spampreventie | Het tabblad Spampreventie van de mailboxen. |

Staat een functie uit (Instellingen → Functies (aan/uit)), dan verdwijnen de rechten daarvan uit de matrix. Ze blijven wel bewaard en komen terug als je de functie weer aanzet.

## Hoe rechten worden opgeteld

- Een behandelaar krijgt de rechten van alle rechtengroepen die via zijn behandelaarsgroepen of rechtstreeks aan hem hangen. Die worden opgeteld; een recht afnemen via een andere groep kan niet.
- Op de behandelaarskaart, tabblad **Rechten**, zie je de optelsom. Op het tabblad **Rechtengroepen via behandelaarsgroepen** zie je waar ze vandaan komen.
- Een gearchiveerde rechtengroep telt niet meer mee.

## Beheerders: SaaS Admin

- De rechtengroep **SaaS Admin** is de beheerrol van jullie omgeving. Een SaaS Admin heeft altijd **alle** rechten, op alle onderdelen en modules. Zo kun je jezelf nooit buitensluiten.
- Die rechten zijn vast. In de matrix van SaaS Admin staat *Alle rechten (vast)* en de vinkjes zijn niet aan te passen. Alleen functies die uit staan, vallen ook voor een SaaS Admin weg.
- SaaS Admin kan niet hernoemd of gearchiveerd worden, en er moet altijd minstens één actieve SaaS Admin zijn.
- Alleen een SaaS Admin kan het wachtwoord van een andere SaaS Admin wijzigen.

## Tips

- Geef minstens twee mensen de rol SaaS Admin, zodat je niet vastloopt bij afwezigheid.
- Werk met basisgroepen plus aanvullingen, bijvoorbeeld *Basis behandelaar* voor iedereen en *Wijzigingscoördinator* voor een paar mensen.
- Test een nieuwe indeling eerst op een testbehandelaar of in de acceptatieomgeving.

## Veelvoorkomende problemen

- **Een behandelaar mist een menu-item of knop** – het recht ontbreekt. Kijk op het tabblad **Rechten** van de behandelaarskaart welke actie er niet bij staat.
- **Een behandelaar ziet meldingen van één lijn niet** – eerstelijns en tweedelijns meldingen zijn aparte rechten. Zet beide aan als dat nodig is.
- **"De rechtengroep SaaS Admin kan niet hernoemd worden."** – de beheerrol hangt aan deze naam. Maak een nieuwe groep als je een andere naam wilt.

## Zie ook

- [Behandelaarsgroepen en automatisch toewijzen](/nl/people/operator-groups)
- [Nieuwe behandelaar toevoegen en uitnodigen](/nl/people/add-operator)
- [Functies (modules) aan- of uitzetten](/nl/getting-started/modules)
- [Rapportages maken en exporteren](/nl/reports/reports)
