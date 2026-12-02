---
title: "Installation (self-hosted)"
description: "Install TicketFox on your own Linux server with the installer, then set up your organisation or import an existing environment in the browser."
---

# Installation (self-hosted)

TicketFox runs on your own server as a set of Docker containers. One command installs everything: Docker, the containers, the database and, if you want, a web server with HTTPS. After that you finish the setup in your browser.

## Before you begin

- A Linux server with root or sudo access. On Debian and Ubuntu the installer installs Docker for you. On other distributions, install Docker and the Docker Compose plugin yourself first.
- As a guideline: 2 CPU cores and 4 GB RAM for a typical service desk.
- A domain name that points to the server, for example `servicedesk.example.com`. Just trying it out? You can also install without a domain, see below.
- Optional, but recommended: the details of an SMTP mail server for outgoing mail.

## Run the installer

Log in to the server and run:

```bash
curl -fsSL https://get.ticketfox.cloud | sudo bash
```

The installer first asks for the language of the installer (English or Nederlands), then how TicketFox is reached:

1. **Install a web server with automatic HTTPS** (recommended). Caddy requests the Let's Encrypt certificate and renews it itself. Ports 80 and 443 must be reachable from the internet and the domain must point to this server. If the domain doesn't point to the server yet, the installer warns you; TicketFox keeps trying until it does.
2. **I already have a reverse proxy** (Nginx, Nginx Proxy Manager, Traefik, Cloudflare Tunnel and so on). TicketFox listens on ports 8080, 8081 and 9090 (see the table below). The installer shows an example configuration for Nginx, including the WebSocket headers for live updates, and saves it as `/opt/ticketfox/nginx-example.conf`. Whatever proxy you use, pass on the `Host` header and `X-Forwarded-Proto`.
3. **No domain yet** – test on your own network via `http://<ip address>:8080`, without HTTPS. Only use this to try TicketFox out; for real use, install again with a domain name.

With option 1 or 2, the installer then asks for the **address**: the domain name without `https://`, for example `servicedesk.example.com`.

The installer then:

- installs TicketFox in `/opt/ticketfox`;
- creates the configuration file `.env` with all keys and passwords;
- starts the containers: the app, the queue worker, the scheduler, Reverb (live updates), PostgreSQL, Redis, the update helper and, with option 1, Caddy;
- prepares the database.

At the end it shows:

- the one-time **setup code**, in the form `ABCD-1234`;
- the addresses of TicketFox, the acceptance environment and the management page;
- the **password of the management page** and the **backup password**.

Store both passwords somewhere safe right away. You need the backup password to restore a backup; without it, a backup can't be read.

## Addresses and ports

| | With the built-in HTTPS (option 1) | Own proxy or test (options 2 and 3) |
| --- | --- | --- |
| TicketFox (production) | `https://<domain>` | `http://<server>:8080` |
| Acceptance environment | `https://<domain>:8443` | `http://<server>:8081` |
| Management page | `https://<domain>:9443` | `http://<server>:9090` |

With your own proxy, point your production address to port 8080. Only publish the acceptance environment and the management page if you need them from outside; the management page is meant for the server administrator.

### Install without questions

For automated installs, pass the answers as environment variables:

```bash
curl -fsSL https://get.ticketfox.cloud | sudo TICKETFOX_YES=1 TICKETFOX_HOST=servicedesk.example.com TICKETFOX_HTTPS=auto TICKETFOX_LANG=en bash
```

| Variable | Meaning |
| --- | --- |
| `TICKETFOX_YES=1` | Ask no questions. |
| `TICKETFOX_HOST` | The domain name. |
| `TICKETFOX_HTTPS` | `auto` (web server with Let's Encrypt), `proxy` (your own proxy) or `none` (test without a domain). |
| `TICKETFOX_LANG` | `en` or `nl`, the language of the installer. |
| `TICKETFOX_TAG` | The version to install. Default: the latest version. |
| `TICKETFOX_DIR` | The installation folder. Default: `/opt/ticketfox`. |

## Finish the setup in the browser

1. Open the address the installer showed, followed by `/setup`, for example `https://servicedesk.example.com/setup`. You see **Set up TicketFox**.
2. Enter the **Setup code** from the installer and click **Continue**.
3. Under **How do you want to start?**, choose one of the two options below.

### Start fresh

Choose **Start fresh** for a new, empty environment and fill in:

- **Organisation name**.
- **Main language** – the language for everyone who doesn't choose one, and for the default lists of the new environment. See [Languages](/administration/languages).
- **Who uses TicketFox?** – *Internal (employees)*, *Service provider (customers)* or *Hybrid (both)*.
- **Your administrator account** – first name, last name, email address and a password of at least 12 characters, twice.
- **Outgoing mail** – tick **Set up a mail server now (SMTP)** to fill in the **Server**, **Port**, **Encryption** (STARTTLS or SSL/TLS), **Username**, **Password** and **Sender address**. You can also do this later.

Click to finish. TicketFox creates the environment and you log in with your administrator account. Then continue with the [checklist for a new environment](/getting-started/new-environment-checklist).

### Import an export

Choose **Import an export** to continue with an environment you exported elsewhere, for example from ticketfox.cloud or from another server. See [Export and import an environment](/administration/export-import-environment).

1. Under **File (.tfx)**, choose the export file. Up to 45 MB can be uploaded here.
2. Enter the **Password of the export**.
3. Click **Import**.

Is the file larger than 45 MB? Copy it to the server and import it from the command line:

```bash
cd /opt/ticketfox
docker compose exec app php artisan ticketfox:import <file> main
```

After the setup, the setup wizard disappears and you go straight to the login screen.

## Where everything is

| Location | Contents |
| --- | --- |
| `/opt/ticketfox/.env` | Settings, keys and passwords of the installation, including `TICKETFOX_MANAGER_PASSWORD` (management page) and `TICKETFOX_BACKUP_PASSWORD`. Keep a copy in a safe place. |
| `/opt/ticketfox/storage/` | Attachments and other files. |
| `/opt/ticketfox/storage/backups/` | Backups made by the management page. |
| `/opt/ticketfox/pgsql/` | The PostgreSQL database. |

## Good to know

- Updates, backups and the acceptance environment are managed on the [management page](/self-hosting/management-page).
- Without a mail server, TicketFox cannot send any email: no ticket confirmations, notifications or password reset links. Set it up later via **Settings → Functional settings → Email settings**, with your own SMTP server or a Microsoft 365 mailbox. See [How does TicketFox send email?](/email/how-email-works).
- "Powered by Foxsoft TicketFox" and the TicketFox logo are shown on the login screen, at the bottom of the self-service portal and on About TicketFox. The license (AGPL-3.0-only with additional terms) requires them to stay visible.

## See also

- [Management page](/self-hosting/management-page)
- [Updating](/self-hosting/updating)
- [Export and import an environment](/administration/export-import-environment)
- [Checklist: setting up a new TicketFox environment](/getting-started/new-environment-checklist)
