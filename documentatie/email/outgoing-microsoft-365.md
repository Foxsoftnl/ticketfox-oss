---
title: "Set up outgoing mail via Microsoft 365"
description: "Step by step: let TicketFox send email from your own Microsoft 365 mailbox, such as servicedesk&#64;organisation.com, using an app registration in Microsoft Entra ID."
source: "KI 000002"
---

# Set up outgoing mail via Microsoft 365

With this connection, TicketFox sends all email from a mailbox in your own Microsoft 365 environment. Requesters then see your own address as the sender, and sent email follows your own mail policy. TicketFox uses Microsoft Graph with an app registration for this. No user password is needed and SMTP AUTH does not have to be enabled.

## Before you start

- In Microsoft Entra ID: an account with the role **Application Administrator** or **Global Administrator**. You can only grant admin consent with sufficient rights.
- A mailbox in Exchange Online that TicketFox is allowed to send from, for example `servicedesk@yourorganisation.com`. A shared mailbox also works.
- In TicketFox: the permission **Email settings (outgoing mail, sender, allowed domains)** with write access. If you want to use a mailbox from mail import (see below), you also need the permission **Mail import (mailboxes that create tickets)**.

## Step 1: Create an app registration in Microsoft Entra

1. Go to [entra.microsoft.com](https://entra.microsoft.com) and choose **Identity → Applications → App registrations → New registration**.
2. Enter a name, for example `TicketFox`. Under Supported account types, choose *Accounts in this organizational directory only*. A redirect URI is not needed. Click **Register**.
3. On the **Overview** page, note the **Application (client) ID** and the **Directory (tenant) ID**. You'll need them in TicketFox shortly.

## Step 2: Grant permissions

1. Open **API permissions → Add a permission → Microsoft Graph → Application permissions**. So don't choose delegated permissions.
2. Tick `Mail.Send`. If you also use the same mailbox for mail import, tick `Mail.ReadWrite` as well.
3. Click **Grant admin consent for &lt;organisation&gt;**. The status of the permissions should turn green.

## Step 3: Create a client secret

1. Go to **Certificates & secrets → New client secret**. Choose a lifetime, for example 24 months.
2. Copy the **Value** straight away, not the secret ID. The value can't be viewed later.
3. Put the expiry date in your calendar. After it expires, sending stops until you enter a new secret.

## Step 4: Set it up in TicketFox

1. Open the main menu and choose **Settings → Functional settings → Email settings**.
2. Under **Send mail via**, choose **Own Microsoft 365 mailbox**.
3. Fill in:
    - **Tenant ID** – the Directory (tenant) ID from Entra.
    - **Client ID (application)** – the Application (client) ID from Entra.
    - **Client secret** – the value of the secret. It is no longer visible after saving.
    - **Mailbox (send as)** – the email address of the mailbox.
4. Optionally fill in the **Sender** block:
    - **Sender name** – empty means the name of the environment.
    - **Sender email address** – empty means the mailbox address. If you enter a different address, the mailbox must be allowed to send on behalf of that address.
    - **Reply to** – where replies from recipients go.
5. Save. At the bottom, under **Test email**, enter your own address and click **Send test email**. *Mail currently goes via* then shows *Own Microsoft 365 mailbox* with the address.

## Use a mailbox from mail import

Does TicketFox already read the same mailbox for mail import? Then you don't have to enter the details again. In step 4, choose the mailbox listed under **Modules → Ticket management → Mail import (mailboxes)** in **Or: mailbox from Mailboxes**. TicketFox then uses the tenant, client and secret of that mailbox. Make sure the app registration has both `Mail.ReadWrite` and `Mail.Send` in that case.

## Restrict access to one mailbox

By default, an application permission gives access to all mailboxes in your organisation. Restrict this in Exchange Online to the service desk mailbox only, with an *Application Access Policy* or *RBAC for Applications*. Your Microsoft administrator can set this up.

## Common problems

- **The mailbox isn't in the list under Or: mailbox from Mailboxes** – only mailboxes with Type *Microsoft 365 (OAuth)* are shown. Check the type of the mailbox.
- **The mail import mailbox gets the status Error** while sending works – the mailbox is set to **Active**, but the app only has `Mail.Send`. Turn off Active, or also grant `Mail.ReadWrite`.
- **Test email fails with an AADSTS code** – see [Email not working: common error messages](/email/troubleshooting).

## See also

- [How does TicketFox send email?](/email/how-email-works)
- [Set up mail import with Microsoft 365](/email/mail-import-microsoft-365)
- [Email not working: common error messages](/email/troubleshooting)
