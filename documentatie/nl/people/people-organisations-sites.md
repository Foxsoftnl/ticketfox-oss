---
title: "Personen, organisaties en vestigingen aanmaken"
description: "Hoe je personen (aanmelders), organisaties en vestigingen vastlegt, in welke volgorde dat het handigst is en welke velden er zijn. Ook: de instellingen voor nieuwe personen en automatisch nummeren."
source: "KI 000033, aanvulling-ki-000033-importeren, relaties-aanvulling-ki-000033-instellingen-personen, relaties-aanvulling-ki-000033-tabbladen-en-managers"
---

# Personen, organisaties en vestigingen aanmaken

Personen, organisaties en vestigingen vormen samen de basis van TicketFox. Een **persoon** is iemand die een melding kan doen (aanmelder), een manager of een collega die later behandelaar wordt. Een **organisatie** is het bedrijf of de afdeling waar de persoon bij hoort, en een **vestiging** is een adres of gebouw van die organisatie. Leg je deze gegevens goed vast, dan vult TicketFox ze bij een melding automatisch in en kun je later rapporteren per organisatie of vestiging.

## Voordat je begint

- Je hebt het recht *Aanmaken* nodig op **Personen**, **Organisaties** en/of **Vestigingen** (rechtengroep, onderdeel Relaties).
- Bekijk eerst de instellingen voor personen (zie hieronder). Daar bepaal je onder meer welke velden verplicht zijn en of personen automatisch een nummer krijgen.

## Waar vind je het

- Aanmaken: Hoofdmenu (TicketFox-logo) → **Nieuw ▸ Relaties** → *Persoon*, *Organisatie* of *Vestiging*.
- Overzichten: Hoofdmenu → **Overzicht ▸ Relaties**, of Hoofdmenu → **Modules → Ondersteunende bestanden**.

## Stap voor stap

Werk van groot naar klein. Dan kun je bij elke volgende kaart meteen de juiste koppeling kiezen.

1. **Organisatie aanmaken.** Alleen **Naam** is verplicht. Vul verder wat je nodig hebt: het nummerveld (heet *Kostenplaats* of *Debiteurennummer*, afhankelijk van het type omgeving), **Moederorganisatie** als de organisatie onder een andere valt, contactgegevens en adres. **Land** staat standaard op Nederland. Zet **Eigen organisatie** aan voor je eigen bedrijf; in het overzicht staat die met een ster.
2. **Vestiging aanmaken.** Vul **Naam** (verplicht) en kies de **Organisatie**. Sneller: open de organisatiekaart en kies **Aanmaken → Vestiging bij deze organisatie**; de organisatie staat dan al ingevuld.
3. **Persoon aanmaken.** Vanaf de organisatiekaart kan dat via **Aanmaken → Persoon bij deze organisatie**. Vul minimaal de **Achternaam** en het nummerveld (*Personeelsnummer*, *Klantnummer* of een eigen naam). Staat automatisch nummeren aan, laat het nummer dan leeg. Kies daarna **Organisatie** en **Vestiging**; de keuzelijst Vestiging toont alleen vestigingen van de gekozen organisatie.
4. Sla de kaart op.

## Velden op de persoonskaart

- **Algemeen** – naam, voorletters, tussenvoegsels, titel, **Taal** (Nederlands, Engels, Duits of Frans) en **Soort** (Medewerker, Klant of Contactpersoon).
- **Contactgegevens** – telefoon, mobiel nummer, fax en e-mail. Het e-mailadres is nodig voor mail en voor inloggen in de selfserviceportal.
- **Details** – functie, afdeling, kostenplaats, inlognaam netwerk, **Manager**, **Attentie** en twee vrije velden. Bij Manager kun je alleen personen kiezen met de rol *Is manager*.
- **Locatie** – **Organisatie** en **Vestiging**.
- **Inloggen** – **Inlognaam** voor het behandelaarsdeel en de selfserviceportal (leeg = e-mailadres; het personeelsnummer werkt ook).
- **Selfserviceportaal** – **Toegang** en wat de persoon ziet bij *'Mijn aanvragen' toont* en *'Mijn objecten' toont*. Alleen zichtbaar als de selfserviceportal aan staat.
- **Rollen** – **Is aanmelder** (kan gekozen worden als aanmelder bij meldingen) en **Is manager** (kan gekozen worden als manager, bijvoorbeeld voor goedkeuringen).
- Tabbladen **Privé**, **Contract** en **Aantekeningen** – privé-adres, dienstverband en vrije notities. Privé en Contract kun je in de instellingen verbergen.

Onder **Koppelingen** zie je per kaart wat eraan hangt, zoals meldingen, personen, vestigingen en middelen.

## De knop Aanmaken op een kaart

