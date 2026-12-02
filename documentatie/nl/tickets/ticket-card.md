---
title: "De meldingkaart: aanmelder, details, planning en afhandeling"
description: "Hoe de meldingkaart is opgebouwd, wat er in elk blok en op elk tabblad staat en hoe je een nieuwe melding aanmaakt en opslaat."
source: "meldingen-de-meldingkaart"
---

# De meldingkaart: aanmelder, details, planning en afhandeling

Elke melding heeft een eigen kaart, die opent in een eigen tabblad. Links staan de velden, verdeeld over inklapbare blokken. Rechts staat bovenaan het verzoek van de aanmelder, daaronder het veld voor een nieuwe actie en daaronder de tijdlijn met alle acties, de nieuwste bovenaan.

TicketFox kent twee soorten meldingen:

- **Eerstelijns melding** – handelt de servicedesk zelf af, meestal direct of binnen korte tijd.
- **Tweedelijns melding** – gaat naar een behandelaarsgroep met specialistische kennis. Een eerstelijns melding wordt tweedelijns door te escaleren.

## Voordat je begint

- Je hebt het recht *Eerstelijns meldingen* en/of *Tweedelijns meldingen* nodig: *Lezen* om een melding te bekijken, *Aanmaken* voor nieuwe meldingen en *Schrijven* om ze te wijzigen.
- Zonder schrijfrecht, of als de melding gearchiveerd is, zie je de kaart alleen lezen: de velden zijn grijs en de knop **Opslaan** werkt niet.
- Welke velden zichtbaar en verplicht zijn, stelt de beheerder in. Zie [Verplichte velden op meldingen instellen](/nl/tickets/mandatory-fields).

## Een nieuwe melding aanmaken

1. Kies in het hoofdmenu **Nieuw ▸ Meldingen ▸ Eerstelijns melding** of **Tweedelijns melding**. In het meldingenoverzicht kan het ook met **Nieuwe eerstelijns melding** of **Nieuwe tweedelijns melding**.
2. Zoek in het blok **Aanmelder** de persoon op bij **Naam aanmelder**. Organisatie, telefoon en e-mail worden overgenomen.
3. Vul de **Korte omschrijving** in en typ het **Verzoek**: wat de aanmelder vraagt of meldt.
4. Vul de overige velden in. Een sterretje betekent verplicht.
5. Klik op **Opslaan**. Het meldingnummer staat al bovenin de kaart en wordt bij opslaan definitief.

Bij een nieuwe melding kun je op de tabbladen **Koppelingen** en **Bijlagen** al koppelingen en bestanden klaarzetten. Die worden bij het eerste opslaan toegevoegd.

## De blokken

Klik op de titel van een blok om het in of uit te klappen. Een ingeklapt blok toont een korte samenvatting van de ingevulde velden. Bij een bestaande melding zijn **Aanmelder** en **Planning** standaard ingeklapt. Een blok met een leeg verplicht veld klapt altijd vanzelf uit.

| Blok | Wat staat erin |
| --- | --- |
| Aanmelder | Naam aanmelder, organisatie, telefoonnummer en e-mail, en eventueel extra gegevens zoals afdeling of vestiging. Via de knop met de drie puntjes open je de persoonskaart, maak je een nieuwe persoon aan of kies je *Niet-geregistreerde aanmelder* voor iemand zonder persoonskaart (als dat is toegestaan). Pas je telefoon of e-mail van een geregistreerde aanmelder aan, dan wordt de persoonskaart bijgewerkt als je het recht *Personen* (schrijven) hebt. |
| Details | Korte omschrijving, soort binnenkomst, soort melding, categorie, subcategorie en extern nummer. Onder Categorie kan een aanbevolen categorie verschijnen op basis van de steekwoorden in de korte omschrijving; klik erop om hem over te nemen. |
| Object/locatie | Het object (asset) waar de melding over gaat en de vestiging. Met een object erbij verschijnt het tabblad **Object info**. |
| Planning | Impact en urgentie. Prioriteit, doorlooptijd en streefdatum rekent TicketFox daaruit uit via de prioriteitenmatrix. Je kunt ze ook zelf aanpassen. |
| Afhandeling | Behandelaarsgroep, behandelaar, leverancier, status, de vinkjes **Gereed** en **Afgemeld** en de afmeldcode. Met de knop *Aan mij toewijzen* naast Behandelaar wijs je de melding aan jezelf toe. |
| Feedback | Alleen als de aanmelder feedback heeft gegeven: het aantal sterren, de toelichting en de datum. |

