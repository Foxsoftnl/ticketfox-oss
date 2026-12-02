---
title: "Email not working: common error messages"
description: "Where to find email error messages and how to fix the most common errors with the test email and mail import, for Microsoft 365, Google and SMTP/IMAP."
source: "KI 000009"
---

# Email not working: common error messages

If sending or fetching email doesn't work, TicketFox almost always passes on the mail server's error message. That message usually points straight to the cause. Below you'll find where to see the error message and what the most common messages mean.

## Where do you see the error?

- **Outgoing mail** – go to **Settings → Functional settings → Email settings** and send a **Test email** at the bottom. The result appears directly below the button, for example *Sending failed: …*. Above it, *Mail currently goes via* shows which mail server the email currently goes through.
- **Mail import** – go to **Modules → Ticket management → Mail import (mailboxes)**. If there's a problem, the **Status** column shows *Error: …* and the row is red. Open the mailbox and click **Test connection** for the full message.
- **One email** – didn't a particular email come in as a ticket? Open the mailbox and look at the **Log** tab. The **Result** column shows *Ignored* or *Error*, and the **Explanatory note** column gives the reason.

## Microsoft 365

Messages from Microsoft start with *Signing in to Microsoft failed* or *Sending via Microsoft 365 failed*, followed by Microsoft's text.

- **AADSTS7000215 / invalid_client** – the client secret is wrong or has expired. Use the *Value* of the secret, not the secret ID. If it has expired, create a new secret in Entra and enter it for the mailbox or in the email settings.
- **AADSTS700016** – the Client ID or Tenant ID is wrong, or the two have been swapped. Copy them again from the Overview page of the app registration.
- **ErrorAccessDenied / 403 / Access is denied** – the permission `Mail.ReadWrite` or `Mail.Send` was added as a delegated permission instead of an application permission, admin consent is missing, or an Application Access Policy excludes this mailbox.
- **ResourceNotFound / mailbox not found** – the address under **Mailbox** doesn't exist or has no Exchange Online mailbox. A shared mailbox does work.
- **Connected, but the folder … does not exist** – the name under **Folder** wasn't found. Use `inbox`, or the exact name of a folder directly under the top level or under the Inbox.

## Google

- **535-5.7.8 Username and Password not accepted** or **Application-specific password required** – you're using the normal Google password. Create an app password and enter that.
- **No option for app passwords** – 2-Step Verification is off, or the Workspace administrator doesn't allow app passwords.
- **It used to work** – the Google password was changed or 2-Step Verification was turned off. That makes all app passwords stop working. Create a new app password.

## SMTP and IMAP in general

- **Connection timed out or no connection** – wrong server or port, or the security doesn't match the port. For sending, try 587 with STARTTLS or 465 with SSL/TLS; for fetching, 993 with SSL/TLS.
- **Authentication failed or error code 535** – the username or password is wrong. Note: the password field is empty after saving. Enter it again if you're unsure whether it's correct.
- **Certificate verify failed** – the server name doesn't match the certificate. Use the server name from your provider's documentation.
- **Email ends up in spam** – the sender address doesn't belong to the mail server. Check SPF and DKIM with your provider, or leave **Sender email address** empty so the mail server's address is used.

## Test email succeeded but nothing received?

- Check your spam folder.
- Check the **Restrictions** on the Email settings page. If **Send mail to** is set to *Nobody* or to certain domains, this also applies to the test email. If the test email is redirected, TicketFox reports *Test email redirected to …*; check that mailbox.

## Ticket not created?

- Check that the mailbox is **Active** and when it was last fetched (column **Last fetched**).
- Look in the mailbox **Log**. If the email isn't there, it didn't arrive in the specified folder. With *Leave in place, mark as read*, an email someone has already opened is skipped.
- If *Known senders only* is on, the sender must exist in TicketFox as a person with that email address.
- Out-of-office messages, email from your own sender address and email that has already been processed are skipped on purpose. If one sender sends a lot of email, *Too much mail from one sender* (Spam prevention) may block it temporarily.

Still stuck? Contact whoever manages your TicketFox installation; if you use ticketfox.cloud, contact ticketfox.cloud support. Include the full error message.

## See also

- [How does TicketFox send email?](/email/how-email-works)
- [Mail import: automatically create a ticket from incoming email](/email/mail-import)
- [Restrict email in a test or acceptance environment](/email/restrict-mail)
