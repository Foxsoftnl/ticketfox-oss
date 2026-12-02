---
title: "Spam prevention for mail import"
description: "Block unwanted email before it becomes a ticket: by sender, domain, country code, words in the subject or text, attachments or the mail server's spam flag. With an explanation of notifying the sender and protection against mail loops."
source: "KI 000069"
---

# Spam prevention for mail import

If spam or phishing arrives at the service desk address, a ticket is created from it when there's no spam prevention. Use the **Spam prevention** tab on the mailbox to block that email. Blocked email never becomes a ticket, is always marked as read and is added to the mailbox log with the reason.

## Before you start

- You need the permission **Mail import: spam prevention** (under *Administration*). With read access you can see the settings; with write access you can change them.
- If you want to send the sender a message, you also need write access to **Automations (email actions and triggers)**.

## Turning on spam prevention

1. Open the main menu and choose **Modules → Ticket management → Mail import (mailboxes)**. Open the mailbox.
2. Go to the **Spam prevention** tab.
3. Tick **Spam prevention on**.
4. Fill in the rules (see below) and choose where the email goes under **What to do with it**.
5. Click **Save**. The rules apply from the next fetch.

## The rules

| Setting | What it does |
| --- | --- |
| Follow mail server | Email that the mail server (for example Microsoft 365) has already marked as spam is skipped as well. |
| Senders – Block | Email from these senders is blocked. See how to write rules below. |
| Senders – Always allow | Email from these senders is never treated as spam. This takes precedence over all other rules. |
| Words in the subject | Email with one of these words or phrases in the subject is blocked. |
| Words in the body | Email with one of these words or phrases in the text is blocked. |
| Block attachments | Email with an attachment with one of these extensions is blocked, for example `exe, js, scr, bat, vbs, iso`. |

## Senders: how to write a rule

Under **Block** and **Always allow**, put one rule per line. Capitals don't matter.

| Rule | Blocks |
| --- | --- |
| `spam@example.com` | Exactly this address. |
| `@newsletter.example` | All addresses at this domain. |
| `.cn` | All addresses whose domain ends in `.cn`, so all Chinese domains. |
| `*@*.ru` | A pattern: `*` stands for any text. This example blocks all addresses with a domain ending in `.ru`, including subdomains. |
| `newsletter*@*` | All addresses that start with *newsletter*, at any domain. |

**Always allow** uses the same notation. Put your own organisation's domain here, for example, or that of a regular supplier, so their email is never blocked by mistake.

## Words and phrases

- Put one word or phrase per line. Only a new line (Enter) separates them. Spaces and commas are part of the phrase: *win an iPhone* only blocks email in which those three words appear in a row.
- Capitals don't matter. Multiple spaces or a line break in the email count as one space.
- A word is also found as part of a longer word. So *coin* also matches *bitcoin*. Choose words that don't appear in normal tickets.

## What happens to blocked email

Under **What to do with it**, choose:

- **Move to a separate folder, mark as read** – the email goes to the folder under **Separate folder**, for example `Junk Email` or `Deleted Items`. If the folder doesn't exist, TicketFox creates it.
- **Move as usual per the address rule or mailbox, mark as read** – the email goes to the same folder as a normally processed email.

In both cases the email is never deleted and never becomes a ticket. In the mailbox **Log**, the email is listed with the result *Ignored* and an explanatory note, for example *Spam filter: sender .cn* or *Spam filter: "bitcoin" in the text*. That way you can always see why an email was blocked.

## Too much mail from one sender

This block protects against mail loops, for example two systems that keep replying to each other automatically. It also works when spam prevention is off.

- **More than (emails)** – if one address sends more emails than this within the time below, email from that address is not processed for a while. `0` = off.
- **Within (minutes)** – the period in which emails are counted.
- **Then block for (minutes)** – how long email from that address is skipped afterwards. Every skipped email is added to the log with the reason.

Addresses with **No limit** under *Per-address overrides* are not counted, for example an address that monitoring uses to report outages.

## Notifying the sender

You can let the sender know that the email has not been processed. This is useful if a real customer accidentally triggers a rule, for example with an attachment you block.

1. On the mailbox card, click **More → Create spam mail action**. TicketFox creates the mail action *Spam prevention → Sender* in Automations, links it to the mailbox and opens it in a tab. If the linked mail action already exists, it is opened.
2. Adjust the text of the mail action if you like. You can use these fields:

    | Field | Becomes |
    | --- | --- |
    | `[Reden]` | The rule that blocked the email, for example *attachment .exe*. |
    | `[Afzender]` | The sender's email address. This is in *To* by default. |
    | `[Onderwerp_mail]` | The subject of the blocked email. |

3. On the Spam prevention tab, in the **Notify sender** block, tick **Message the sender** and check that the right mail action is selected under **Mail action**.
4. Click **Save**.

Spam often comes from forged senders. To prevent your mail server from sending unwanted email to innocent addresses (*backscatter*), TicketFox doesn't send a message in these cases:

- for email the mail server marked as spam;
- to noreply and other system addresses;
- to addresses at your own domain;
- if the same sender already received a message in the last 24 hours.

If the sender was notified, the log shows *· sender informed* after the reason.

## Common problems

- **A real ticket was blocked** – check in the log which rule blocked the email. Adjust that rule, or add the sender to **Always allow**. The email is in the separate folder or the normal folder; send it to the mailbox again to create a ticket after all.
- **Spam still gets through** – check that **Spam prevention on** is ticked and that the mailbox was saved after the change. Look in the log at the exact sender and subject and create a rule for them.
- **The sender doesn't receive a message** – the email fell under one of the exceptions above, or the mail action isn't active.
- **You don't see a Spam prevention tab** – you don't have the permission *Mail import: spam prevention*.

## See also

- [Mail import: automatically create a ticket from incoming email](/email/mail-import)
- [Mail import: different settings per receiving address and extra folders](/email/mail-import-per-address)
- [Permission groups: decide who can do what](/people/permission-groups)
