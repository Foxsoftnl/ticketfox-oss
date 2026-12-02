---
title: "Audit log and history: finding out who did what and when"
description: "With the audit log and the History tab you can see who created, changed, archived or deleted a card or setting, with the old and new value per field, and who logged in."
source: "beheer-auditlog-en-geschiedenis"
---

# Audit log and history: finding out who did what and when

TicketFox automatically records what happens in your environment: every card or setting that is created, changed, archived, unarchived or deleted, every link, and every time someone logs in, logs out or tries to log in without success. For a change you see the old and the new value per field. That way you can always find out who did what and when, for example for a question from a colleague, an audit or a security incident.

You can view this information in two places:

- **Audit log** (in the main menu) – everything by everyone, with search, filters and export. Intended for administrators.
- **History tab** on a card – only what happened to that card.

## Before you start

- For the audit log you need the permission *View audit log (all actions by everyone)* (permission group, section Administration, Read only). Without that permission, Audit log is not in the main menu.
- You can see the History tab on a card if you are allowed to open the card itself.
- Nobody can change or delete entries in the audit log. Old entries only disappear through the retention period (see below).

## Where to find it

- Main menu (TicketFox logo) → **Audit log**. The audit log opens in its own tab, with the newest entries at the top.
- On a card: the **History** tab. It is available on persons, organisations, sites, locations, suppliers, person groups, operators, operator groups, permission groups and contracts, among others. Tickets and assets have their own history; see the pages about those sections.

## Step by step: looking something up in the audit log

1. Open main menu → **Audit log**.
2. In the search field *Search by card, name, value or IP address*, type for example a name, a ticket number or an old value. The list updates as you type.
3. Narrow the list down with the filters (see below).
4. Click an entry to expand it. You then see **Old** and **New** per field, and below that the explanation, **Via** (where the action came from) and the IP address.
5. To see everything for one card, click the link to show everything of that card in the expanded entry. You then see the card itself and everything that belongs to it, such as actions and attachments. A filter for that card appears above the list; remove it with the cross.
6. Use **Clear filters** to start again. Use **Refresh** to fetch the newest entries.

Click the name of an operator or person, or a card, to open it in a new tab. A deleted card can no longer be opened.

## The filters

| Filter | What you choose |
| --- | --- |
| Who | An operator, or *System (automatic)*, *Persons (self-service portal)* or *Unknown (failed login attempt)*. |
| Action | For example Created, Changed, Deleted, Archived, Unarchived, Linked, Unlinked, Logged in, Logged out, Login failed, Blocked (too many failures), Password reset, Two-factor authentication on or off, Exported or Sent. |
| Type | The kind of card, for example Ticket, Person, Operator, Category, Lookup list value or Setting. Only types that appear in the audit log are in the list. |
| From / Up to and including | A period by date. |

Actions that deserve extra attention (deleted, login failed, blocked and two-factor authentication off) are shown in red.

## What you see per entry

- **Timestamp** and **Who** – when and by whom. Automatic actions are recorded under *System*; actions by requesters in the self-service portal under the person's name.
- **Action**, **Type** and **Card** – what happened and to which card. If the card belongs to another card (for example an action on a ticket), that card is shown as well.
- **Change** – a short summary, for example *Status: In progress → Resolved*. Expanded, you see all fields.
- **Via** – *TicketFox* (operator workspace), *Self-service portal*, *System (scheduled task / mail import)*, *System (queue)* or *Data import* (with the name of the import file as explanation).

Passwords and other secret data are never shown. You only see that they were *(changed)* or *(cleared)*.

## Exporting

Click **Export** at the top right. You get a CSV file that you can open in Excel, with the same filters as on screen (up to 100,000 rows). Every changed value is on its own row, with the columns Timestamp, Who, Action, Type, Card, Belongs to, Field, Old, New, Explanation, Source and IP address. The export itself is also recorded in the audit log.

## The History tab on a card

The **History** tab shows the audit log entries about that card and what belongs to it, newest first, with the columns **Date**, **By**, **Action** and **What**. Click an entry to see the old and new value per field. You see the last 300 entries; look up older entries in the audit log.

## How long is it kept

- By default, entries older than **24 months** are deleted every night. You can change this under main menu → **Settings** → **Functional settings → Responsible data use**, field *Delete audit log entries after (months)*. 0 means never delete.
- When an archived person is anonymised, that person's name and changed values also disappear from the audit log. The entries themselves remain.

## Common problems

- **Audit log is not in the main menu** – you don't have the permission *View audit log*. Ask an administrator to add it to your permission group.
- **An old change can no longer be found** – the entry is older than the retention period and has been cleaned up.
- **Who shows an email address or login name instead of a name** – that is a failed login attempt or a temporary block. You can find these entries with the filter Who set to *Unknown (failed login attempt)* or Action *Login failed*.

## See also

- [GDPR: anonymising and setting retention periods](/administration/gdpr)
- [Permission groups: deciding who can do what](/people/permission-groups)
- [Account blocked or password forgotten](/security/account-locked)
