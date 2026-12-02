---
title: "Gebeurtenissen en voorwaarden instellen in Actiebeheer"
description: "Zo stel je in wanneer TicketFox automatisch mailt: de soort gebeurtenis, de voorwaarden en gebeurtenissen op een kaartdatum zoals 7 dagen na gereed."
source: "actiebeheer-gebeurtenissen"
---

# Gebeurtenissen en voorwaarden instellen in Actiebeheer

Een gebeurtenis bepaalt wanneer er gemaild wordt. Je kiest het moment (bijvoorbeeld het aanmaken of wijzigen van een melding) en met voorwaarden maak je het precies. Gaat de gebeurtenis af, dan worden de gekoppelde e-mailacties verstuurd.

## Voordat je begint

- Je hebt in je rechtengroep het recht **Actiebeheer (e-mailacties en gebeurtenissen)** nodig (onderdeel Beheer): *Lezen* om te bekijken, *Aanmaken* voor nieuwe e-mailacties en gebeurtenissen, *Schrijven* om ze te wijzigen en te koppelen, *Archiveren* om ze op te ruimen. Meestal heeft de applicatiebeheerder dit.
- Maak eerst de e-mailactie die je wilt versturen. Zie [E-mailacties maken: mailsjablonen met velden](/nl/automations/email-actions).

## Een gebeurtenis maken

1. Ga in Actiebeheer naar **Gebeurtenisverkenner** en klik op **Nieuwe gebeurtenis**.
2. Vul bij **Details** een **Naam** in en laat **Actief** aan.
3. Kies bij **Geldt voor** *Melding* of *Asset*.
4. Kies de **Soort** (zie hieronder).
5. Vink bij **Meldingen** aan of de gebeurtenis geldt voor *Eerstelijns*, *Tweedelijns* of beide.
6. Stel de **Voorwaarden** in. Zonder voorwaarden gaat de gebeurtenis altijd af.
7. Klik op **Opslaan**. Daarna koppel je bij **Dan deze e-mails versturen** de mails met **Koppelen**.

## Soorten gebeurtenissen bij meldingen

| Soort | Gaat af als |
| --- | --- |
| Aanmaken melding | Een melding wordt aangemaakt: door een behandelaar, via de selfserviceportal of via de mailimport. |
| Wijzigen melding | Een bestaande melding wordt opgeslagen. Ook een reactie van de aanmelder via de selfserviceportal of per mail telt mee. |
| Escaleren naar tweede lijn | Een eerstelijns melding wordt tweedelijns. |
| Gereedmelden | Een melding wordt gereed. Ook een nieuwe melding die meteen gereed is, bijvoorbeeld een telefonisch opgeloste vraag. |
| Afmelden | Een melding wordt afgemeld, ook als hij meteen afgemeld wordt aangemaakt. |
| Heropenen | Gereed of Afgemeld wordt weer uitgezet. |
| Kaartdatum | Een aantal dagen na (of voor) een datum op de melding. Zie hieronder. |

## Voorwaarden

Kies bovenaan bij **Gebeurtenis treedt op als** of *Alle voorwaarden van toepassing zijn (EN)* of *Eén van de voorwaarden van toepassing is (OF)*. Klik op **Voorwaarde toevoegen** en kies per regel een kenmerk, een vergelijking en eventueel een waarde.

Kenmerken bij meldingen: Status, Prioriteit, Urgentie, Impact, Soort melding, Soort binnenkomst, Categorie, Behandelaarsgroep, Behandelaar, Gereed, Afgemeld, Major melding, Gekoppeld aan major melding en Lijn. Bij Gereed, Afgemeld en de major-kenmerken kies je *Waar* of *Niet waar*. Bij Categorie kies je een hoofdcategorie. Bij Behandelaar gebruik je *is gewijzigd*, *is ingevuld* of *is leeg*.

