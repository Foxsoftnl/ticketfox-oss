---
title: "Account geblokkeerd of wachtwoord vergeten"
description: "Wat je doet als een behandelaar of aanmelder niet meer kan inloggen: een tijdelijke blokkade opheffen, een nieuw wachtwoord of een inloglink versturen en veelvoorkomende oorzaken oplossen."
source: "KI 000020"
---

# Account geblokkeerd of wachtwoord vergeten

Kan iemand niet inloggen, dan is er meestal één van deze oorzaken: het account is tijdelijk geblokkeerd na te veel foute pogingen, het wachtwoord is vergeten, de toegang staat uit, of bij single sign-on komt het e-mailadres niet overeen. Hieronder staat per situatie wat je kunt doen.

## Voordat je begint

- Inlogpogingen resetten op een behandelaarskaart: recht *Behandelaars* (schrijven). Op een persoonskaart: recht *Personen* (schrijven).
- Wachtwoord van een behandelaar instellen of een resetlink sturen: recht *Wachtwoorden van behandelaars instellen / resetten*.
- Portaalwachtwoord of inloglink van een persoon: recht *Personen* (schrijven).

## Account tijdelijk geblokkeerd

Na te veel foute pogingen (standaard 5) is een account een paar minuten geblokkeerd (standaard 3). De gebruiker ziet: *"Te veel mislukte inlogpogingen. Probeer het over … minuten opnieuw, of vraag de servicedesk om je inlogpogingen te resetten."* De blokkade geldt voor behandelaarsdeel én portaal, en voor alle inlognamen van het account (e-mailadres, personeelsnummer, portaalinlognaam).

1. Wachten lost het vanzelf op.
2. Direct deblokkeren: open de behandelaars- of persoonskaart en kies **Meer → Inlogpogingen resetten**. Is het account geblokkeerd, dan staat erachter hoe lang nog, bijvoorbeeld *(geblokkeerd, nog 2 min)*.

Het aantal pogingen en de duur stel je in bij de [inloginstellingen](/nl/security/login-settings).

## Behandelaar is zijn wachtwoord vergeten

- Zelf: op het inlogscherm voor behandelaars via **Wachtwoord vergeten?**. Deze link staat er alleen als *"Wachtwoord vergeten" voor behandelaars* aan staat en de behandelaar niet alleen via SSO inlogt.
- Door een beheerder: een behandelaar logt in met de gegevens van zijn persoonskaart. Open dus de persoonskaart en klik in het blok **Inloggen** op de sleutelknop naast **Inlognaam**. In het venster **Wachtwoord** kun je:
    - een **Nieuw wachtwoord** invullen of **Sterk wachtwoord genereren** en op **Instellen** klikken. Met het vinkje *Eenmalig wachtwoord* kiest de behandelaar bij de eerste keer inloggen zelf een nieuw wachtwoord. Geef het wachtwoord veilig door. De behandelaar is daarna op andere apparaten niet meer automatisch ingelogd.
    - op **Resetlink mailen** klikken. De mail opent eerst als tabblad, zodat je hem kunt aanpassen. De behandelaar kiest dan zelf een nieuw wachtwoord.
- Het wachtwoordbeleid uit de inloginstellingen geldt ook voor wachtwoorden die een beheerder instelt.

## Behandelaar kan geen tweestapscode invoeren

Is de telefoon met de authenticator-app kwijt, dan kan de behandelaar op het scherm voor de tweestapscode kiezen voor inloggen met een herstelcode. Elke herstelcode werkt één keer. Daarna stelt hij tweestapsverificatie opnieuw in bij zijn eigen account.

Heeft hij ook geen herstelcodes meer, dan kan een beheerder de tweestapsverificatie resetten:

1. Open de behandelaarskaart en klik op **Meer**.
2. Kies **Tweestapsverificatie resetten**. Deze optie staat er alleen als de behandelaar tweestapsverificatie aan heeft.
3. De behandelaar logt daarna in met alleen zijn wachtwoord. Is tweestapsverificatie verplicht, dan wordt hij meteen gevraagd het opnieuw in te stellen.

Hiervoor heb je het recht **Wachtwoorden van behandelaars instellen / resetten** nodig. De tweestapsverificatie van een SaaS Admin kan alleen een andere SaaS Admin resetten. Elke reset staat in de auditlog.

## Aanmelder kan niet in het portaal

1. Open de persoonskaart en kijk in het blok **Selfserviceportaal** of **Toegang** aan staat. Bij de instelling *Iedere persoon met een e-mailadres of portaalwachtwoord* is dat niet nodig, maar dan moet er wel een e-mailadres of portaalwachtwoord zijn.
2. Controleer of het e-mailadres klopt. Gearchiveerde personen kunnen nooit inloggen.
3. Klik in het blok **Inloggen** op de sleutelknop naast **Inlognaam**. Je kunt een **Portaalwachtwoord** instellen (eventueel als eenmalig wachtwoord), het weghalen, of met **Inloglink mailen** een inloglink sturen. Een inloglink werkt 20 minuten en maar één keer.
4. De aanmelder kan ook zelf op het inlogscherm van het portaal kiezen voor *Geen wachtwoord of vergeten? Stuur mij een inloglink* (als inloggen met een inloglink aan staat).

Is een persoon gekoppeld aan een behandelaar, dan is het één account. De sleutelknop opent dan het venster **Wachtwoord** van de behandelaar: dat wachtwoord geldt ook voor het portaal.

## Single sign-on lukt niet

- **"Er is geen behandelaar met e-mailadres … die mag inloggen."** – Het e-mailadres bij Microsoft (of een andere provider) wijkt af van het adres in TicketFox, de behandelaar is gearchiveerd of *Heeft toegang* staat uit. Pas het e-mailadres aan of zet de toegang aan.
- **"Je hebt (nog) geen toegang tot de selfserviceportal met …"** – Er is geen actieve persoon met dit e-mailadres, of de persoon heeft geen portaaltoegang.
- **"Inloggen gaat via …"** – Behandelaars loggen alleen via SSO in. Alleen beheerders kunnen dan nog met een wachtwoord inloggen via *Noodtoegang voor beheerders*, als die aan staat.

## Zie ook

- [Inloginstellingen: wachtwoordbeleid, tweestapsverificatie en automatisch uitloggen](/nl/security/login-settings)
- [Je eigen account: wachtwoord, tweestapsverificatie, passkey en weergave](/nl/getting-started/your-account)
- [Eenmalig wachtwoord instellen voor een behandelaar of persoon](/nl/security/one-time-password)
- [Aanmelders toegang geven tot de selfserviceportal](/nl/self-service-portal/access-for-requesters)
- [Nieuwe behandelaar toevoegen en uitnodigen](/nl/people/add-operator)
- [Single sign-on (SSO) met Microsoft Entra ID instellen](/nl/security/sso-microsoft-entra)
