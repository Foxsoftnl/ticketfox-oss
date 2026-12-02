---
title: "Installatie (zelf hosten)"
description: "TicketFox installeren op je eigen Linux-server met het installatiescript, en daarna in de browser je organisatie inrichten of een bestaande omgeving importeren."
---

# Installatie (zelf hosten)

TicketFox draait op je eigen server als een set Docker-containers. Eén opdracht installeert alles: Docker, de containers, de database en, als je wilt, een webserver met HTTPS. Daarna rond je de inrichting af in je browser.

## Voordat je begint

- Een Linux-server waarop je root- of sudo-rechten hebt. Op Debian en Ubuntu installeert het script Docker voor je. Op andere distributies installeer je eerst zelf Docker en de Docker Compose-plugin.
- Als richtlijn: 2 CPU-kernen en 4 GB werkgeheugen voor een gemiddelde servicedesk.
- Een domeinnaam die naar de server wijst, bijvoorbeeld `servicedesk.voorbeeld.nl`. Wil je het alleen uitproberen? Je kunt ook zonder domein installeren, zie hieronder.
- Niet verplicht, wel aan te raden: de gegevens van een SMTP-mailserver voor uitgaande mail.

## Het installatiescript uitvoeren

Log in op de server en voer uit:

```bash
curl -fsSL https://get.ticketfox.cloud | sudo bash
```

Het script vraagt eerst de taal van het script (English of Nederlands), en daarna hoe TicketFox bereikbaar wordt:

1. **Een webserver installeren met automatisch HTTPS** (aanbevolen). Caddy vraagt het Let's Encrypt-certificaat zelf aan en verlengt het. Poort 80 en 443 moeten vanaf internet bereikbaar zijn en het domein moet naar deze server wijzen. Wijst het domein nog niet naar de server, dan waarschuwt het script; TicketFox blijft het proberen tot het wel zo is.
2. **Ik heb al een reverse proxy** (Nginx, Nginx Proxy Manager, Traefik, Cloudflare Tunnel enzovoort). TicketFox luistert op poort 8080, 8081 en 9090 (zie de tabel hieronder). Het script toont een voorbeeldconfiguratie voor Nginx, met de WebSocket-headers voor live bijwerken, en bewaart die als `/opt/ticketfox/nginx-example.conf`. Welke proxy je ook gebruikt: geef de `Host`-header en `X-Forwarded-Proto` door.
3. **Nog geen domein** – testen op je eigen netwerk via `http://<ip-adres>:8080`, zonder HTTPS. Gebruik dit alleen om TicketFox uit te proberen; voor echt gebruik installeer je opnieuw met een domeinnaam.

Bij keuze 1 of 2 vraagt het script daarna het **adres**: de domeinnaam zonder `https://`, bijvoorbeeld `servicedesk.voorbeeld.nl`.

Daarna:

- installeert het script TicketFox in `/opt/ticketfox`;
- maakt het het instellingenbestand `.env` met alle sleutels en wachtwoorden;
- start het de containers: de app, de wachtrij, de planner, Reverb (live bijwerken), PostgreSQL, Redis, het update-hulpje en, bij keuze 1, Caddy;
- zet het de database klaar.

Aan het eind toont het script:

- de eenmalige **setupcode**, in de vorm `ABCD-1234`;
- de adressen van TicketFox, de acceptatieomgeving en de beheerpagina;
- het **wachtwoord van de beheerpagina** en het **back-upwachtwoord**.

Bewaar beide wachtwoorden meteen op een veilige plek. Het back-upwachtwoord heb je nodig om een back-up terug te zetten; zonder kan een back-up niet worden gelezen.

## Adressen en poorten

| | Met de ingebouwde HTTPS (keuze 1) | Eigen proxy of test (keuze 2 en 3) |
| --- | --- | --- |
| TicketFox (productie) | `https://<domein>` | `http://<server>:8080` |
| Acceptatieomgeving | `https://<domein>:8443` | `http://<server>:8081` |
| Beheerpagina | `https://<domein>:9443` | `http://<server>:9090` |

Met een eigen proxy laat je je productieadres naar poort 8080 wijzen. Maak de acceptatieomgeving en de beheerpagina alleen van buitenaf bereikbaar als je ze daar nodig hebt; de beheerpagina is bedoeld voor de beheerder van de server.

### Installeren zonder vragen

Voor een geautomatiseerde installatie geef je de antwoorden mee als omgevingsvariabelen:

```bash
curl -fsSL https://get.ticketfox.cloud | sudo TICKETFOX_YES=1 TICKETFOX_HOST=servicedesk.voorbeeld.nl TICKETFOX_HTTPS=auto TICKETFOX_LANG=nl bash
```

