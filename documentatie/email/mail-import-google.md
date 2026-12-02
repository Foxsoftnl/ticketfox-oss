---
title: "Set up mail import with Google Workspace or Gmail"
description: "Connect a Gmail or Google Workspace mailbox to mail import via IMAP with an app password, so incoming email automatically becomes tickets."
source: "KI 000007"
---

# Set up mail import with Google Workspace or Gmail

You connect a Google mailbox to mail import via **IMAP**. Because Google blocks signing in with the normal password for other programs, you use an **app password**. Once connected, TicketFox fetches new email every minute and turns it into tickets.

## Before you start

- Access to the service desk's Google account.
- For Google Workspace: an administrator who allows IMAP access and app passwords.
- In TicketFox: the permission **Mail import (mailboxes that create tickets)** with write access, and the name of the **operator group** that should receive the tickets.

## Step 1: IMAP and app password at Google

1. Sign in with the service desk account. In Gmail, check under **Settings (gear icon) → See all settings → Forwarding and POP/IMAP** that IMAP is available.
2. Turn on **2-Step Verification** at [myaccount.google.com/security](https://myaccount.google.com/security).
3. Create an app password at [myaccount.google.com/apppasswords](https://myaccount.google.com/apppasswords). Give it a name, for example `TicketFox`, and copy the 16 characters without spaces.

For Google Workspace, the administrator must allow this in the Admin console, under **Apps → Google Workspace → Gmail → End User Access** (IMAP) and **Security → 2-Step Verification**.

Do you also use the same account for outgoing mail? Then you can use the same app password.

## Step 2: Add the mailbox in TicketFox

1. Open the main menu and choose **Modules → Ticket management → Mail import (mailboxes)**. Click **New mailbox**.
2. **Name**: for example `Service desk`. Leave **Active** on.
3. **Type**: *IMAP (username and password)*. The **Server (IMAP)** block appears.
4. Fill in:
    - **Server** – `imap.gmail.com`
    - **Port** – `993` (default)
    - **Security** – *SSL/TLS* (default)
    - **Verify certificate** – leave on
    - **Username** – the full email address
    - **Password** – the app password
    - **Folder** – `INBOX`
5. Under **After processing**, choose *Move to folder* with `Verwerkt` (or another name) under **To folder**. In Gmail this appears as a label. TicketFox creates it if it doesn't exist yet.
6. On the right, set up **Defaults for new tickets** and the **Rules**. The Operator group is required.
7. Save, click **Test connection** and then **Fetch now**. Check the result on the **Log** tab.

## Note

- With *Move to folder* and *Delete*, TicketFox fetches all email in the folder, including email that has already been read. Clean up old email in INBOX first, or it will also become tickets.
- Preferably don't choose *Leave in place, mark as read (read mail is not imported)* if people also work in this mailbox. TicketFox then only fetches unread email, and an email someone has already opened is skipped.
- If you change the Google password or turn off 2-Step Verification, the app passwords stop working. The mailbox then gets the status *Error*. Create a new app password and enter it under **Password**.
- The password field stays empty after you save. Leave it empty if you change something else; the existing password is kept.

## See also

- [Mail import: automatically create a ticket from incoming email](/email/mail-import)
- [Set up outgoing mail via Google Workspace or Gmail](/email/outgoing-google)
- [Email not working: common error messages](/email/troubleshooting)
