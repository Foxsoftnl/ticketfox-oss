---
title: "AVG: anonimiseren en bewaartermijnen instellen"
description: "Persoonsgegevens na een vaste termijn automatisch anonimiseren en bijlagen, e-mails en auditlog na een bewaartermijn laten opruimen. Ook: maximale bijlagegrootte en geblokkeerde bestandstypen."
source: "KI 000042, beheer-aanvulling-ki-000042-portaalgebruik"
---

# AVG: anonimiseren en bewaartermijnen instellen

De AVG vraagt dat je persoonsgegevens niet langer bewaart dan nodig. In TicketFox leg je dat één keer vast bij **Verantwoord datagebruik**. TicketFox voert de instellingen daarna **elke nacht** automatisch uit: gegevens die ouder zijn dan de termijn worden geanonimiseerd of verwijderd. Standaard staat alles uit, behalve het opschonen van de auditlog.

## Voordat je begint

- Je hebt het recht *Schrijven* op **Privacy en data** nodig (onderdeel Beheer).
- Stem de termijnen af met jullie privacyfunctionaris of FG en leg ze vast in jullie verwerkingsregister.
- Bekijk eerst het **Dashboard dataopslag**. Daar zie je hoeveel gegevens er onder de nieuwe termijnen vallen.

## Stap voor stap

1. Ga naar Hoofdmenu (TicketFox-logo) → **Instellingen** → **Functionele instellingen → Verantwoord datagebruik**.
2. Vul per regel het aantal maanden in. **0 betekent nooit.** Het maximum is 240 maanden.
3. Klik op **Opslaan**. De eerstvolgende nacht worden de termijnen toegepast.

## Bescherming van persoonsgegevens (AVG)

- **Gearchiveerde personen anonimiseren na (maanden)** – telt vanaf het moment van archiveren. Naam, contactgegevens, inlognamen, privégegevens, geboortedatum, vrije velden en aantekeningen worden gewist. De achternaam wordt *Geanonimiseerd* met een nummer. Ook in de auditlog verdwijnt de naam en de inhoud van de wijzigingen. Actieve personen worden nooit geanonimiseerd. Standaard 0.
- **Aanmeldergegevens in afgemelde meldingen anonimiseren na (maanden)** – telt vanaf het afmelden. De koppeling met de aanmelder, het e-mailadres en het telefoonnummer worden gewist; de aanmeldernaam wordt *Geanonimiseerd*. De melding zelf blijft bestaan, zodat je rapportages blijven kloppen. Standaard 0.

## Bewaartermijnen

- **Bijlagen en schermafbeeldingen van afgemelde meldingen verwijderen na (maanden)** – telt vanaf het afmelden van de melding. Standaard 0.
- **Verstuurde en ontvangen e-mails bij afgemelde meldingen verwijderen na (maanden)** – telt vanaf het afmelden. Standaard 0.
- **Bestanden van gearchiveerde personen, organisaties en vestigingen verwijderen na (maanden)** – telt vanaf het archiveren. Standaard 0.
- **Regels uit de auditlog verwijderen na (maanden)** – standaard **24**.

Het bijhouden van het portaalgebruik staat **standaard uit**. Zet het aan met **Gebruik van de selfserviceportal bijhouden** onder Instellingen → Verantwoord datagebruik.

- **Gebruik van de selfserviceportal (bezoeken per dag) verwijderen na (maanden)** – TicketFox houdt per aanmelder per dag bij welke onderdelen van de selfserviceportal zijn bekeken, voor de rapporten over portaalgebruik. Er worden geen IP-adressen of browsergegevens bewaard. Gegevens ouder dan deze termijn worden elke nacht verwijderd. Standaard **12**; 0 betekent nooit verwijderen. Zie [Rapportages maken en exporteren](/nl/reports/reports), onderdeel Gebruik van de selfserviceportal.

## Bijlagen

- **Maximale grootte per bijlage (MB)** – standaard 25 MB, in te stellen tussen 1 en 200 MB.
- **Geblokkeerde bestandstypen** – een lijst extensies gescheiden door komma's. Standaard: `exe, bat, cmd, com, js, vbs, ps1, msi, scr`. Zulke bestanden kun je niet als bijlage toevoegen.

## Tips

- Anonimiseren en verwijderen kunnen **niet ongedaan** gemaakt worden. Begin liever met een ruime termijn en verkort die later.
- Anonimiseren van personen werkt alleen voor gearchiveerde personen. Archiveer daarom personen die uit dienst zijn of geen klant meer zijn.
- Gebruik je een acceptatieomgeving, test de termijnen daar dan eerst en bekijk de volgende dag het resultaat.
- Kijk na de eerste nacht op het **Dashboard dataopslag** of de aantallen zijn gedaald.

## Veelvoorkomende problemen

- **Er is na het opslaan nog niets veranderd** – de taak draait 's nachts. Kijk de volgende dag opnieuw.
- **Een persoon is niet geanonimiseerd** – de persoon is niet gearchiveerd, of de termijn is sinds het archiveren nog niet verstreken.
- **Een bijlage kan niet worden toegevoegd** – het bestand is groter dan de maximale grootte of de extensie staat in de lijst geblokkeerde bestandstypen.

## Zie ook

- [Dataopslag van jullie omgeving bekijken](/nl/administration/data-storage)
- [Personen, organisaties en vestigingen aanmaken](/nl/people/people-organisations-sites)
- [Acceptatieomgeving: testen zonder productie te raken](/nl/administration/acceptance-environment)
