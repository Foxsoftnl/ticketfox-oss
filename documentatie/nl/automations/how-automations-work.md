---
title: "Actiebeheer: automatisch e-mailen bij meldingen en assets"
description: "Hoe Actiebeheer werkt: een gebeurtenis bepaalt wanneer er gemaild wordt, een e-mailactie bepaalt wat er gemaild wordt."
source: "actiebeheer-werking"
---

# Actiebeheer: automatisch e-mailen bij meldingen en assets

Met Actiebeheer bepaal je welke e-mails TicketFox verstuurt en wanneer. Denk aan een bevestiging als iemand een melding doet, een gereedmelding, een mail aan de behandelaar als een melding aan hem wordt toegewezen, of een feedbackverzoek een week na gereedmelden. Je richt het één keer in, daarna gaat het vanzelf.

## Twee bouwstenen

- **Gebeurtenis** – *wanneer* er gemaild wordt. Bijvoorbeeld bij het aanmaken van een melding, als de status verandert, of 7 dagen nadat een melding gereed is. Met voorwaarden maak je het precies: alleen bij prioriteit P1, alleen tweedelijns, alleen als de status naar *Wacht op klant* gaat.
- **E-mailactie** – *wat* er gemaild wordt: aan wie, het onderwerp en het bericht. Het is een sjabloon met velden zoals \[Naam\_aanmelder\] en \[Meldingnummer\], die bij versturen worden ingevuld.

Aan een gebeurtenis koppel je een of meer e-mailacties. Per koppeling stel je in hoe de mail gaat (direct, eerst als tabblad, eerst vragen of niet) en eventueel een extra voorwaarde voor alleen die mail. Een e-mailactie kan aan meerdere gebeurtenissen hangen, en kan ook alleen handmatig bestaan: dan is het een sjabloon voor *Mail naar aanmelder* op de melding.

## Voordat je begint

- Je hebt in je rechtengroep het recht **Actiebeheer (e-mailacties en gebeurtenissen)** nodig (onderdeel Beheer): *Lezen* om te bekijken, *Aanmaken* voor nieuwe e-mailacties en gebeurtenissen, *Schrijven* om ze te wijzigen en te koppelen, *Archiveren* om ze op te ruimen. Meestal heeft de applicatiebeheerder dit.
- Controleer eerst of de mail van jullie omgeving goed is ingesteld. Zie [Hoe verstuurt TicketFox e-mail?](/nl/email/how-email-works).

## Waar vind je het

Open het hoofdmenu en kies **Modules**. In het blok **Actiebeheer** staan **Actieverkenner (e-mailacties)** en **Gebeurtenisverkenner**, en onder nieuw **E-mailactie** en **Gebeurtenis**. Je kunt *Actiebeheer* ook als knop aan je zijbalk toevoegen.

Actiebeheer heeft drie tabbladen:

- **Actieverkenner** – alle e-mailacties. Links staat een snellijst waarmee je filtert op *Status*, *Ontvanger* (aanmelder, behandelaar, vast adres), *Gebeurtenis* en *Overig* (handmatig, niet gekoppeld). Zo vind je snel welke mails er bijvoorbeeld bij de status Gereed horen.
- **Gebeurtenisverkenner** – alle gebeurtenissen met hun **Lijn**, **Actief**, **Naam**, **Soort gebeurtenis** en **Gekoppelde acties**.
- **Huisstijl e-mail** – de opmaak om alle mails heen. Zie *Huisstijl van de e-mails aanpassen*.

## Wat staat er al klaar?

Een nieuwe omgeving heeft een paar voorbeelden. De gebeurtenissen staan uit, zodat er niets wordt verstuurd voordat jij dat wilt.

| Gebeurtenis | Wanneer | Mail |
| --- | --- | --- |
| Aanmelden melding | Aanmaken melding, als de melding niet meteen gereed is | Meldingsbevestiging → Aanmelder |
| Melding gereedgemeld | Wijzigen melding, als Gereed is gewijzigd naar Waar | Gereedmelding → Aanmelder (niet als de melding meteen is afgemeld) |
| Toegewezen aan behandelaar | Wijzigen melding, als de behandelaar is gewijzigd en is ingevuld | Toegewezen aan behandelaar → Behandelaar |

Daarnaast zijn er de handmatige sjablonen **Mail → Aanmelder** en **Mail → Behandelaar** voor het mailen vanuit een melding.

## Stap voor stap: je eerste automatische mail

1. Ga naar de **Actieverkenner** en open een e-mailactie, of maak er een met **Nieuwe e-mailactie**. Controleer Aan, Onderwerp en bericht, en bekijk het resultaat met **Voorbeeld**.
2. Ga naar de **Gebeurtenisverkenner** en open een gebeurtenis, of maak er een met **Nieuwe gebeurtenis**. Kies de **Soort** en stel de **Voorwaarden** in.
3. Koppel bij **Dan deze e-mails versturen** de e-mailactie met **Koppelen**.
4. Klik bij de gekoppelde mail op **Instellen** en kies hoe de mail gaat.
5. Zet **Actief** aan en klik op **Opslaan**.
6. Test het op een testmelding. De verstuurde mail staat op de melding onder **Bijlagen → E-mailberichten**.

## Wanneer gaat een mail niet?

- De gebeurtenis of de e-mailactie staat niet op *Actief*, of is gearchiveerd.
- De lijn van de melding is niet aangevinkt bij de gebeurtenis of bij de e-mailactie.
- De voorwaarden van de gebeurtenis of de extra voorwaarde van de koppeling kloppen niet.
- De koppeling staat op *Niet versturen*, of op *Eerst vragen* en de behandelaar koos *Niet versturen*.
- Een interne mail (een sjabloon zonder \[E-mail\_aanmelder\]) gaat niet naar de behandelaar die de wijziging zelf deed. Wijs je een melding aan jezelf toe, dan krijg je daar dus geen mail over.
- De melding is gearchiveerd. Over gearchiveerde meldingen gaat geen mail.
- De melding komt uit een automatisch verstuurde mail, zoals een afwezigheidsbericht. Dan gaat er geen mail naar de aanmelder, zodat er geen mail-lussen ontstaan.

## Archiveren

Een e-mailactie of gebeurtenis die je niet meer nodig hebt, archiveer je met **Archiveren** op de kaart. Gearchiveerde kaarten zie je met de knop **Gearchiveerd** in Actiebeheer. Open er een en klik op **De-archiveren** om hem terug te halen.

## Zie ook

- [Gebeurtenissen en voorwaarden instellen in Actiebeheer](/nl/automations/triggers-and-conditions)
- [E-mailacties maken: mailsjablonen met velden](/nl/automations/email-actions)
- [Instellen hoe een automatische mail gaat: tabblad, eerst vragen, direct of niet](/nl/automations/sending-mode)
- [Meldingsbevestiging en gereedmelding naar de aanmelder instellen](/nl/automations/confirmation-and-resolution-mail)
- [Klanttevredenheid: aanmelders om feedback vragen met sterren](/nl/automations/satisfaction)
- [Huisstijl van de e-mails aanpassen](/nl/automations/email-branding)
