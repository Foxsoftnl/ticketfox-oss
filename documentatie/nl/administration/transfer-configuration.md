---
title: "Inrichting overzetten naar een andere omgeving (exporteren en importeren)"
description: "Categorieën, opzoeklijsten en de prioriteitenmatrix exporteren naar een bestand en importeren in een andere TicketFox-omgeving, bijvoorbeeld van acceptatie naar productie."
source: "beheer-inrichting-overzetten"
---

# Inrichting overzetten naar een andere omgeving (exporteren en importeren)

Heb je de categorieën, opzoeklijsten of prioriteitenmatrix in de ene omgeving goed ingericht, bijvoorbeeld in jullie acceptatieomgeving, dan hoef je dat in een andere omgeving niet opnieuw over te typen. Je exporteert de inrichting naar een bestand en importeert dat bestand in de andere omgeving. Je kiest zelf welke onderdelen je meeneemt.

## Voordat je begint

- Je hebt het recht *Inrichting exporteren / importeren* nodig (rechtengroep, onderdeel Beheer): *Lezen* om te exporteren, *Schrijven* om te importeren. In de andere omgeving heb je dat recht ook nodig.
- Importeren voegt toe en werkt bij, maar **verwijdert nooit** iets. Waarden die in de doelomgeving staan en niet in het bestand, blijven gewoon staan.
- Probeer een import bij voorkeur eerst in een acceptatieomgeving.

## Waar vind je het

Hoofdmenu (TicketFox-logo) → **Instellingen** → **Functionele instellingen → Inrichting exporteren / importeren**. Je kunt ook *exporteren* of *overzetten* typen in het zoekveld *Zoek een instelling…*.

## Wat kun je overzetten

- **Categorieën en subcategorieën** – met omschrijving en steekwoorden.
- **Opzoeklijsten** – elke lijst apart, bijvoorbeeld *Opzoeklijst: Soort melding*, *Opzoeklijst: Status* of *Opzoeklijst: Reden voor archiveren*. Extra kolommen van een lijst gaan mee, zoals de doorlooptijd en kleur van een prioriteit, de duur van een doorlooptijd en de vinkjes van een status.
- **Prioriteitenmatrix** – welke prioriteit bij welke combinatie van impact en urgentie hoort.

Achter elk onderdeel staat hoeveel waarden er in deze omgeving zijn. Middelsoorten (assetsjablonen) zet je niet hier over, maar in de sjabloondesigner.

## Stap voor stap: exporteren

1. Open in de omgeving **waar de inrichting goed staat** de pagina *Inrichting exporteren / importeren*.
2. Vink in het blok **Exporteren** aan wat je wilt meegeven. Standaard staat alles aan; met *Alles* zet je alles in één keer aan of uit.
3. Klik op **Exporteren**. Je downloadt een bestand met de naam *inrichting-* en de datum van vandaag.

## Stap voor stap: importeren

1. Open in de **doelomgeving** dezelfde pagina.
2. Klik in het blok **Importeren** op **Bestand kiezen** en kies het exportbestand. Je ziet uit welke omgeving en van welke datum het bestand komt.
3. Vink aan welke onderdelen je wilt overnemen. Je ziet alleen de onderdelen die in het bestand zitten, met het aantal waarden in het bestand. Standaard staat niets aangevinkt.
4. Klik op **Importeren**. Na afloop zie je hoeveel regels er zijn toegevoegd of bijgewerkt.

## Hoe wordt een bestaande waarde herkend

TicketFox herkent waarden op **naam**; hoofdletters maken daarbij niet uit.

- Bestaat een waarde met dezelfde naam al, dan wordt hij bijgewerkt met de gegevens uit het bestand (bijvoorbeeld de omschrijving van een categorie of de kleur van een prioriteit). Of hij gearchiveerd is, verandert niet.
- Bestaat de naam nog niet, dan wordt de waarde onderaan de lijst toegevoegd. Was de waarde in de bronomgeving gearchiveerd, dan komt hij ook gearchiveerd binnen.
- Een subcategorie wordt gezocht binnen de categorie waar hij onder valt.
- Verwijzingen naar een andere lijst, zoals de doorlooptijd bij een prioriteit, gaan ook op naam. Importeer daarom samen met de prioriteiten ook de doorlooptijden, of zorg dat die met dezelfde naam al bestaan.
- Bij de prioriteitenmatrix moeten de impact, urgentie en prioriteit met dezelfde naam in de doelomgeving bestaan. Combinaties waarvan een naam ontbreekt, worden overgeslagen. Neem de opzoeklijsten Impact, Urgentie en Prioriteit dus mee als ze nog niet bestaan.

## Wat gaat niet mee

- De standaardwaarde van een opzoeklijst en de instelling *Alfabetisch sorteren*.
- De standaard behandelaarsgroep bij een categorie.
- Alle andere instellingen, zoals velden, nummering, e-mail, huisstijl en rechten. Die stel je in de doelomgeving zelf in.
- Gegevens zoals meldingen, personen en assets. Daarvoor gebruik je de import uit Excel of CSV.

Wil je een complete omgeving met alle gegevens verhuizen, bijvoorbeeld naar een eigen server, zie dan [Omgeving exporteren en importeren](/nl/administration/export-import-environment).

## Veelvoorkomende problemen

- **"Dit is geen exportbestand met de inrichting van TicketFox."** – het gekozen bestand is niet gemaakt met *Exporteren* op deze pagina, of het is daarna aangepast. Exporteer opnieuw en kies het nieuwe bestand.
- **"Vink minstens één onderdeel aan."** – kies in het blok Importeren minstens één onderdeel.
- **Een waarde staat er na het importeren twee keer in** – de naam was in de bron anders geschreven (bijvoorbeeld een extra woord of een tikfout). Archiveer de waarde die je niet meer wilt gebruiken.
- **De prioriteitenmatrix is niet (helemaal) overgenomen** – een impact, urgentie of prioriteit bestaat niet met dezelfde naam in de doelomgeving. Importeer die opzoeklijsten mee en importeer daarna de matrix opnieuw.

## Zie ook

- [Acceptatieomgeving: testen zonder productie te raken](/nl/administration/acceptance-environment)
- [Categorieën en standaard behandelaarsgroep instellen](/nl/tickets/categories)
- [Prioriteitenmatrix en doorlooptijden (SLA)](/nl/tickets/priority-matrix)
- [Opzoeklijsten beheren: waarden toevoegen, ordenen, standaard kiezen en archiveren](/nl/administration/lookup-lists)
- [Middelsoorten (sjablonen) inrichten in de sjabloondesigner](/nl/assets/asset-types)
- [Personen, organisaties, vestigingen, leveranciers en assets importeren uit Excel of CSV](/nl/administration/import-from-excel)
- [Omgeving exporteren en importeren](/nl/administration/export-import-environment)
