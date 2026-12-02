---
title: "Meldingsbevestiging en gereedmelding naar de aanmelder instellen"
description: "Zo stuur je de aanmelder automatisch een bevestiging bij een nieuwe melding en een bericht als de melding gereed is."
source: "actiebeheer-meldingsbevestiging-gereedmelding"
---

# Meldingsbevestiging en gereedmelding naar de aanmelder instellen

De twee bekendste mails aan de aanmelder zijn de meldingsbevestiging (we hebben je melding ontvangen) en de gereedmelding (je melding is afgerond). Beide richt je in Actiebeheer in. In een nieuwe omgeving staan ze al klaar, maar de gebeurtenissen staan nog uit. Je controleert de tekst, kiest hoe de mail gaat en zet de gebeurtenis aan.

## Voordat je begint

- Je hebt in je rechtengroep het recht **Actiebeheer (e-mailacties en gebeurtenissen)** nodig (onderdeel Beheer), met *Schrijven* om gebeurtenissen en e-mailacties te wijzigen. Meestal heeft de applicatiebeheerder dit.
- Controleer of de mail van jullie omgeving goed is ingesteld, en of de afzender een adres is waarop de aanmelder kan antwoorden. Zie [Hoe verstuurt TicketFox e-mail?](/nl/email/how-email-works).

## De meldingsbevestiging

1. Open de e-mailactie **Meldingsbevestiging → Aanmelder** in de **Actieverkenner**. Pas onderwerp en bericht aan en controleer het met **Voorbeeld**. Het standaardbericht bevat het meldingnummer, de korte omschrijving en het verzoek van de aanmelder (\[Verzoek\]). Klik op **Opslaan**.
2. Open de gebeurtenis **Aanmelden melding** in de **Gebeurtenisverkenner**. De soort is *Aanmaken melding* met de voorwaarde *Gereed is gelijk aan Niet waar*: een melding die meteen gereed wordt aangemaakt, krijgt geen bevestiging.
3. Klik achter de mail op **Instellen** en kies hoe hij gaat. Standaard vraagt TicketFox de behandelaar eerst of de bevestiging weg moet, en gaat hij direct bij meldingen via de selfserviceportal of de mailimport.
4. Zet **Actief** aan en klik op **Opslaan**.

Wil je alleen een bevestiging als de aanmelder zelf meldt (portaal of mail), zet dan bij *Door een behandelaar* **Niet versturen**. Een behandelaar kan de bevestiging dan nog altijd zelf sturen via de knop **Meer** bij de aanmelder → **Meldingsbevestiging mailen**. Dat menu-item verschijnt zodra er een actieve e-mailactie aan de aanmelder aan een gebeurtenis *Aanmaken melding* hangt, ook als die gebeurtenis zelf uit staat.

## De gereedmelding

1. Open de e-mailactie **Gereedmelding → Aanmelder** en pas de tekst aan. Het standaardbericht bevat de laatste actie die de aanmelder mag zien (\[Laatste\_actie\]). Schrijf de oplossing dus in een actie die zichtbaar is voor de aanmelder.
2. Open de gebeurtenis **Melding gereedgemeld**. De soort is *Wijzigen melding* met de voorwaarde *Gereed is gewijzigd naar Waar*. De mail heeft de ALS-voorwaarde *Afgemeld is gelijk aan Niet waar*, zodat er niets gaat als de melding meteen wordt afgemeld.
3. Kies bij **Instellen** hoe de mail gaat. Standaard opent hij als tabblad, zodat de behandelaar hem kan nalezen voor hij weggaat.
4. Zet **Actief** aan en klik op **Opslaan**.

De gebeurtenis *Melding gereedgemeld* gaat alleen af bij het wijzigen van een bestaande melding. Wil je ook een gereedmelding bij een melding die meteen gereed wordt aangemaakt, bijvoorbeeld een telefonisch opgeloste vraag, gebruik dan een gebeurtenis met de soort **Gereedmelden**. Die gaat ook af bij een nieuwe melding die direct gereed is.

De gereedmelding is ook een handmatig sjabloon. Een behandelaar kan hem dus ook zelf versturen via **Meer → Mail naar aanmelder**.

## Hoe controleer je of het werkt?

1. Maak een testmelding met jezelf als aanmelder.
2. Kijk op de melding onder **Bijlagen → E-mailberichten**: daar staat de bevestiging met de status *Verstuurd*.
3. Meld de melding gereed en controleer de gereedmelding op dezelfde plek.

## Veelvoorkomende problemen

- **Er komt geen bevestiging** – controleer of de gebeurtenis en de e-mailactie *Actief* zijn, of de lijn van de melding is aangevinkt en of de aanmelder een e-mailadres heeft.
- **Geen bevestiging bij een melding uit de mailimport** – kwam de mail van een automatisch bericht, zoals een afwezigheidsmelding, dan stuurt TicketFox bewust geen mail terug.
- **De gereedmelding bevat geen oplossing** – de laatste actie was alleen zichtbaar voor behandelaars. \[Laatste\_actie\] toont alleen acties die de aanmelder mag zien.
- **De aanmelder krijgt twee mails** – er hangt nog een andere gebeurtenis die bij dezelfde wijziging afgaat, bijvoorbeeld een algemene mail bij elke wijziging. Gebruik daar de voorwaarde *Gereed is niet gewijzigd naar Waar*.

## Zie ook

- [Actiebeheer: automatisch e-mailen bij meldingen en assets](/nl/automations/how-automations-work)
- [Instellen hoe een automatische mail gaat: tabblad, eerst vragen, direct of niet](/nl/automations/sending-mode)
- [E-mailacties maken: mailsjablonen met velden](/nl/automations/email-actions)
- [E-mail versturen vanuit een melding](/nl/email/send-from-ticket)
- [Klanttevredenheid: aanmelders om feedback vragen met sterren](/nl/automations/satisfaction)
