---
title: "Updating"
description: "Keep a self-hosted TicketFox installation up to date, via the management page or by hand."
---

# Updating

Foxsoft publishes new versions of TicketFox regularly, with new features, improvements and security fixes. On a self-hosted installation, you decide when to install them. What's new in each version is on [ticketfox.cloud/updates](https://ticketfox.cloud/updates).

## Via the management page

1. Open the [management page](/self-hosting/management-page) and sign in.
2. On the **Backups** tab, click **Create backup now** and wait until the backup is ready.
3. Go to the **Updates** tab. You see the installed version and the **Latest version**, with the changes.
4. Click **Install now** and confirm.

The update helper downloads the new version, restarts TicketFox and updates the database. During the update, TicketFox is unavailable for a short time. Users who have a tab open see TicketFox again as soon as it is back. The log of the update is shown on the **Updates** tab.

## By hand

You can also update from the command line, for example in a script:

1. Log in to the server.
2. Make a backup first, via the management page or by copying `/opt/ticketfox`. A snapshot of the virtual machine also works.
3. Run:

```bash
cd /opt/ticketfox
docker compose pull
docker compose up -d
docker compose exec app php artisan migrate --force
docker compose exec app php artisan tenants:migrate --force
```

Did you choose the web server with automatic HTTPS during installation? Then add `--profile https` to `pull` and `up`:

```bash
docker compose --profile https pull
docker compose --profile https up -d
```

## A specific version

By default the installation follows the latest version. To install a specific version by hand, set `TICKETFOX_TAG` in `/opt/ticketfox/.env` to that version, for example `TICKETFOX_TAG=v2026.12.1`, and run the steps above.

## Good to know

- Update regularly, so you get security fixes in time.
- An export from a newer TicketFox version can't be imported into an older installation. Update the server first. See [Export and import an environment](/administration/export-import-environment).

## See also

- [Management page](/self-hosting/management-page)
- [Installation (self-hosted)](/self-hosting/installation)
- [Updates and scheduled maintenance](/administration/updates-and-maintenance)