Op een opgeslagen kaart staat rechtsboven de knop **Aanmaken**. Daarmee maak je een nieuwe kaart die al aan deze kaart gekoppeld is:

- **Organisatie** – *Persoon bij deze organisatie* en *Vestiging bij deze organisatie*.
- **Persoon** – *Eerstelijns melding* of *Tweedelijns melding* met deze persoon als aanmelder, en *Behandelaarskaart* als de persoon nog geen behandelaar is.

Welke keuzes je ziet, hangt af van je rechten.

## Tabbladen op de kaarten

| Kaart | Tabbladen |
| --- | --- |
| Persoon | Algemeen, Privé, Contract, Aantekeningen, Behandelaar, Persoonsgroepen, Koppelingen en Geschiedenis. Onder **Koppelingen**: Meldingen (als aanmelder), Wijzigingen (als aanvrager), Afspraken, Activiteiten, Objecten, Goedkeuringen meldingen, Goedkeuringen wijzigingen en Medewerkers. |
| Organisatie | Algemeen, Koppelingen en Geschiedenis. Onder **Koppelingen**: Meldingen, Personen, Vestigingen en Middelen (assets van de organisatie en van haar vestigingen). |
| Vestiging | Algemeen, Koppelingen en Geschiedenis. Onder **Koppelingen**: Meldingen (als vestiging van de aanmelder of van de melding), Locaties, Personen en Middelen. |

Je ziet alleen de tabbladen waarvoor je rechten hebt en waarvan de functie aan staat. Zo staat Wijzigingen er alleen als Wijzigingsbeheer aan staat, Objecten alleen met Asset Management, en Behandelaar alleen als je behandelaars mag inzien. Op **Geschiedenis** zie je wie wat wanneer op de kaart heeft gewijzigd, en welke mails er vanaf de kaart zijn verstuurd.

## Koppelen vanaf een tabblad

Op een aantal tabbladen kun je direct kaarten toevoegen. Dat zijn *Personen* en *Vestigingen* op een organisatie, *Locaties* en *Personen* op een vestiging, en *Persoonsgroepen* en *Medewerkers* op een persoon.

- **Koppelen** – opent een venster waarin je zoekt, één of meer kaarten aanvinkt en op **Koppelen** klikt. Koppel je bijvoorbeeld personen op het tabblad Personen van een organisatie, dan krijgen die personen deze organisatie.
- **Nieuw** – maakt een nieuwe kaart met deze kaart al ingevuld. Niet bij Persoonsgroepen.
- **Ontkoppelen** – het pictogram aan het eind van een regel haalt de koppeling weg, bijvoorbeeld een persoon uit een persoonsgroep of de organisatie van een persoon. De kaart zelf blijft bestaan. Een locatie hoort altijd bij een vestiging; die verplaats je door de vestiging op de locatiekaart te wijzigen.

Hiervoor heb je het recht *Schrijven* nodig op de kaarten die je koppelt. Tabbladen zonder deze knoppen, zoals Meldingen, zijn alleen een overzicht. Klik op de eerste kolom of dubbelklik op een regel om de kaart te openen.

## Managers en medewerkers

1. Zet op de kaart van de leidinggevende onder **Rollen** het vinkje **Is manager** aan en sla op.
2. Kies op de kaart van een medewerker bij **Details** → **Manager** deze persoon. Een persoon kan niet zijn eigen manager zijn.

Sneller voor een heel team: open de kaart van de manager, ga naar **Koppelingen** → **Medewerkers**, klik op **Koppelen** en vink alle medewerkers in één keer aan. Met **Nieuw** op dat tabblad maak je een nieuwe persoon met deze manager al ingevuld.

Op de kaart van een manager zie je ook de tabbladen **Goedkeuringen meldingen** en **Goedkeuringen wijzigingen**: de aanvragen waarvoor deze persoon akkoord moest of moet geven. Zie [Akkoord van de manager bij aanvragen](/nl/self-service-portal/manager-approval).

## Instellingen voor personen

Hoofdmenu → **Instellingen** → **Module-instellingen → Ondersteunende bestanden → Personen**:

- **Naamweergave** – hoe namen overal getoond worden (bijvoorbeeld voornaam eerst of achternaam eerst).
- **Nieuwe personen** – standaard soort, standaard taal, *Is aanmelder* (standaard aan), toegang tot de selfserviceportal (standaard uit) en wat 'Mijn aanvragen' en 'Mijn objecten' tonen (standaard alleen eigen).
- **Controles en tabbladen** – *E-mailadres moet uniek zijn*, de tabbladen Privé en Contract tonen of verbergen, en eigen namen voor de twee vrije velden.
- **Velden op de persoonskaart** – per veld *Zichtbaar* en *Verplicht*. Achternaam en nummer staan altijd op de kaart. Een verborgen veld is nooit verplicht.
- **Automatisch nummeren** – nieuwe personen krijgen een nummer als het veld leeg blijft. Je kiest het aantal cijfers, een formaat met voor- of achtervoegsel (bijvoorbeeld `K{#####}`) en het volgende nummer.

