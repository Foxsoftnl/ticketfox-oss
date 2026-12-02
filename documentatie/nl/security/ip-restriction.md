---
title: "Toegang tot TicketFox beperken tot jullie netwerk (IP-beperking)"
description: "Jullie omgeving alleen bereikbaar maken vanaf vaste IP-adressen, zoals kantoor en VPN. Dat kan voor de hele omgeving of alleen voor het behandelaarsdeel, en wordt geregeld door wie de installatie host."
source: "KI 000021"
---

# Toegang tot TicketFox beperken tot jullie netwerk (IP-beperking)

Wil je dat TicketFox alleen bereikbaar is vanaf het netwerk van jullie organisatie? Dan kan de toegang worden beperkt tot vaste IP-adressen of netwerken, bijvoorbeeld het kantoor en de VPN. Wie van buiten die adressen komt, krijgt geen inlogscherm te zien. Dit is een extra beveiligingslaag bovenop wachtwoorden, tweestapsverificatie en SSO.

De IP-beperking is geen instelling in de omgeving zelf. Je kunt dit dus niet bij de instellingen van jullie omgeving wijzigen:

- **ticketfox.cloud** – de hosting regelt dit op verzoek.
- **Eigen installatie** – de serverbeheerder stelt het in, in de reverse proxy of firewall van de server. Zie [Installatie (zelf hosten)](/nl/self-hosting/installation) voor de poorten die TicketFox gebruikt.

## Voordat je begint

- Zoek de publieke IP-adressen op waarmee jullie internet op gaan. Vraag dit na bij jullie netwerkbeheerder of provider. Een intern adres zoals `192.168.x.x` of `10.x.x.x` werkt niet.
- Weet welke locaties erbij horen: kantoren, VPN, eventueel een vaste thuiswerkplek.
- Bepaal welke variant je wilt (zie hieronder).

## Mogelijkheden

- **Hele omgeving** – behandelaars én selfserviceportal zijn alleen bereikbaar vanaf de opgegeven adressen.
- **Alleen behandelaars (selfserviceportaal overal bereikbaar)** – het behandelaarsdeel is alleen bereikbaar vanaf jullie netwerk. Aanmelders kunnen het portaal overal gebruiken, bijvoorbeeld thuis.

Je kunt losse adressen opgeven (bijvoorbeeld `203.0.113.10`) en hele reeksen in CIDR-notatie (bijvoorbeeld `203.0.113.0/24`). IPv4 en IPv6 worden allebei ondersteund. Zonder adressen is de omgeving overal bereikbaar.

## Aanvragen

1. Gebruik je ticketfox.cloud, neem dan contact op met de support van ticketfox.cloud. Heb je een eigen installatie, neem dan contact op met de beheerder van jullie TicketFox-installatie.
2. Geef de IP-adressen of reeksen door, met per adres een korte omschrijving (bijvoorbeeld "Kantoor Groningen" of "VPN").
3. Geef aan welke variant je wilt: hele omgeving of alleen behandelaars.
4. Test na het instellen vanaf een adres binnen en buiten jullie netwerk.

Wijzigingen, zoals een nieuw kantoor of een ander VPN-adres, vraag je op dezelfde manier aan.

## Goed om te weten

- Wie van buiten komt, ziet: *"Deze omgeving is alleen bereikbaar vanaf het netwerk van de organisatie. Jouw IP-adres: …"*. Gaat het om een legitieme locatie, geef dat adres dan door.
- Thuiswerkers zonder VPN kunnen bij *Hele omgeving* niet meer bij TicketFox, ook niet bij het portaal. Bij *Alleen behandelaars* geldt dat alleen voor het behandelaarsdeel.
- Bij *Alleen behandelaars* gebruiken aanmelders buiten het netwerk het adres van het portaal (eindigend op `/portaal`). Het algemene inlogscherm hoort bij het behandelaarsdeel en is van buiten niet bereikbaar.
- Links in e-mails naar het behandelaarsdeel, bijvoorbeeld naar een melding, werken alleen vanaf jullie netwerk.
- Hebben jullie een acceptatieomgeving? Die neemt bij het verversen de lijst van productie over.

## Veelvoorkomende problemen

- **Iedereen op kantoor is buitengesloten** – Het publieke IP-adres van het kantoor is veranderd, bijvoorbeeld na een wisseling van provider. Kijk welk adres in de melding staat en geef dat door.
- **Het werkt op kantoor wel en via VPN niet** – De VPN gebruikt een ander publiek adres dan het kantoor, of laat internetverkeer buiten de VPN om lopen (split tunneling). Geef ook het VPN-adres door, of laat jullie netwerkbeheerder het verkeer naar TicketFox via de VPN laten lopen.

## Zie ook

- [Inloginstellingen: wachtwoordbeleid, tweestapsverificatie en automatisch uitloggen](/nl/security/login-settings)
- [Acceptatieomgeving: testen zonder productie te raken](/nl/administration/acceptance-environment)
- [Installatie (zelf hosten)](/nl/self-hosting/installation)
