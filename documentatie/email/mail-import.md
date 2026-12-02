---
title: "Mail import: automatically create a ticket from incoming email"
description: "How mail import works: which email becomes a new ticket, when an email is added as a reply to an existing ticket, which email is skipped and where you can see the result."
source: "KI 000005, aanvulling-ki-000005-mailimport"
---

# Mail import: automatically create a ticket from incoming email

With mail import, TicketFox fetches new email every minute from one or more mailboxes, for example `servicedesk@organisation.com`. A new email becomes a ticket. A reply to an existing ticket is added to that ticket as an action. That way nobody has to retype email and no email gets lost.

## Before you start

- You need the permission **Mail import (mailboxes that create tickets)** (under *Administration*). With read access you can test the connection; with write access you can change settings and fetch immediately.
- You need the mailbox details. Which details depends on the provider (see below).

## Where do you set it up?

Open the main menu and choose **Modules → Ticket management → Mail import (mailboxes)**. You'll see an overview with the columns **Name**, **Mailbox**, **Type**, **Active**, **New ticket**, **Last fetched** and **Status** for each mailbox. Use **New mailbox** to add one.

## The settings per mailbox

- **Name** and **Active** – only an active mailbox is fetched automatically every minute. New mailboxes are active by default.
- **Type** (block **Connection**) – *Microsoft 365 (OAuth)* or *IMAP (username and password)*.
- **Folder** – the folder email is fetched from, usually `INBOX` or `inbox`.
- **Folders** – extra folders from the same mailbox to fetch as well, each with its own line, operator group and category. Use **Retrieve folders** to pick them from the mailbox.
- **After processing** – what happens to a processed email (see the table below).
- **Defaults for new tickets** – the values for tickets from this mailbox: **Line** (first-line or second-line), **Operator group** (required), **Category** and **Subcategory**, **Ticket type**, **Entry type** (default *E-mail*), **Impact** and **Urgency**.
- **Per-address overrides** – different values and a separate folder for email sent to a particular address, for example an alias `outages@`. See [Mail import: different settings per receiving address and extra folders](/email/mail-import-per-address).
- **Rules** – **Senders**: *Known senders only (mail from addresses that do not belong to a person is ignored)*, off by default. **Reopen on reply**: reopen a resolved ticket when the requester replies (on by default).
- **Spam prevention** tab – block unwanted email, plus protection against mail loops (*Too much mail from one sender*). See [Spam prevention for mail import](/email/spam-prevention).

## After processing

| Choice under After processing | What happens to the email |
| --- | --- |
| Move to folder | The email goes to the folder under **To folder** (default `Verwerkt`). If that folder doesn't exist, TicketFox creates it. Default choice. |
| Move to folder and mark as read | The same, and the email is then marked as read in the folder. |
| Leave in place, mark as read (read mail is not imported) | The email stays in the folder. TicketFox then only fetches unread email: an email someone has already opened is not imported. |
| Delete | The email is deleted after processing. It is kept with the ticket. |

The mailbox card has two buttons. **Test connection** checks whether signing in and opening the folder work. **Fetch now** fetches immediately without waiting for the next minute.

## New ticket or reply?

- If there is a **ticket number** in the subject, for example `Re: Your ticket M2611 001: Printer not working`, the email is added to that ticket as an action. TicketFox's standard emails have the ticket number in the subject, so a normal reply from the requester ends up in the right place automatically.
- Only the new part of the reply goes into the action. The earlier, quoted conversation is left out. The full email is stored as an *Original email* attachment with that action, invisible to the requester. The email is also listed under **Attachments → Email messages**.
- If the ticket is **resolved** and *Reopen on reply* is on, the ticket is reopened.
- If the ticket is still open, it can get a different status. You set this under **Settings → Module settings → Self-service portal → General**, block **Replies, reopening and closing**: choose a **Status when the requester replies** and turn on **Also set this status for a reply by email**. If the latter is off (default), the status stays the same for a reply by email.
- If the ticket is already **closed** or **archived**, a new ticket is created with a reference to the old one. The old ticket gets a note with the number of the new one.
- If there is a change, activity or problem number in the subject, the email is not added to that card. A new ticket is created starting with *Refers to …*.
- In all other cases it becomes a new ticket. The subject becomes the brief description (without `Re:` or `Fw:`). The full email is stored as an *Original email* attachment with the ticket, invisible to the requester. If an address rule matches, the description of that attachment shows which address the email was sent to (*Original request by email, received at …*). If the sender address belongs to a person in TicketFox, that person becomes the requester. Otherwise the sender's name and email address are stored with the ticket.
- If exactly one object is mentioned in the subject or text (by number, host name or serial number), TicketFox links that object to the new ticket. This only works if Asset management is turned on.
- Attachments are added to the ticket under Attachments. Blocked file types and files larger than 25 MB are skipped.

## Which email is skipped?

- Out-of-office messages and other automatic replies.
- Email from the mailbox's own address or from TicketFox's sender address. This prevents mail loops.
- Email that has already been processed.
- Email blocked by spam prevention, or from a sender who sends too much email (*Too much mail from one sender*). It is always marked as read and never deleted.
- If *Known senders only* is on: a new email from an address that doesn't belong to a person in TicketFox. A reply with a ticket number in the subject is still processed.

Bulk email and newsletters (recognised by the email headers) are processed, but the sender doesn't receive a confirmation. The log then shows *Automatic email: no confirmation*.

## The log

The mailbox's **Log** tab shows the last 200 processed emails with **Time**, **Result**, **From**, **Subject**, the **Card** that was created or updated, and an **Explanatory note**. The Result column shows *New ticket*, *Added*, *Ignored* or *Error*. The Explanatory note explains why an email was ignored, for example *Spam filter: sender .cn*. Look here first if someone says their email didn't arrive.

## Connecting to a provider

- [Set up mail import with Microsoft 365](/email/mail-import-microsoft-365)
- [Set up mail import with Google Workspace or Gmail](/email/mail-import-google)
- [Set up mail import with IMAP (other providers)](/email/mail-import-imap)

## See also

- [Email not working: common error messages](/email/troubleshooting)
- [Set up categories and default operator group](/tickets/categories)
- [Change ticket numbering](/tickets/numbering)
- [Mail import: different settings per receiving address and extra folders](/email/mail-import-per-address)
- [Spam prevention for mail import](/email/spam-prevention)
