---
title: "Categorieën en standaard behandelaarsgroep instellen"
description: "Zo maak je categorieën en subcategorieën aan en bepaal je per categorie in welke behandelaarsgroep een nieuwe melding terechtkomt. Met steekwoorden krijgt een melding zonder categorie er automatisch een."
source: "KI 000028"
---

# Categorieën en standaard behandelaarsgroep instellen

Met categorieën en subcategorieën deel je meldingen in naar onderwerp, bijvoorbeeld "Hardware → Printer". Dat helpt bij rapportages, maar ook bij het routeren: per categorie stel je in naar welke behandelaarsgroep een nieuwe melding gaat, apart voor de eerste en tweede lijn. Met steekwoorden vult TicketFox de categorie zelf in als die nog leeg is, bijvoorbeeld bij meldingen uit de mail.

## Voordat je begint

- Je hebt het recht **Instellingen meldingenbeheer** nodig.
- De behandelaarsgroepen bestaan al en hebben de taak voor eerstelijns en/of tweedelijns meldingen.

## Stap voor stap

1. Ga naar Hoofdmenu (TicketFox-logo) → **Instellingen** → **Module-instellingen → Meldingenbeheer → Categorieën en subcategorieën**.
2. Klik op **+ Categorie** en typ de naam.
3. Kies bij **Standaard behandelaarsgroep 1e lijn** en **Standaard behandelaarsgroep 2e lijn** de groep. In de keuzelijst staan alleen groepen die die lijn behandelen.
4. Vul eventueel **steekwoorden** in, gescheiden door komma's, bijvoorbeeld "printer, toner, afdrukken".
5. Klap de categorie open en klik op **+ Subcategorie toevoegen** voor de subcategorieën. Ook een subcategorie kan een eigen groep en eigen steekwoorden hebben.
6. Sla op.

## Hoe de behandelaarsgroep wordt gekozen

Bij een nieuwe melding zonder behandelaarsgroep, of als je de categorie wijzigt terwijl de groep leeg is, kijkt TicketFox:

1. eerst naar de groep van de **subcategorie**;
2. daarna naar de groep van de **hoofdcategorie**.

Een subcategorie zonder eigen groep volgt dus de hoofdcategorie. Een groep die je zelf op de melding kiest, gaat altijd voor. Heeft de groep automatisch toewijzen aan staan, dan krijgt de melding daarna ook meteen een behandelaar.

In de selfserviceportal geldt hetzelfde. Staat de portaalinstelling **Behandelaarsgroep** op *Volgens categorie* en heeft de categorie geen groep, dan gaat de melding naar de eerste groep die de lijn behandelt.

## Automatisch categoriseren op steekwoorden

Heeft een nieuwe melding nog geen categorie, dan zoekt TicketFox de steekwoorden in de korte omschrijving en het verzoek. Bij een treffer krijgt de melding die categorie en subcategorie, en daarmee ook de standaard behandelaarsgroep.

Dit zet je aan of uit onder **Meldingenbeheer → Algemeen**, blok **Functionaliteit**:

- **Automatisch categoriseren op steekwoorden in het onderwerp …** – standaard aan.
- **Alleen exact overeenkomende steekwoorden (hele woorden)** – standaard uit. Zet dit aan als korte steekwoorden te vaak raak zijn, bijvoorbeeld "pc" in "pcs".

## Categorieën opruimen

Een categorie die je niet meer gebruikt, archiveer je. Bestaande meldingen houden hun categorie, maar nieuwe meldingen kunnen hem niet meer kiezen. Met **Gearchiveerde tonen** zie je ze weer en kun je ze herstellen.

## Veelvoorkomende problemen

- **"Deze behandelaarsgroep behandelt geen eerstelijns meldingen."** – De gekozen groep heeft de taak voor die lijn niet. Pas de taken van de behandelaarsgroep aan of kies een andere groep.
- **Meldingen komen in de verkeerde groep** – Kijk of de subcategorie een eigen groep heeft die afwijkt van de hoofdcategorie, of dat een steekwoord van een andere categorie eerder raak is.
- **"Kies een behandelaarsgroep."** – Er is geen groep gekozen en de categorie heeft er ook geen. Een melding moet altijd in een groep staan.

## Zie ook

- [Behandelaarsgroepen en automatisch toewijzen](/nl/people/operator-groups)
- [Prioriteitenmatrix en doorlooptijden (SLA)](/nl/tickets/priority-matrix)
- [Mailimport: van binnenkomende mail automatisch een melding maken](/nl/email/mail-import)
- [Selfserviceportal aanzetten en inrichten](/nl/self-service-portal/set-up)
