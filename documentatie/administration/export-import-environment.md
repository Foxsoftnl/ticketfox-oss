---
title: "Export and import an environment"
description: "Move a complete TicketFox environment, with all data, files and settings, between ticketfox.cloud and a self-hosted installation, or between two servers."
---

# Export and import an environment

With an environment export you take your complete TicketFox environment with you: the database with all tickets, changes, assets, persons and settings, and all attachments and other files. You use it to move from ticketfox.cloud to your own server, from your own server to ticketfox.cloud, or from one server to another.

The export is one encrypted file with the extension `.tfx`. Without the password you chose, nobody can read it.

This is different from [transferring configuration](/administration/transfer-configuration), which only copies settings such as lookup lists and asset types to another environment.

## Before you begin

- You need the permission **Export environment** in your permission group.
- Choose a strong password of at least 12 characters and keep it safe. Without it, the export can't be imported.

## Make an export

1. Open the main menu and choose **Settings**.
2. Go to **Functional settings → Export environment**.
3. Enter a **Password** and repeat it under **Repeat the password**.
4. Click **Create export**.

The export is created in the background. It shows in the list under **Exports** with the status *Being created…*, then *Ready*. For a large environment this can take a while; you can keep working in the meantime.

5. Click **Download** to save the `.tfx` file.

Exports are deleted automatically after 7 days. Who started and downloaded an export is recorded in the [audit log](/administration/audit-log).

On a self-hosted installation, the server administrator can also make an export from the command line:

```bash
docker compose exec app php artisan ticketfox:export <environment> <file>
```

## Import an export

- **On a new self-hosted installation** – choose **Import an export** in the setup wizard. See [Installation (self-hosted)](/self-hosting/installation).
- **From the command line** – copy the file to the server and run:

  ```bash
  docker compose exec app php artisan ticketfox:import <file> <name>
  ```

- **To ticketfox.cloud** – send the export file to Foxsoft and share the password separately. The environment is then imported on ticketfox.cloud for you.

An export made with a newer version of TicketFox can't be imported into an older installation. Update the server first, see [Updating](/self-hosting/updating).

## After the import

The imported environment is a copy of the original, with a few deliberate differences:

- **Mail import is switched off**, so the same mail doesn't arrive in two places. Switch it on again under **Modules → Ticket management → Mail import (mailboxes)** once the old environment no longer imports mail.
- **Passkeys are removed** if the environment now has a different address. A passkey only works on the address where it was created. Users log in with their password and can add a new passkey.
- **Everyone is logged out**; existing sessions are not taken over.
- **Sensitive settings** such as mailbox passwords, two-factor authentication and single sign-on secrets are converted to the key of the new server automatically. You don't have to enter them again.

## Good to know

- Make the move at a quiet moment. Changes made in the old environment after the export are not in the new one.
- Point the DNS of your address to the new server once you've checked the imported environment.
- The export contains personal data. Store it safely and delete it once the move is complete.

## See also

- [Installation (self-hosted)](/self-hosting/installation)
- [Transferring configuration to another environment (export and import)](/administration/transfer-configuration)
- [Mail import: automatically create a ticket from incoming email](/email/mail-import)
