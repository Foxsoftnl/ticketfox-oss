---
title: "How does TicketFox send email?"
description: "Which mail server sends the email of your TicketFox environment, when to connect your own mail server and where to set it up."
source: "KI 000001"
---

# How does TicketFox send email?

TicketFox sends email every day: confirmations of new tickets, messages to requesters, notifications to operators and emails you send from a ticket. That email goes through one mail server per environment. By default this is the default mail server of the installation. If you want the email to come from your own domain, you connect your own mail server.

## Default: the installation's mail server

A new environment sends all email through the default mail server. You don't have to set anything up for this. On screen, this option is called **Foxsoft mail server (default)**.

- On ticketfox.cloud, this is the ticketfox.cloud mail server. It also determines the sender.
- On a self-hosted installation, this is the mail server the server administrator set up during installation.

The fields **Sender name**, **Sender email address** and **Reply to** are hidden in this mode.

This is a good choice if you want to get started quickly, or if it doesn't matter to you which address the email comes from.

## Your own mail server

Choose your own mail server if you want requesters to receive email from a recognisable address, such as `servicedesk@yourorganisation.com`, and you want replies to land in your own mailbox. There are two options:

- **Own Microsoft 365 mailbox** – TicketFox sends via Microsoft Graph using an app registration in Microsoft Entra ID. No user password is needed and SMTP AUTH does not have to be enabled. See [Set up outgoing mail via Microsoft 365](/email/outgoing-microsoft-365).
- **Own mail server (SMTP)** – for Google Workspace or Gmail, and for the mail server of your hosting company or provider. See [Set up outgoing mail via Google Workspace or Gmail](/email/outgoing-google) and [Set up outgoing mail via your own SMTP server](/email/outgoing-smtp).

## Before you start

- Your permission group needs the permission **Email settings (outgoing mail, sender, allowed domains)** (under *Administration*) with write access. This is usually the application administrator.
- For your own mail server, you need that server's details. Which details you need is described on the page for each provider.

## Step by step

1. Open the main menu (logo at the top left) and choose **Settings**.
2. Go to **Functional settings → Email settings**.
3. In the **Outgoing mail server** block, choose one of the three options under **Send mail via**. The matching fields appear depending on your choice.
4. If you use your own mail server, also fill in the **Sender** block.
5. Save.
6. At the bottom, under **Test email**, enter your own email address and click **Send test email**. The result appears directly below the button.

## The options under Send mail via

- **Foxsoft mail server (default)** – no further settings. The installation's default mail server determines the sender.
- **Own mail server (SMTP)** – you fill in **SMTP server**, **Port** (default 587), **Security**, **Username** and **Password**.
- **Own Microsoft 365 mailbox** – you fill in the details of the app registration: **Tenant ID**, **Client ID (application)**, **Client secret** and **Mailbox (send as)**. If the mailbox is already set up for mail import, you can also choose it under **Or: mailbox from Mailboxes**.

## The Sender block

This block is only visible when you use your own mail server.

- **Sender name** – the name the recipient sees. Empty means the name of the environment.
- **Sender email address** – the address the email comes from. Empty means the mail server's address: the username for SMTP, the mailbox address for Microsoft 365.
- **Reply to** – when a recipient clicks Reply, the reply goes to this address. Useful if this is the address that mail import reads.

## Test email

The **Test email** block shows, under *Mail currently goes via*, which mail server the email currently goes through, for example *Foxsoft mail server* or *Own SMTP server smtp.example.com*. If you have just changed something, save first. The test email uses the saved settings.

## Good to know

- If you choose *Own mail server (SMTP)* but leave the SMTP server empty, or choose *Own Microsoft 365 mailbox* without filling in the details or choosing a mailbox, the email simply goes through the default mail server. You can see this in the Test email block.
- The **Restrictions** on the same page apply to all email, including the test email. See [Restrict email in a test or acceptance environment](/email/restrict-mail).
- Receiving email and automatically creating tickets from it is a separate feature: **mail import**. See [Mail import: automatically create a ticket from incoming email](/email/mail-import).

## Emails in dark mode

All TicketFox emails have their own dark mode. If the recipient's email program uses a dark theme, as in Outlook, Outlook.com or Apple Mail, the text, buttons and logo stay easy to read. The logo gets light text there. You don't have to set anything up for this.

## See also

- [Set up outgoing mail via Microsoft 365](/email/outgoing-microsoft-365)
- [Set up outgoing mail via Google Workspace or Gmail](/email/outgoing-google)
- [Set up outgoing mail via your own SMTP server](/email/outgoing-smtp)
- [Email not working: common error messages](/email/troubleshooting)
- [Restrict email in a test or acceptance environment](/email/restrict-mail)
