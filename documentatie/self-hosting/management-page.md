---
title: "Management page"
description: "The management page of a self-hosted installation: status and performance, updates, backups, the acceptance environment and the log."
---

# Management page

Every self-hosted installation has its own management page. It is meant for the administrator of the server, not for operators: you use it to install updates, make and restore backups, manage an acceptance environment and keep an eye on the installation.

## Opening the management page

The management page has its own address and its own password.

| | With the built-in HTTPS | Own proxy or test |
| --- | --- | --- |
| TicketFox (production) | `https://<domain>` | `http://<server>:8080` |
| Acceptance environment | `https://<domain>:8443` | `http://<server>:8081` |
| Management page | `https://<domain>:9443` | `http://<server>:9090` |

1. Open the address of the management page. You see **TicketFox management**.
2. Enter the **Password** and click **Sign in**.

The installer showed the password at the end of the installation. It is also in `/opt/ticketfox/.env`, as `TICKETFOX_MANAGER_PASSWORD`.

## Status

The **Status** tab shows how the installation is doing.

- **Performance** – live figures for TicketFox, refreshed every two seconds, with a graph of the last two minutes: **Processor**, **Memory**, **Disk** and **Network (TicketFox)**.
- **Environments** – production and, if there is one, the acceptance environment, each with its port.
- **Server**, **Database**, **Queue** and **Update helper** – whether they are running, and for the queue how many jobs are waiting or failed.
- **Containers** – the Docker containers of TicketFox and their state.

## Updates

On the **Updates** tab you see the installed version next to the **Latest version** on GitHub, with the changes in the new version. Click **Check for updates** to look again.

To install a new version:

1. Make a backup first, see below.
2. Click **Install now** and confirm.

The update helper downloads the new version, restarts TicketFox and updates the database. During the update, TicketFox is unavailable for a short time. The log of the update is shown on the same tab. See also [Updating](/self-hosting/updating).

## Backups

TicketFox makes a backup of production automatically every night at 02:30. A backup is complete – the database and all files – and encrypted with the backup password. Backups are kept for 14 days; you can change that with `TICKETFOX_BACKUP_KEEP_DAYS` in `.env`.

On the **Backups** tab you can:

- **Create backup now**, for example before an update or a large change;
- **Download** a backup, to keep a copy somewhere other than the server;
- **Restore** a backup – production is then replaced by the contents of that backup. Everything that changed after the backup was made is lost;
- **Delete** a backup.

The backups are stored in `/opt/ticketfox/storage/backups`. To restore a backup you need the backup password (`TICKETFOX_BACKUP_PASSWORD` in `.env`). Keep it in a safe place outside the server: without it, a backup can't be read.

A backup on the same server doesn't protect you against the loss of that server. Download backups regularly, or include `/opt/ticketfox` in the backup of your server.

## Acceptance environment

An acceptance environment is a copy of production in which you can test changes to settings, forms or automations without affecting production. See [Acceptance environment: testing without affecting production](/administration/acceptance-environment).

On the **Acceptance environment** tab you can:

- **Create acceptance environment** – production is copied, including all data and files;
- **Refresh from production** – the acceptance environment is replaced by a new copy of production; changes made in acceptance are lost;
- **Delete** the acceptance environment.

The acceptance environment is reached on port 8443 (built-in HTTPS) or 8081 (own proxy or test). In the copy, mail import is off, so mail isn't imported twice. Outgoing mail does work, so consider restricting mail in the acceptance environment, see [Restrict email in a test or acceptance environment](/email/restrict-mail).

## Log

The **Log** tab shows the latest lines of the TicketFox log. Choose **Errors only** to see only the errors, or **Everything** for all lines. This is the first place to look when something doesn't work.

## See also

- [Installation (self-hosted)](/self-hosting/installation)
- [Updating](/self-hosting/updating)
- [Export and import an environment](/administration/export-import-environment)
