---
title: "Set up outgoing mail via Google Workspace or Gmail"
description: "Let TicketFox send email from a Gmail or Google Workspace address via SMTP, using an app password or the Google Workspace SMTP relay."
source: "KI 000003"
---

# Set up outgoing mail via Google Workspace or Gmail

Do you want TicketFox to send email from an address at Google, for example `servicedesk@yourorganisation.com` in Google Workspace or a Gmail address? Then you connect Google as your own mail server via **SMTP**. Your normal Google password doesn't work for this. You use an **app password**, or, as a Workspace administrator, Google's **SMTP relay**.

## Before you start

- In TicketFox: the permission **Email settings (outgoing mail, sender, allowed domains)** (under *Administration*) with write access.
- Access to the Google account TicketFox is allowed to send from. For option B you need an administrator account in the Google Admin console.

## Option A: with an app password (Gmail and Google Workspace)

### 1. Create an app password

1. Sign in with the account TicketFox is allowed to send from.
2. Turn on **2-Step Verification** at [myaccount.google.com/security](https://myaccount.google.com/security). Without 2-Step Verification you can't create an app password.
3. Go to [myaccount.google.com/apppasswords](https://myaccount.google.com/apppasswords). Give it a name, for example `TicketFox`, and click **Create**.
4. Copy the 16-character password, without spaces. Google shows it only once.

Can't a Workspace user see the option for app passwords? Then the administrator has turned off app passwords or 2-Step Verification. Ask the administrator to allow it, or choose option B.

### 2. Set it up in TicketFox

1. Open the main menu and choose **Settings → Functional settings → Email settings**.
2. Under **Send mail via**, choose **Own mail server (SMTP)**.
3. Fill in:
    - **SMTP server** – `smtp.gmail.com`
    - **Port** – `587` (default)
    - **Security** – *STARTTLS (usually port 587)*. If that doesn't work on your network, use port `465` with *SSL/TLS (usually port 465)*.
    - **Username** – the full email address.
    - **Password** – the app password.
4. In the **Sender** block, fill in the **Sender name** and optionally **Reply to**. Leave **Sender email address** empty to use the sign-in address, or enter an alias that is set up in Gmail under *Settings → Accounts → Send mail as*. Google replaces any other address with the sign-in address.
5. Save. At the bottom, under **Test email**, send a test email to your own address.

## Option B: Google Workspace SMTP relay (for administrators)

The SMTP relay is meant for applications that send email on behalf of your domain. The daily limit is higher than for a normal account.

1. In the Google Admin console, go to **Apps → Google Workspace → Gmail → Routing → SMTP relay service → Configure**.
2. Under Allowed senders, choose *Only registered Apps users in my domains*. Under Authentication, tick *Require SMTP Authentication* and *Require TLS encryption*. Save.
3. In TicketFox, enter: **SMTP server** `smtp-relay.gmail.com`, **Port** `587`, **Security** *STARTTLS (usually port 587)*, with the email address and an app password of a Workspace account as username and password.
4. Save and send a test email.

## Limits

Google limits the number of emails per day: about 500 for Gmail and about 2,000 per user for Google Workspace. The relay has a higher limit. For a normal service desk that's more than enough.

## Tips

- The password is stored encrypted and is no longer visible after saving. Leave the field empty when you change other settings; the existing password is kept.
- If you change the Google password or turn off 2-Step Verification, all app passwords stop working. Create a new app password and enter it.
- Do you also want to turn incoming email for this account into tickets? See [Set up mail import with Google Workspace or Gmail](/email/mail-import-google).

## See also

- [How does TicketFox send email?](/email/how-email-works)
- [Set up mail import with Google Workspace or Gmail](/email/mail-import-google)
- [Email not working: common error messages](/email/troubleshooting)