| Variabele | Betekenis |
| --- | --- |
| `TICKETFOX_YES=1` | Geen vragen stellen. |
| `TICKETFOX_HOST` | De domeinnaam. |
| `TICKETFOX_HTTPS` | `auto` (webserver met Let's Encrypt), `proxy` (eigen proxy) of `none` (testen zonder domein). |
| `TICKETFOX_LANG` | `en` of `nl`, de taal van het script. |
| `TICKETFOX_TAG` | De versie die je installeert. Standaard de nieuwste versie. |
| `TICKETFOX_DIR` | De installatiemap. Standaard `/opt/ticketfox`. |

## De inrichting afronden in de browser

1. Open het adres dat het script toonde, met `/setup` erachter, bijvoorbeeld `https://servicedesk.voorbeeld.nl/setup`. Je ziet **TicketFox inrichten**.
2. Vul de **Setupcode** van het script in en klik op **Doorgaan**.
3. Kies bij **Hoe wil je beginnen?** een van de twee mogelijkheden hieronder.

### Nieuw beginnen

Kies **Nieuw beginnen** voor een nieuwe, lege omgeving en vul in:

- **Naam van de organisatie**.
- **Hoofdtaal** – de taal voor iedereen die zelf niets kiest, en voor de standaardlijsten van de nieuwe omgeving. Zie [Talen](/nl/administration/languages).
- **Wie gebruikt TicketFox?** – *Intern (medewerkers)*, *Dienstverlener (klanten)* of *Hybride (beide)*.
- **Jouw beheerdersaccount** – voornaam, achternaam, e-mailadres en twee keer een wachtwoord van minimaal 12 tekens.
- **Uitgaande mail** – vink **Nu een mailserver instellen (SMTP)** aan om de **Server**, **Poort**, **Beveiliging** (STARTTLS of SSL/TLS), **Gebruikersnaam**, **Wachtwoord** en het **Afzenderadres** in te vullen. Dit kan ook later.

Rond af. TicketFox maakt de omgeving aan en je logt in met je beheerdersaccount. Ga daarna verder met de [checklist voor een nieuwe omgeving](/nl/getting-started/new-environment-checklist).

### Een export importeren

Kies **Een export importeren** om verder te gaan met een omgeving die je elders hebt geëxporteerd, bijvoorbeeld op ticketfox.cloud of op een andere server. Zie [Een omgeving exporteren en importeren](/nl/administration/export-import-environment).

1. Kies bij **Bestand (.tfx)** het exportbestand. Hier kun je tot 45 MB uploaden.
2. Vul het **Wachtwoord van de export** in.
3. Klik op **Importeren**.

Is het bestand groter dan 45 MB? Kopieer het naar de server en importeer het vanaf de opdrachtregel:

```bash
cd /opt/ticketfox
docker compose exec app php artisan ticketfox:import <bestand> main
```

Na de inrichting verdwijnt de setupwizard en kom je direct op het inlogscherm.

## Waar staat alles?

| Locatie | Inhoud |
| --- | --- |
| `/opt/ticketfox/.env` | Instellingen, sleutels en wachtwoorden van de installatie, waaronder `TICKETFOX_MANAGER_PASSWORD` (beheerpagina) en `TICKETFOX_BACKUP_PASSWORD`. Bewaar een kopie op een veilige plek. |
| `/opt/ticketfox/storage/` | Bijlagen en andere bestanden. |
| `/opt/ticketfox/storage/backups/` | Back-ups die de beheerpagina maakt. |
| `/opt/ticketfox/pgsql/` | De PostgreSQL-database. |

## Goed om te weten

- Updates, back-ups en de acceptatieomgeving beheer je op de [beheerpagina](/nl/self-hosting/management-page).
- Zonder mailserver kan TicketFox geen mail versturen: geen meldingsbevestigingen, notificaties of links om een wachtwoord te herstellen. Stel dit later in via **Instellingen → Functionele instellingen → E-mailinstellingen**, met een eigen SMTP-server of een Microsoft 365-mailbox. Zie [Hoe verstuurt TicketFox e-mail?](/nl/email/how-email-works).
- "Powered by Foxsoft TicketFox" en het TicketFox-logo staan op het inlogscherm, onder in de selfserviceportal en bij Over TicketFox. De licentie (AGPL-3.0-only met aanvullende voorwaarden) schrijft voor dat ze zichtbaar blijven.

## Zie ook

- [Beheerpagina](/nl/self-hosting/management-page)
- [Bijwerken](/nl/self-hosting/updating)
- [Een omgeving exporteren en importeren](/nl/administration/export-import-environment)
- [Checklist: een nieuwe TicketFox-omgeving inrichten](/nl/getting-started/new-environment-checklist)