| Vergelijking | Betekenis |
| --- | --- |
| is gelijk aan | Het veld heeft na opslaan deze waarde, ongeacht of het net is gewijzigd. |
| is niet gelijk aan | Het veld heeft na opslaan een andere waarde. |
| is gewijzigd | Het veld is bij deze wijziging veranderd. Geldt niet bij het aanmaken van een melding. |
| is gewijzigd naar | Het veld is bij deze wijziging veranderd naar deze waarde. Bij het aanmaken: de nieuwe melding heeft deze waarde. Voorbeeld: *Status is gewijzigd naar Wacht op klant* mailt één keer, op het moment dat de status zo wordt, en niet bij elke volgende wijziging. |
| is niet gewijzigd naar | De tegenhanger: geldt altijd, behalve als het veld nu naar deze waarde gaat. Handig om dubbele mails te voorkomen: een algemene mail *Melding bijgewerkt* met *Status is niet gewijzigd naar Gereed* gaat niet mee als er al een gereedmelding uitgaat. |
| is ingevuld | Het veld heeft een waarde. |
| is leeg | Het veld heeft geen waarde. |

Een reactie van de aanmelder via de selfserviceportal of per mail telt als *Wijzigen melding* waarbij geen velden veranderen. Voorwaarden met *is gewijzigd* of *is gewijzigd naar* gaan dan niet af; voorwaarden met *is gelijk aan* wel.

## Kaartdatum: een aantal dagen na een datum

Kies je bij **Soort** *Kaartdatum*, dan vul je een aantal dagen in en kies je de datum: **Aanmelddatum**, **Streefdatum**, **Gereed** of **Afgemeld**. Voorbeelden:

- *7 dagen na Gereed* – een feedbackverzoek of een herinnering.
- *\-1 dagen na Streefdatum* – een negatief getal betekent ervoor: één dag vóór de streefdatum.

Goed om te weten:

- TicketFox kijkt elke vijf minuten welke meldingen aan de beurt zijn. Een kaartdatum-gebeurtenis gaat per melding maar één keer af.
- Hij werkt niet met terugwerkende kracht. Meldingen die al aan de beurt waren voordat je de gebeurtenis aanmaakte of opsloeg, worden overgeslagen.
- Is de datum leeg, bijvoorbeeld omdat de melding is heropend en Gereed weer leeg is, dan gaat de gebeurtenis niet af. Wordt de melding later opnieuw gereed en is de gebeurtenis voor die melding nog niet afgegaan, dan telt de nieuwe datum.
- Op dat moment verandert er niets aan de melding. Gebruik daarom voorwaarden als *is gelijk aan*, *is niet gelijk aan*, *is ingevuld* of *is leeg*.
- Er is dan geen behandelaar bij betrokken. De mail gaat zoals bij de koppeling is ingesteld onder *Automatisch*.

## Gebeurtenissen bij assets

Kies bij **Geldt voor** *Asset* om te mailen bij **Aanmaken asset**, **Wijzigen asset**, **Toewijzen asset (aan persoon, vestiging of organisatie)**, **Toewijzing asset verwijderd** of **Overeenkomst klaar om te ondertekenen (Contractbeheer)**. Als voorwaarden kun je *Middelsoort*, *Operationeel* en *Toegewezen aan (soort)* gebruiken. In de e-mailactie gebruik je dan asset-velden zoals \[Asset\_ID\] en \[E-mail\_persoon\]. Een verstuurde mail staat op de assetkaart onder **Geschiedenis**.

## Mails koppelen

- Klik bij **Dan deze e-mails versturen** op **Koppelen** en kies een of meer e-mailacties.
- Sleep de regels om de volgorde te bepalen waarin de mails worden verstuurd.
- Met **Instellen** kies je per mail hoe hij gaat en of er een extra voorwaarde geldt. Zie *Instellen hoe een automatische mail gaat: tabblad, eerst vragen, direct of niet*.
- Met **Ontkoppelen** (het pictogram achter de regel) haal je een mail van de gebeurtenis af. De e-mailactie en de gebeurtenis blijven bestaan.

Je kunt ook vanaf de kaart van een e-mailactie koppelen, op het tabblad **Gebeurtenissen**.

## Zie ook

- [Actiebeheer: automatisch e-mailen bij meldingen en assets](/nl/automations/how-automations-work)
- [E-mailacties maken: mailsjablonen met velden](/nl/automations/email-actions)
- [Instellen hoe een automatische mail gaat: tabblad, eerst vragen, direct of niet](/nl/automations/sending-mode)
- [Meldingsbevestiging en gereedmelding naar de aanmelder instellen](/nl/automations/confirmation-and-resolution-mail)
- [Klanttevredenheid: aanmelders om feedback vragen met sterren](/nl/automations/satisfaction)
