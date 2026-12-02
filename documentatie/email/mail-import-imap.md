---
title: "Set up mail import with IMAP (other providers)"
description: "Connect a mailbox from a hosting company, provider or your own mail server to mail import via IMAP, with an explanation of all fields."
source: "KI 000008"
---

# Set up mail import with IMAP (other providers)

Is the service desk mailbox not with Microsoft 365 or Google, but with a hosting company, an internet provider or on your own mail server? Then you connect it to mail import via **IMAP**. TicketFox then signs in every minute with a username and password, fetches new email and turns it into tickets.

## Before you start

In TicketFox you need the permission **Mail import (mailboxes that create tickets)** with write access. Also look up these details in your provider's documentation or customer panel:

- The IMAP server, for example `imap.transip.email` or `imap.hostinger.com`.
- Port and security. Almost always this is `993` with *SSL/TLS*.
- The username (usually the email address) and the password of the mailbox.
- The operator group that should receive the new tickets.

## Step by step

1. Open the main menu and choose **Modules → Ticket management → Mail import (mailboxes)**. Click **New mailbox**.
2. Enter a **Name**, for example `Service desk`. **Active** is on by default.
3. In the **Connection** block, choose *IMAP (username and password)* under **Type**. The **Server (IMAP)** block appears.
4. Fill in the server details (see the explanation below).
5. Under **After processing**, choose what happens to the email.
6. On the right, set up **Defaults for new tickets**, optionally **Per-address overrides**, and the **Rules**.
7. Save and click **Test connection**. If that works, send a test email to the mailbox and click **Fetch now**. You can see the result on the **Log** tab.

## The fields under Server (IMAP)

- **Server** – your provider's IMAP server.
- **Port** – default `993`.
- **Security** – *SSL/TLS* (default), *STARTTLS* (usually port 143) or *None*. Only use *None* for an internal server that doesn't support encryption.
- **Verify certificate** – on by default. Only turn it off for an internal server with its own certificate.
- **Username** – usually the full email address.
- **Password** – no longer shown after saving. Leave it empty if you change something else; the existing password is kept.
- **Folder** – the folder to fetch from, usually `INBOX`.

## After processing

- **Move to folder** – the email goes to the folder under **To folder** (default `Verwerkt`). If that folder doesn't exist, TicketFox creates it. This is the recommended choice.
- **Move to folder and mark as read** – the same, and the email is then marked as read in the folder.
- **Leave in place, mark as read (read mail is not imported)** – TicketFox only fetches unread email. So an email someone has already opened is not imported.
- **Delete** – the email is deleted after processing. It is still kept with the ticket.

You don't have to type folders and subfolders: use **Retrieve folders** to pick them from the mailbox.

With moving and with *Delete*, TicketFox fetches all email in the folder, including read email. Clean up old email before you activate the mailbox.

## Common problems

- **Connected, but the folder does not exist** – the name under **Folder** is wrong. Use `INBOX` or the exact folder name as the mail server knows it.
- **Timeout or no connection** – the server name, port or security is wrong. Try 993 with SSL/TLS.
- **Sign-in failed** – the username or password is wrong, or the provider requires a separate password for applications.

## Microsoft 365?

For Microsoft 365, don't use IMAP but the type *Microsoft 365 (OAuth)*. Microsoft no longer allows signing in with a username and password via IMAP. See [Set up mail import with Microsoft 365](/email/mail-import-microsoft-365).

## See also

- [Mail import: automatically create a ticket from incoming email](/email/mail-import)
- [Mail import: different settings per receiving address and extra folders](/email/mail-import-per-address)
- [Spam prevention for mail import](/email/spam-prevention)
- [Set up mail import with Google Workspace or Gmail](/email/mail-import-google)
- [Set up outgoing mail via your own SMTP server](/email/outgoing-smtp)
- [Email not working: common error messages](/email/troubleshooting)
