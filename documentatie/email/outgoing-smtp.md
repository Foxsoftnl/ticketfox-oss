---
title: "Set up outgoing mail via your own SMTP server"
description: "Let TicketFox send email through the SMTP server of your own mail provider or hosting company, with an explanation of all fields and the most common mistakes."
source: "KI 000004"
---

# Set up outgoing mail via your own SMTP server

Does your organisation have email with a hosting company or provider, or its own mail server? Then you can let TicketFox send email through that server using **SMTP**. The email then comes from your own address and follows the settings of your own mail server. There are separate pages for Microsoft 365 and Google.

## Before you start

In TicketFox you need the permission **Email settings (outgoing mail, sender, allowed domains)** (under *Administration*) with write access. Also look up the following details. You can find them in your provider's documentation or customer panel:

- The address of the SMTP server, for example `smtp.transip.email` or `smtp.hostinger.com`.
- Port and security. Usually this is `587` with STARTTLS, or `465` with SSL/TLS.
- The username (usually the full email address) and the password of the mailbox TicketFox sends from.

## Step by step

1. Open the main menu (logo at the top left) and choose **Settings → Functional settings → Email settings**.
2. In the **Outgoing mail server** block, choose **Own mail server (SMTP)** under **Send mail via**. The SMTP fields appear.
3. Fill in the server details (see the explanation below).
4. Fill in the **Sender** block.
5. Save.
6. At the bottom, under **Test email**, enter your own address and click **Send test email**. The result appears directly below the button: green if it worked, red with the server's error message if it failed.

## The fields

### Outgoing mail server

- **SMTP server** – your provider's server name. If you leave this empty, the email goes through the default mail server (*Foxsoft mail server (default)*).
- **Port** – default `587`.
- **Security** – *STARTTLS (usually port 587)* (default) or *SSL/TLS (usually port 465)*. Choose the combination your provider specifies.
- **Username** – usually the full email address.
- **Password** – stored encrypted and no longer visible after saving. Leave the field empty if you change something else later; the existing password is kept.

### Sender

- **Sender name** – the name the recipient sees, for example `Service desk Your Organisation`. Empty means the name of the environment.
- **Sender email address** – empty means the mail server's username. If you enter a different address, the mail server must be allowed to send on behalf of that address.
- **Reply to** – the address replies from recipients go to. For example, choose the address that mail import reads, so replies are added to the ticket automatically.

## Tips

- Use a sender address within your own domain that the mail server is allowed to send for. Otherwise the email ends up in spam or is rejected by SPF, DKIM or DMARC checks at the recipient.
- Use a separate mailbox for TicketFox, such as `servicedesk@` or `noreply@`, rather than an employee's mailbox. That way the connection keeps working when someone leaves or changes their password.
- If the mailbox password changes, enter it again in TicketFox and send a test email.

## Common problems

- **Timeout or no connection** – the server name or port is wrong, or the combination of port and security doesn't match. Try 587 with STARTTLS or 465 with SSL/TLS.
- **Authentication failed (for example error code 535)** – the username or password is wrong. Some providers require a separate password for applications.
- **Test email succeeded but not received** – check your spam folder and the **Restrictions** at the bottom of the page. They also apply to the test email.

More error messages are listed in [Email not working: common error messages](/email/troubleshooting).

## See also

- [How does TicketFox send email?](/email/how-email-works)
- [Set up outgoing mail via Google Workspace or Gmail](/email/outgoing-google)
- [Set up mail import with IMAP (other providers)](/email/mail-import-imap)
- [Email not working: common error messages](/email/troubleshooting)
