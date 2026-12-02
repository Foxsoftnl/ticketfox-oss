---
title: "Mail import: different settings per receiving address and extra folders"
description: "Automatically route email sent to a particular address, such as an alias outages&#64;, to a different operator group, category or folder. With an explanation of Defaults for new tickets, Per-address overrides and extra folders."
source: "KI 000068"
---

# Mail import: different settings per receiving address and extra folders

Many organisations have more than one address that arrives in the same mailbox, for example `servicedesk@organisation.com`, `outages@organisation.com` and `website@organisation.com`. With **Per-address overrides** you give email sent to such an address its own values: a different line, operator group, category, ticket type, urgency or impact, and a separate folder the email goes to after processing. That way you only need one mailbox.

## Before you start

- You need the permission **Mail import (mailboxes that create tickets)** with write access.
- The mailbox has already been set up and the connection works. See [Mail import: automatically create a ticket from incoming email](/email/mail-import).
- The aliases arrive in this mailbox. You set that up with your mail provider, not in TicketFox.

## Defaults for new tickets

On the right of the mailbox card is the **Defaults for new tickets** block. These values apply to every new ticket from the mailbox, unless an address rule says otherwise:

- **Line** – first-line or second-line ticket.
- **Operator group** – required.
- **Category** and **Subcategory**, **Ticket type**, **Entry type** (default *E-mail*), **Impact** and **Urgency**.

## Adding an address rule

1. Open the mailbox via **Modules → Ticket management → Mail import (mailboxes)**.
2. In the **Per-address overrides** block, click **Add address**.
3. Enter the receiving address, for example `outages@organisation.com`.
4. Only fill in the fields that should differ from the default. An empty field (—) takes the value from *Defaults for new tickets*.
5. Optionally choose a separate folder under **After processing move to folder** (see below).
6. Click **Save**.

Use **Remove rule** (the cross to the right of the address) to remove a rule.

## Which fields can you set per address?

| Field | What it does |
| --- | --- |
| Line | First-line or second-line ticket. |
| Operator group | The group that receives the ticket. |
| Category and Subcategory | You choose the subcategory from the subcategories of the selected category. |
| Ticket type | For example Incident or Question. |
| Urgency and Impact | Together they determine the priority and duration via the priority matrix. |
| After processing move to folder | The folder the email goes to after processing. Empty = as set for the mailbox. |
| No limit | Email to this address doesn't count towards *Too much mail from one sender* (Spam prevention). Useful for monitoring: during an outage, many tickets arrive at once. |

## How TicketFox chooses a rule

- The address must be in the **To** or **CC** of the email. TicketFox also looks at the delivery addresses the mail server adds to the email headers.
- If several rules match, the **first** rule in the list counts.
- If no rule matches, the values from *Defaults for new tickets* apply.
- If a rule matches, the log shows *Address rule …* and the description of the original email on the ticket shows *Original request by email, received at …*.
- The values of an address rule only apply to **new** tickets. A reply to an existing ticket is always added to that ticket, regardless of the address. The folder under *After processing move to folder* does apply to every email to the address, including replies.

## After processing, move to a separate folder

Per address, you can have the email moved to its own folder after processing, for example `Processed/Outages`. That keeps the mailbox tidy for people who look in it themselves.

1. Under **After processing move to folder**, click the folder icon *Retrieve folders from the mailbox*. TicketFox shows the folders in the mailbox, including subfolders, for example `Infra / Monitoring`.
2. Choose a folder, or type a new name. Type a subfolder with a slash, for example `Infra/Monitoring`. If the folder doesn't exist yet, TicketFox creates it.

If you leave the field empty, the email is handled as set under **After processing** for the mailbox. If the mailbox is set to *Leave in place, mark as read* or *Delete*, an email with its own folder is still moved to that folder.

## Fetching extra folders

By default, TicketFox only fetches email from the folder under **Folder**, usually the Inbox. If you already sort email into folders with rules in the mailbox, you can have extra folders fetched in the **Folders** block, each with its own **Line**, **Operator group** and **Category**.

1. Save the mailbox first.
2. In the **Folders** block, click **Retrieve folders**.
3. Under **Add folder…**, choose the folder TicketFox should also fetch.
4. Set the line, operator group and category per folder. Empty = the mailbox default.
5. Click **Save**.

## Example

| Address | Line | Operator group | After processing move to folder |
| --- | --- | --- | --- |
| servicedesk@organisation.com (default) | First-line | Service desk | Processed |
| outages@organisation.com | Second-line | Infrastructure | Processed/Outages |
| website@organisation.com | Second-line | Web team | Processed/Website |

## Common problems

- **An email to the alias still gets the default values** – the address wasn't in To, CC or the delivery headers, for example because the email arrived via a forwarding rule. Check the mailbox **Log** to see whether *Address rule …* is shown for the email.
- **The folders could not be retrieved.** – the connection to the mailbox isn't working. Click **Test connection** and fix that error first.
- **There's no Retrieve folders button** – the mailbox hasn't been saved yet. Save first.

## See also

- [Mail import: automatically create a ticket from incoming email](/email/mail-import)
- [Spam prevention for mail import](/email/spam-prevention)
- [Set up categories and default operator group](/tickets/categories)
- [Priority matrix and durations (SLA)](/tickets/priority-matrix)