## Meer over de instellingen voor personen

- **Recht** – voor deze pagina heb je het recht *Instellingen personen* nodig (rechtengroep, onderdeel Beheer).
- **Naam van het nummerveld** – in het blok **Weergave** geef je het nummerveld een eigen naam, bijvoorbeeld *Relatienummer*. Leeg = standaard volgens het type omgeving (*Personeelsnummer* of *Klantnummer*). De naam geldt overal: op de persoonskaart, in het overzicht en bij importeren.
- **Standaard soort** – de eerste keuze, *Volgens het type omgeving*, kiest Medewerker of Klant passend bij jullie omgeving.
- **Verborgen velden** – een veld dat je op *Zichtbaar* uit zet, verdwijnt van de kaart en wordt niet opgeslagen. Een verplicht veld krijgt op de kaart een rood sterretje.
- **Automatisch nummeren aanzetten** – zodra je opslaat, krijgen ook bestaande personen zonder nummer er alsnog een, de oudste eerst. Daarna krijgt elke nieuwe persoon een nummer, ook bij importeren. Bij **Voorbeeld** zie je welke twee nummers als eerste worden uitgegeven. Een nummer dat al bestaat, wordt overgeslagen.
- **Foutmelding bij Formaat** – *"Gebruik precies één volgnummer, bv. {#######} (7 cijfers), eventueel met een voorvoegsel zoals K{#####}."* Zet precies één blok met hekjes tussen accolades in het formaat.

## Veel kaarten tegelijk: importeren

Heb je veel personen, organisaties of vestigingen vast te leggen, bijvoorbeeld bij de overstap vanuit een ander systeem? Importeer ze dan in één keer uit Excel of CSV via Hoofdmenu (TicketFox-logo) → **Modules → Ondersteunende bestanden** → blok **Importeren**. Je ziet eerst per regel wat er gebeurt en kunt de import later weer ongedaan maken. Importeer ook dan van groot naar klein: eerst organisaties, dan vestigingen, dan personen. Zie [Personen, organisaties, vestigingen, leveranciers en assets importeren uit Excel of CSV](/nl/administration/import-from-excel).

## Tips

- Een **vestiging** is iets anders dan een **locatie**. Een vestiging is een adres van een organisatie; een locatie is een ruimte binnen een vestiging, zoals een kamer of serverruimte.
- Wordt een collega behandelaar? Open de persoonskaart en kies **Aanmaken → Behandelaarskaart**.
- Archiveer personen die niet meer actief zijn in plaats van ze te verwijderen. Oude meldingen blijven dan kloppen, en met de AVG-instellingen kun je gearchiveerde personen na een termijn laten anonimiseren.

## Veelvoorkomende problemen

- **"Dit e-mailadres is al in gebruik door …"** – *E-mailadres moet uniek zijn* staat aan en een andere persoon heeft dit adres al. Zoek die persoon op en pas één van beide aan.
- **De gewenste manager staat niet in de lijst** – die persoon heeft de rol *Is manager* niet. Zet die aan op zijn of haar kaart.
- **De vestiging is niet te kiezen** – de vestiging hoort bij een andere organisatie dan je hebt gekozen. Controleer de organisatie op de vestigingskaart.

## E-mail versturen vanaf de kaart

Op een persoonskaart en een behandelaarskaart kies je **Meer → E-mail versturen**. De mail opent als tabblad in TicketFox, in jullie huisstijl. Je kiest uit:

- **Nieuwe e-mail** – een lege mail met aanhef en je handtekening.
- **Inloglink selfserviceportal** (persoon) of **Resetlink** (behandelaar).
- Een **mailsjabloon**: elke actieve, handmatige mailactie uit Actiebeheer. Velden van de ontvanger, zoals de voornaam, worden ingevuld; meldingvelden blijven leeg.

Elke verstuurde mail staat op het tabblad **Geschiedenis** van de kaart. Een e-mailadres op de kaart opent geen mailprogramma; zo gaat alle mail via TicketFox. Je hebt hiervoor het recht *E-mail versturen vanuit een melding* nodig, en de persoon moet een e-mailadres hebben.

## Zie ook

- [Nieuwe behandelaar toevoegen en uitnodigen](/nl/people/add-operator)
- [Aanmelders toegang geven tot de selfserviceportal](/nl/self-service-portal/access-for-requesters)
- [AVG: anonimiseren en bewaartermijnen instellen](/nl/administration/gdpr)
- [Rechtengroepen: bepalen wie wat mag](/nl/people/permission-groups)