## De kop van de kaart

- Klik op het **meldingnummer** om het te kopiëren.
- Labels naast de titel laten zien wat er speelt: *Over streefdatum*, *On hold*, *Afgemeld*, *Gearchiveerd*, *Deelmelding van …* of *Ligt stil (… dagen)* als een tweedelijns melding langer dan de bewaakte periode geen nieuwe actie heeft gehad.
- Met de **ster** zet je een bladwijzer op de melding. De verversknop haalt de nieuwste gegevens op.
- **Escaleren** of **De-escaleren** zet de melding naar de andere lijn. Zie [Een melding escaleren of de-escaleren](/nl/tickets/escalate).
- **Aanmaken** – een nieuwe melding op basis van deze melding, een major melding, een probleem of een wijziging (afhankelijk van je rechten).
- **Meer** – onder meer *Standaardoplossing toepassen*, *Koppelen aan probleem…*, *Mail naar aanmelder*, *Meldingnummer kopiëren*, *Afdrukken*, *Archiveren* en *Verwijderen*.

## Een nieuwe melding op basis van deze melding

Belt er iemand over hetzelfde onderwerp, of moet er een tweede melding komen? Kies **Aanmaken → Melding…**. In het venster *Nieuwe melding* vink je aan wat er mee moet:

- **Aanmeldergegevens kopiëren**
- **Aanvraag kopiëren**
- **Gegevens uit actieveld kopiëren** – de tekst die je nu in het actieveld hebt staan, ook als die nog niet is opgeslagen.
- **Overige gegevens kopiëren** – korte omschrijving, soort en categorie, object, planning en behandelaar(sgroep). De status gaat nooit mee.

Kies daarna **Eerstelijns melding**, **Tweedelijns melding** of, waar mogelijk, **Deelmelding**. TicketFox onthoudt je laatste keuze.

## De tabbladen

- **Algemeen** – de velden, het verzoek en de tijdlijn.
- **Informatie** – aanmelddatum, triage, totalen (gerealiseerde doorlooptijd, doorlooptijd tot gereed, tijd on hold en geregistreerde tijd, in werktijd), of de streefdatum is gehaald, de escalatiegegevens en de koppeling met een major melding.
- **Koppelingen** – gekoppelde personen, assets, kennisitems, afspraken, probleem, wijzigingen en activiteiten.
- **Deelmeldingen** – alleen bij meldingen die deelmeldingen kunnen hebben.
- **Object info** – de assetkaart van het gekozen object.
- **Bijlagen** – documenten en verstuurde e-mailberichten.
- **Geschiedenis** – elke wijziging met datum, wie, welk veld en de oude en nieuwe waarde.

Onderaan de kaart zie je wanneer en door wie de melding is aangemaakt en voor het laatst gewijzigd.

## Opslaan

Klik op **Opslaan**. Alleen de velden die jij hebt gewijzigd worden opgeslagen. Is er nog een verplicht veld leeg, dan opent een venster met de velden die je nog moet invullen. Zie [Verplichte velden op meldingen instellen](/nl/tickets/mandatory-fields).

Ververs je de pagina voordat je hebt opgeslagen, dan bewaart TicketFox je invoer in het actieveld en de velden, zodat je niets kwijtraakt.

## Veelvoorkomende problemen

- **Deze behandelaarsgroep behandelt geen eerstelijns (of tweedelijns) meldingen.** – De gekozen groep hoort niet bij deze lijn. Kies een andere groep, of laat de beheerder de taken van de groep aanpassen.
- **Kies een behandelaarsgroep.** – Een melding moet altijd in een behandelaarsgroep staan. Kies er een, of stel een standaardgroep in bij de categorie.
- **Deze kaart is gearchiveerd en kan niet worden gewijzigd. De-archiveer hem eerst.** – Zie [Een melding archiveren, de-archiveren of verwijderen](/nl/tickets/archive-and-delete).

## Zie ook

- [Verplichte velden op meldingen instellen](/nl/tickets/mandatory-fields)
- [Acties en de tijdlijn van een melding](/nl/tickets/actions-and-timeline)
- [Samen aan een melding werken: wie heeft hem open en wie heeft hem gewijzigd](/nl/tickets/working-together)
- [Categorieën en standaard behandelaarsgroep instellen](/nl/tickets/categories)
- [Prioriteitenmatrix en doorlooptijden (SLA)](/nl/tickets/priority-matrix)
- [Wegwijs in TicketFox: hoofdmenu, zijbalk en tabbladen](/nl/getting-started/navigating)
