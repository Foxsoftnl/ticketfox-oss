---
title: "Restrict access to TicketFox to your network (IP restriction)"
description: "Make your environment reachable only from fixed IP addresses, such as your office and VPN. This can apply to the whole environment or only to the operator side, and is arranged by whoever hosts the installation."
source: "KI 000021"
---

# Restrict access to TicketFox to your network (IP restriction)

Do you want TicketFox to be reachable only from your organisation's network? Then access can be restricted to fixed IP addresses or networks, for example your office and VPN. Anyone coming from outside those addresses doesn't get to see a login screen. This is an extra layer of security on top of passwords, two-step verification and SSO.

The IP restriction is not a setting inside the environment itself, so you can't change it in your environment's settings:

- **ticketfox.cloud** – this is arranged on request.
- **Self-hosted** – the server administrator sets it up in the reverse proxy or firewall of the server. See [Installation (self-hosted)](/self-hosting/installation) for the ports TicketFox uses.

## Before you start

- Look up the public IP addresses your organisation uses to access the internet. Ask your network administrator or provider. An internal address such as `192.168.x.x` or `10.x.x.x` won't work.
- Know which locations are involved: offices, VPN, possibly a fixed home workplace.
- Decide which option you want (see below).

## Options

- **Entire environment** – both the operator side and the self-service portal are only reachable from the specified addresses.
- **Operators only (self-service portal reachable everywhere)** – the operator side is only reachable from your network. Requesters can use the portal anywhere, for example at home.

You can specify single addresses (for example `203.0.113.10`) and whole ranges in CIDR notation (for example `203.0.113.0/24`). Both IPv4 and IPv6 are supported. Without addresses, the environment is reachable from anywhere.

## Requesting it

1. If you use ticketfox.cloud, contact ticketfox.cloud support. If you have your own installation, contact whoever manages your TicketFox installation.
2. Provide the IP addresses or ranges, with a short description for each (for example "Head office" or "VPN").
3. State which option you want: entire environment or operators only.
4. Once it's set up, test from an address inside and outside your network.

Request changes, such as a new office or a different VPN address, in the same way.

## Good to know

- Anyone coming from outside sees: *"This environment can only be reached from the organisation's network. Your IP address: …"*. If it's a legitimate location, pass that address on.
- With *Entire environment*, home workers without VPN can no longer reach TicketFox, not even the portal. With *Operators only*, this only applies to the operator side.
- With *Operators only*, requesters outside the network use the portal address (ending in `/portaal`). The general login screen belongs to the operator side and can't be reached from outside.
- Links in emails to the operator side, for example to a ticket, only work from your network.
- Do you have an acceptance environment? It takes over the list from production when it is refreshed.

## Common problems

- **Everyone at the office is locked out** – The office's public IP address has changed, for example after switching provider. Check which address is shown in the message and pass it on.
- **It works at the office but not via VPN** – The VPN uses a different public address than the office, or lets internet traffic bypass the VPN (split tunnelling). Also pass on the VPN address, or have your network administrator route traffic to TicketFox through the VPN.

## See also

- [Login settings: password policy, two-step verification and automatic logout](/security/login-settings)
- [Acceptance environment: test without affecting production](/administration/acceptance-environment)
- [Installation (self-hosted)](/self-hosting/installation)
