---
title: "Foutmeldingen en foutcodes: wat betekenen ze en hoe meld je een fout"
description: "Wat de foutpagina laat zien, hoe je een foutcode leest en hoe je een fout meldt."
source: "foutcodes"
---

# Foutmeldingen en foutcodes: wat betekenen ze en hoe meld je een fout

Gaat er iets mis in TicketFox, dan zie je een foutpagina in het tabblad waarin je werkte. Je andere tabbladen blijven gewoon open.

## Wat staat er op de foutpagina

- **Wat er aan de hand is**, in gewone taal.
- **De foutcode**, bijvoorbeeld **TF-DB-7F3A9C**.
- **Gegevens om te melden**: foutcode, soort fout, wat er misging, tijd, adres, omgeving en versie. Namen en e-mailadressen staan er niet in.

## Hoe lees je een foutcode

Een foutcode bestaat uit drie delen: **TF** (TicketFox), de **soort fout** en een **unieke sleutel** van zes tekens. Met die sleutel vindt de beheerder van jullie installatie precies deze fout terug in het logboek van de server. Elke keer dat een fout optreedt krijgt hij een nieuwe sleutel.

| Soort | Betekenis | Uitleg |
| --- | --- | --- |
| **DB** | Database | Een opdracht aan de database mislukte. |
| **MAIL** | E-mail | Versturen of ophalen via de mailserver mislukte. Controleer de mailinstellingen. |
| **EXT** | Externe koppeling | Een andere dienst (bijvoorbeeld Microsoft of de SSO-koppeling) gaf geen of een fout antwoord. |
| **FILE** | Bestanden | Een bijlage of bestand kon niet worden gelezen of opgeslagen. |
| **AUTH** | Inloggen of rechten | Niet ingelogd, sessie verlopen of geen recht op deze kaart of actie. |
| **NF** | Niet gevonden | De kaart of pagina bestaat niet (meer), bijvoorbeeld omdat hij verwijderd is. |
| **VAL** | Invoer | De ingevulde gegevens zijn niet geldig. |
| **RATE** | Te veel verzoeken | Even wachten en opnieuw proberen. |
| **DOWN** | Niet beschikbaar | Onderhoud, of de omgeving is gepauzeerd. |
| **HTTP** | Verzoek niet mogelijk | De actie kan op deze manier niet, bijvoorbeeld via een verlopen link of een oud tabblad. |
| **APP** | Programmafout | Een onverwachte fout in TicketFox zelf. Meld deze altijd. |

## Wat kun je doen

1. Klik op **Opnieuw proberen**. Vaak was het een tijdelijk probleem.
2. Lukt het niet, ga dan met **Naar Start** terug en probeer het later.
3. Blijft het gebeuren of is het een programmafout (500), klik dan op **Bugmelding maken**. Er opent een formulier met de foutgegevens al ingevuld. Vul aan wat je op dat moment deed (welke kaart of pagina, op welke knop je klikte en wat je had ingevuld) en verstuur het. Op de foutpagina staat waar dat formulier te vinden is.
4. Werkt dat niet, klik dan op **Alles kopiëren** en plak de foutgegevens in het veld *Foutgegevens* van het formulier, of in een mail.

Waar je een fout meldt, hangt af van jullie installatie. Neem contact op met de beheerder van jullie TicketFox-installatie; gebruik je ticketfox.cloud, neem dan contact op met de support van ticketfox.cloud.

Bij een fout over rechten (AUTH) of invoer (VAL) helpt een bugmelding meestal niet: vraag dan je beheerder om de juiste rechtengroep, of controleer wat je hebt ingevuld.
