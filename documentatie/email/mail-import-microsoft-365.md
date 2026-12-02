---
title: "Set up mail import with Microsoft 365"
description: "Step by step: connect a Microsoft 365 mailbox to mail import, so incoming email automatically becomes a ticket or a reply on a ticket."
source: "KI 000006"
---

# Set up mail import with Microsoft 365

You connect a Microsoft 365 mailbox to mail import via Microsoft Graph, using an app registration in Microsoft Entra ID. Microsoft no longer allows signing in with a username and password via IMAP, so this is the way to go for Exchange Online. Once connected, TicketFox fetches new email every minute and turns it into tickets.

## Before you start

- In Microsoft Entra ID: an account with the role **Application Administrator** or **Global Administrator**.
- The mailbox TicketFox should read, for example `servicedesk@organisation.com`. A shared mailbox also works.
- In TicketFox: the permission **Mail import (mailboxes that create tickets)** with write access.
- Know which **operator group** should receive the new tickets. That field is required.

## Step 1: App registration in Microsoft Entra

1. Go to [entra.microsoft.com](https://entra.microsoft.com) and choose **Identity → Applications → App registrations → New registration**. Enter a name such as `TicketFox`, choose *Accounts in this organizational directory only* and leave the redirect URI empty. Click **Register**.
2. On the Overview page, note the **Application (client) ID** and the **Directory (tenant) ID**.
3. Open **API permissions → Add a permission → Microsoft Graph → Application permissions**. Tick `Mail.ReadWrite`. If you also want to send through this mailbox, tick `Mail.Send` as well.
4. Click **Grant admin consent**. The status should turn green.
5. Go to **Certificates & secrets → New client secret**. Copy the **Value** straight away (not the secret ID) and note the expiry date.

Do you already have an app registration for outgoing mail? Then you can use it. Just add `Mail.ReadWrite` and grant admin consent again.

## Step 2: Add the mailbox in TicketFox

1. Open the main menu and choose **Modules → Ticket management → Mail import (mailboxes)**. Click **New mailbox**.
2. **Name**: for example `Service desk`. **Active** is on by default; email is then fetched every minute.
3. **Type** (block **Connection**): *Microsoft 365 (OAuth)*.
4. In the **Microsoft 365** block, fill in:
    - **Mailbox** – the email address of the mailbox.
    - **Tenant ID (directory)** – the Directory ID from Entra.
    - **Client ID (application)** – the Application ID from Entra.
    - **Client secret** – the value of the secret. It is no longer visible after saving. Leave the field empty later to keep the existing secret.
    - **Folder** – `inbox` for the Inbox. TicketFox looks up any other folder by name among the top-level folders and directly under the Inbox.
5. Under **After processing**, choose what happens to the email: *Move to folder*, *Move to folder and mark as read*, *Leave in place, mark as read (read mail is not imported)* or *Delete*. When moving, the email goes to the folder under **To folder** (default `Verwerkt`). If that folder doesn't exist, TicketFox creates it.
6. On the right, under **Defaults for new tickets**, set the **Line**, **Operator group** and optionally the category, ticket type, impact and urgency. **Entry type** is set to *E-mail* by default. If email to an alias should be handled differently, use **Per-address overrides**.
7. Under **Rules**, set whether only known senders are allowed and whether a resolved ticket is reopened on a reply.
8. Save and click **Test connection**. You'll see *Connection successful* or Microsoft's error message.
9. Send a test email to the mailbox and click **Fetch now**. Check the result on the **Log** tab.

## Tips

- With *Move to folder* and *Delete*, TicketFox fetches all email in the folder, including email that has already been read. If there's still old email in the Inbox, move it first, or every old email will become a ticket.
- Do people also work in this mailbox? Then preferably choose *Move to folder*. With *Leave in place, mark as read*, TicketFox only fetches unread email, so an email someone has already opened is skipped.

## Security

With `Mail.ReadWrite` as an application permission, the app can access all mailboxes in your organisation by default. Restrict this in Exchange Online to the service desk mailbox, with an *Application Access Policy* or *RBAC for Applications*.

## Maintenance

When the client secret expires, the overview shows *Error: …* in the **Status** column for the mailbox and the row turns red. Create a new secret in Entra and paste the value into the **Client secret** field. If you also use the same mailbox for outgoing mail, that works again too.

## See also

- [Mail import: automatically create a ticket from incoming email](/email/mail-import)
- [Mail import: different settings per receiving address and extra folders](/email/mail-import-per-address)
- [Spam prevention for mail import](/email/spam-prevention)
- [Set up outgoing mail via Microsoft 365](/email/outgoing-microsoft-365)
- [Email not working: common error messages](/email/troubleshooting)
