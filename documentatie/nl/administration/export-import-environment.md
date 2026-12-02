---
title: "Een omgeving exporteren en importeren"
description: "Een complete TicketFox-omgeving, met alle gegevens, bestanden en instellingen, verhuizen tussen ticketfox.cloud en een eigen server, of tussen twee servers."
---

# Een omgeving exporteren en importeren

Met een omgevingsexport neem je je complete TicketFox-omgeving mee: de database met alle meldingen, wijzigingen, assets, personen en instellingen, en alle bijlagen en andere bestanden. Je gebruikt hem om van ticketfox.cloud naar je eigen server te gaan, van je eigen server naar ticketfox.cloud, of van de ene server naar de andere.

De export is één versleuteld bestand met de extensie `.tfx`. Zonder het wachtwoord dat je kiest, kan niemand hem lezen.

Dit is iets anders dan [inrichting overzetten](/nl/administration/transfer-configuration): daarmee kopieer je alleen instellingen, zoals opzoeklijsten en middelsoorten, naar een andere omgeving.

## Voordat je begint

- Je hebt in je rechtengroep het recht **Omgeving exporteren** nodig.
- Kies een sterk wachtwoord van minimaal 12 tekens en bewaar het goed. Zonder wachtwoord kun je de export niet importeren.

## Een export maken

1. Open het hoofdmenu en kies **Instellingen**.
2. Ga naar **Functionele instellingen → Omgeving exporteren**.
3. Vul een **Wachtwoord** in en herhaal het bij **Herhaal het wachtwoord**.
4. Klik op **Export maken**.

De export wordt op de achtergrond gemaakt. Hij staat in de lijst onder **Exports**, eerst met de status *Wordt gemaakt…* en daarna *Klaar*. Bij een grote omgeving kan dat even duren; je kunt intussen gewoon doorwerken.

5. Klik op **Downloaden** om het `.tfx`-bestand op te slaan.

Exports worden na 7 dagen automatisch verwijderd. Wie een export heeft gestart en gedownload, staat in de [auditlog](/nl/administration/audit-log).

Bij een zelf gehoste installatie kan de beheerder van de server ook vanaf de opdrachtregel een export maken:

```bash
docker compose exec app php artisan ticketfox:export <omgeving> <bestand>
```

## Een export importeren

- **In een nieuwe, zelf gehoste installatie** – kies **Een export importeren** in de setupwizard. Zie [Installatie (zelf hosten)](/nl/self-hosting/installation).
- **Vanaf de opdrachtregel** – kopieer het bestand naar de server en voer uit:

  ```bash
  docker compose exec app php artisan ticketfox:import <bestand> <naam>
  ```

- **Naar ticketfox.cloud** – stuur het exportbestand naar Foxsoft en geef het wachtwoord apart door. De omgeving wordt dan op ticketfox.cloud voor je geïmporteerd.

Een export die met een nieuwere versie van TicketFox is gemaakt, kun je niet importeren in een oudere installatie. Werk de server eerst bij, zie [Bijwerken](/nl/self-hosting/updating).

## Na het importeren

De geïmporteerde omgeving is een kopie van het origineel, met een paar bewuste verschillen:

- **De mailimport staat uit**, zodat dezelfde mail niet op twee plekken binnenkomt. Zet hem weer aan bij **Modules → Meldingenbeheer → Mailimport (mailboxen)** zodra de oude omgeving geen mail meer ophaalt.
- **Passkeys zijn verwijderd** als de omgeving nu een ander adres heeft. Een passkey werkt alleen op het adres waar hij is aangemaakt. Gebruikers loggen in met hun wachtwoord en kunnen een nieuwe passkey toevoegen.
- **Iedereen is uitgelogd**; bestaande sessies gaan niet mee.
- **Gevoelige instellingen**, zoals wachtwoorden van mailboxen, tweestapsverificatie en geheimen voor single sign-on, worden automatisch omgezet naar de sleutel van de nieuwe server. Je hoeft ze niet opnieuw in te vullen.

## Goed om te weten

- Verhuis op een rustig moment. Wat na de export in de oude omgeving verandert, zit niet in de nieuwe.
- Laat de DNS van je adres naar de nieuwe server wijzen zodra je de geïmporteerde omgeving hebt gecontroleerd.
- De export bevat persoonsgegevens. Bewaar hem veilig en verwijder hem als de verhuizing klaar is.

## Zie ook

- [Installatie (zelf hosten)](/nl/self-hosting/installation)
- [Inrichting overzetten naar een andere omgeving (exporteren en importeren)](/nl/administration/transfer-configuration)
- [Mailimport: van binnenkomende mail automatisch een melding maken](/nl/email/mail-import)
