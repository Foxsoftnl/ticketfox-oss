---
title: "Nieuwe behandelaar toevoegen en uitnodigen"
description: "Een collega toegang geven tot het behandelaarsdeel: behandelaarskaart aanmaken, taken en groepen kiezen en de uitnodiging versturen waarmee de collega zelf een wachtwoord instelt."
source: "KI 000034"
---

# Nieuwe behandelaar toevoegen en uitnodigen

Een behandelaar is iemand die in het behandelaarsdeel van TicketFox werkt: meldingen oppakken, wijzigingen uitvoeren of kennisitems beheren. In TicketFox is een behandelaar altijd gekoppeld aan een **persoon**. De persoonskaart bevat de gegevens (naam, e-mail, afdeling) en de inloggegevens, de behandelaarskaart regelt de toegang, taken en groepen. Wat iemand mag, komt uit de rechtengroepen.

## Voordat je begint

- Je hebt het recht *Aanmaken* op **Behandelaars** nodig (onderdeel Beheer in de rechtengroep).
- De collega moet als persoon bestaan, met een e-mailadres. Bestaat de persoon nog niet, maak die dan eerst aan.
- Weet welke behandelaarsgroep(en) de collega krijgt. Daar komen de meeste rechten vandaan.

## Stap 1: behandelaarskaart aanmaken

1. Open de persoonskaart en kies rechtsboven **Aanmaken → Behandelaarskaart**. Of ga via Hoofdmenu → **Nieuw ▸ Beheer → Behandelaar** en kies de persoon bij **Gekoppeld persoon**.
2. De behandelaar logt in met de gegevens van de persoonskaart. De inlognaam staat daar in het blok **Inloggen**. Is die leeg, dan is het e-mailadres van de persoon de inlognaam; het personeelsnummer werkt ook.
3. Laat **Heeft toegang** aan (standaard aan). Zonder dit vinkje kan de behandelaar niet inloggen.
4. Kies bij **Taken** wat de collega doet. Standaard staan *Eerstelijns meldingbehandelaar* en *Tweedelijns meldingbehandelaar* aan. Andere taken zijn onder meer *Wijzigingsbehandelaar*, *Beheerder kennisbank*, *Installateur*, *Externe helpdeskpartij* en *Accountmanager*. Taken bepalen in welke keuzelijsten de behandelaar verschijnt.
5. Klik op **Opslaan**.

## Stap 2: groepen koppelen

Na opslaan verschijnen de tabbladen op de behandelaarskaart. Gebruik daar de knop **Koppelen**:

- **Behandelaarsgroepen** – de teams waar de collega in zit. De rechtengroepen van die teams gelden ook voor de collega.
- **Rechtengroepen** – rechten die je rechtstreeks aan deze persoon geeft, los van een team. Gebruik dit alleen voor uitzonderingen.
- **Rechtengroepen via behandelaarsgroepen** – alleen ter controle: welke rechtengroepen via de teams meekomen.
- **Rechten** – de optelsom van alles. Hier zie je wat de behandelaar uiteindelijk mag.

## Stap 3: uitnodiging versturen

Direct na het opslaan van een nieuwe behandelaar opent het tabblad **Uitnodiging versturen**. TicketFox verstuurt nooit vanzelf een uitnodiging; jij beslist wanneer.

1. Controleer de ontvanger bij **Naar** en eventueel het onderwerp.
2. Pas de tekst aan als je wilt, bijvoorbeeld met een persoonlijke welkomstzin. Laat `[Link]` staan: dat wordt bij versturen de knop *Wachtwoord instellen*.
3. Klik op **Verzenden** (of Ctrl+Enter).

De collega krijgt een mail met de inlognaam, het adres van jullie omgeving en een persoonlijke link om een wachtwoord in te stellen. De link is **60 minuten** geldig.

## Tips

- Gebruikt jullie omgeving single sign-on met de instelling *Alleen via SSO* voor behandelaars, dan is een uitnodiging niet nodig. De collega logt in met het eigen werkaccount; TicketFox koppelt op e-mailadres.
- Is de link verlopen? Kies op de behandelaarskaart **Meer → E-mail versturen → Resetlink**, of klik op de persoonskaart in het blok **Inloggen** op de sleutelknop en kies **Resetlink mailen**. Daarvoor heb je het recht *Wachtwoorden van behandelaars instellen / resetten* nodig. In dat venster kun je ook direct een eenmalig wachtwoord instellen; de collega kiest dan bij de eerste keer inloggen een eigen wachtwoord.
- Het wachtwoord van een SaaS Admin kan alleen door een andere SaaS Admin gewijzigd worden.
- Gegevens als naam, telefoon en afdeling kun je ook op de behandelaarskaart aanpassen; ze worden op de persoonskaart opgeslagen.
- Collega uit dienst? Archiveer de behandelaarskaart of zet **Heeft toegang** uit. Jezelf archiveren kan niet, en er moet altijd minstens één actieve SaaS Admin overblijven.

## Veelvoorkomende problemen

- **"Deze persoon heeft nog geen e-mailadres. …"** – zet eerst een e-mailadres op de persoonskaart. Daarmee logt de behandelaar in en krijgt hij de uitnodiging.
- **"Het e-mailadres van deze persoon wordt al gebruikt door een andere behandelaar."** – controleer of de collega al een (gearchiveerde) behandelaarskaart heeft.
- **"Deze inlognaam is al in gebruik."** (op de persoonskaart) – een andere persoon heeft al deze inlognaam. Kies een andere of laat het veld leeg.
- **De collega ziet na inloggen bijna niets** – er hangt nog geen behandelaarsgroep of rechtengroep aan. Controleer het tabblad **Rechten**.
- **"Deze behandelaar kan niet inloggen."** bij het versturen van een uitnodiging – *Heeft toegang* staat uit of de kaart is gearchiveerd.

## Zie ook

- [Personen, organisaties en vestigingen aanmaken](/nl/people/people-organisations-sites)
- [Behandelaarsgroepen en automatisch toewijzen](/nl/people/operator-groups)
- [Rechtengroepen: bepalen wie wat mag](/nl/people/permission-groups)
- [Single sign-on (SSO) met Microsoft Entra ID instellen](/nl/security/sso-microsoft-entra)
- [Account geblokkeerd of wachtwoord vergeten](/nl/security/account-locked)
- [Eenmalig wachtwoord instellen voor een behandelaar of persoon](/nl/security/one-time-password)
