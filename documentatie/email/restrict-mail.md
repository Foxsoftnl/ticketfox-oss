---
title: "Restrict email in a test or acceptance environment"
description: "Use the Restrictions in the email settings to prevent real customers or employees from receiving email from a test or acceptance environment. Mail import in acceptance is turned off after a refresh."
source: "KI 000010"
---

# Restrict email in a test or acceptance environment

An acceptance environment (`name-acc.ticketfox.cloud`) often contains real people and email addresses, because it is a copy of production. By default, email is simply sent from there. If you test resolving a ticket, for example, the real requester receives an email. The **Restrictions** in the email settings prevent this.

## Before you start

- In the acceptance environment, you need the permission **Email settings (outgoing mail, sender, allowed domains)** (under *Administration*) with write access.
- Decide which address disallowed email may go to, for example a shared test mailbox. That way you can still see what would have been sent.

## Step by step

1. Sign in to the acceptance environment. Check the address bar so you don't change production by mistake.
2. Open the main menu and choose **Settings → Functional settings → Email settings**. Scroll to the **Restrictions** block.
3. Under **Send mail to**, choose one of the options (see below).
4. If you choose *Only the domains below*, enter one domain per line under **Allowed domains**, for example `yourorganisation.com`.
5. Optionally enter a test address under **Redirect disallowed mail to**.
6. Save. Test it by sending an email from a ticket to an address outside the allowed domains.

## The options

- **Everyone** – default. Nothing is blocked.
- **Only the domains below** – only email to addresses within the specified domains is sent. The domain must match exactly: `yourorganisation.com` does not cover `mail.yourorganisation.com`. Capitals don't matter and an `@` before the domain is allowed.
- **Nobody (mail is not sent)** – no email goes out, unless you enter a redirect address.
- **Redirect disallowed mail to** – if an email has a recipient that isn't allowed, the whole email goes to this address. CC and BCC are dropped. Empty means disallowed email is not sent.

## How exactly does it work?

- The check looks at the recipients in the *To* field.
- If all recipients are allowed, the email is sent as normal.
- If there is a redirect address, an email with a disallowed recipient goes in its entirety to the redirect address.
- If there is no redirect address, the disallowed recipients are removed from the To field. If nobody is left, the email is not sent.
- The restrictions apply to all email from this environment, including the test email. If the test email is blocked, you see *Not sent: the restrictions (Send mail to) block mail to …*. If it is redirected, you see *Test email redirected to …*.

## Tips

- Always enter a redirect address in acceptance. Then nothing ever goes to real recipients, not even via CC, and you can still see which email would have been sent.
- In the test mailbox, use the subject line to see who an email was meant for, or open the ticket in TicketFox.

## Mail import in acceptance

After every refresh of the acceptance environment (a new copy of production), TicketFox automatically turns off the mail import mailboxes in acceptance. Otherwise production and acceptance would fetch email from the same mailbox, and email could disappear into acceptance instead of becoming a ticket in production. Want to test mail import? Connect a separate test mailbox in acceptance and set only that one to **Active**.

## See also

- [Acceptance environment: test without affecting production](/administration/acceptance-environment)
- [How does TicketFox send email?](/email/how-email-works)
- [Mail import: automatically create a ticket from incoming email](/email/mail-import)
