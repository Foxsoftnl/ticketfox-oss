---
title: "Behandelaarsgroepen en automatisch toewijzen"
description: "Teams vastleggen als behandelaarsgroep, bepalen bij welke meldingen een groep hoort en nieuwe meldingen automatisch over de leden laten verdelen."
source: "KI 000035, aanvulling-ki-000035-groepstaken"
---

# Behandelaarsgroepen en automatisch toewijzen

Een behandelaarsgroep is een team, zoals de servicedesk, applicatiebeheer of netwerkbeheer. Meldingen komen altijd bij een behandelaarsgroep terecht en daarna eventueel bij een behandelaar uit die groep. De groep bepaalt ook welke rechten de leden krijgen: rechtengroepen koppel je bij voorkeur aan de behandelaarsgroep, niet aan losse personen.

## Voordat je begint

- Je hebt het recht *Aanmaken* op **Behandelaarsgroepen** nodig. Om rechtengroepen aan de groep te koppelen heb je ook *Schrijven* op **Rechtengroepen** nodig.
- Zorg dat de behandelaars die in de groep komen al een behandelaarskaart hebben.

## Stap voor stap

1. Ga naar Hoofdmenu → **Nieuw ▸ Beheer → Behandelaarsgroep**. Het overzicht vind je onder **Modules → Ondersteunende bestanden → Behandelaarsgroepen**.
2. Vul de **Groepsnaam** in. Die moet uniek zijn.
3. Vul eventueel **Organisatie**, **Vestiging**, **E-mail** en **Telefoon** in.
4. Kies de **Taken** (zie hieronder) en de manier van **Automatisch toewijzen**.
5. Klik op **Opslaan**.
6. Koppel op het tabblad **Behandelaars** de leden met de knop **Koppelen**.
7. Koppel op het tabblad **Rechtengroepen** de rechten die alle leden krijgen.

## Taken

Taken bepalen in welke keuzelijsten de groep verschijnt. Een nieuwe groep krijgt standaard *Eerstelijns meldingbehandelaar*, *Tweedelijns meldingbehandelaar* en *Zichtbaar op planbord*.

- **Eerstelijns meldingbehandelaar** / **Tweedelijns meldingbehandelaar** – de groep is te kiezen bij eerstelijns of tweedelijns meldingen. Een tweedelijnsteam zonder de taak eerstelijns komt dus niet in de lijst bij eerstelijns meldingen.
- **Wijzigingsbehandelaar** – de groep is te kiezen bij wijzigingen en activiteiten.
- **Beheerder kennisbank**, **Installateur**, **Externe helpdeskpartij**, **Accountmanager** – voor de keuzelijsten van die rollen.
- **Zichtbaar op planbord** – de groep is te kiezen op het planbord.

## Groepstaken Takenbehandelaar en Probleembehandelaar

Bij **Taken** op de behandelaarsgroep en op de behandelaar staan ook deze twee vinkjes:

- **Takenbehandelaar** – alleen groepen en behandelaars met deze taak zijn te kiezen op een taak en in een takenreeks. Op de startpagina krijgt de groep in *Mijn taken* de bak Taken.
- **Probleembehandelaar** – de groep krijgt in *Mijn taken* op de startpagina de bak Problemen.

Deze taken staan niet standaard aan. Vink ze aan bij de groepen en behandelaars die ermee gaan werken.

## Automatisch toewijzen

Bij **Nieuwe meldingen zonder behandelaar** kies je:

- **Niet automatisch toewijzen** (standaard) – de melding blijft bij de groep staan tot iemand hem oppakt.
- **Om de beurt aan een behandelaar** – TicketFox gaat de leden één voor één langs en onthoudt wie de vorige melding kreeg.
- **Aan de behandelaar met de minste open meldingen** – TicketFox telt per lid de meldingen die nog niet gereed zijn en kiest wie er het minst heeft. Alle open meldingen van die behandelaar tellen mee, ook die in andere groepen.

Dit gebeurt als een melding in deze groep komt zonder behandelaar: bij een nieuwe melding en ook als je een melding doorzet naar deze groep. Alleen leden die kunnen inloggen (*Heeft toegang* aan, niet gearchiveerd) krijgen meldingen. Is er niemand beschikbaar, dan blijft de melding bij de groep.

## Meldingen automatisch bij de goede groep

Koppel de groep als standaardgroep aan categorieën: Hoofdmenu → **Instellingen** → **Module-instellingen → Meldingenbeheer → Categorieën en subcategorieën**. Per (sub)categorie kies je een *Standaard behandelaarsgroep 1e lijn* en *2e lijn*. Een nieuwe melding in die categorie komt dan vanzelf bij de goede groep, en met automatisch toewijzen meteen bij een behandelaar.

## Tips

- Leden kunnen bij het belletje → Instellingen een notificatie aanzetten voor *Nieuwe melding in een van mijn behandelaarsgroepen*.
- Geef rechten via de groep. Komt er een collega bij, dan hoef je die alleen aan de groep te koppelen.
- Op een behandelaarskaart zie je op het tabblad **Behandelaarsgroepen** in welke groepen iemand zit.

## Veelvoorkomende problemen

- **"Deze behandelaarsgroep behandelt geen eerstelijns meldingen."** – de groep mist de taak voor die lijn. Zet de juiste taak aan of kies een andere groep.
- **Meldingen worden niet automatisch toegewezen** – staat *Automatisch toewijzen* op een andere waarde dan *Niet automatisch toewijzen*, heeft de groep leden met toegang, en is de melding nog zonder behandelaar? Een melding die al een behandelaar heeft, wordt niet opnieuw verdeeld.
- **De groep staat niet in de keuzelijst** – de groep heeft de taak voor die lijst niet, of is gearchiveerd.

## Zie ook

- [Categorieën en standaard behandelaarsgroep instellen](/nl/tickets/categories)
- [Rechtengroepen: bepalen wie wat mag](/nl/people/permission-groups)
- [Nieuwe behandelaar toevoegen en uitnodigen](/nl/people/add-operator)
- [Notificaties: het belletje en browsermeldingen](/nl/tickets/notifications)
