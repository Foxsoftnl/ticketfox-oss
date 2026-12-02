---
title: "Archiving, unarchiving or deleting a ticket"
description: "Archiving a ticket with a reason, finding an archived ticket again and unarchiving it, and permanently deleting a ticket."
source: "meldingen-archiveren-verwijderen"
---

# Archiving, unarchiving or deleting a ticket

An archived ticket no longer appears in the normal overviews, but it is kept and can still be found. Use archiving for tickets that are finished or no longer needed. Deleting removes a ticket permanently; only do that for tickets that should never have existed, such as test tickets.

## Before you start

- To archive and unarchive you need the *First-line tickets* or *Second-line tickets* permission with the *Archive* action.
- To delete you need the *Delete* action on the same permissions.

## Archiving a ticket

1. Open the ticket and choose **More → Archive**.
2. In the window, choose a **Reason for archiving**. It is required if your environment has reasons set up.
3. Click **Archive**.

The header of the card then shows the label *Archived*, followed by the reason. The change is also on the **History** tab.

You manage the reasons under **Settings → Functional settings → General lookup lists → Archive reason**.

## What does archived mean?

- The card is read-only. Fields and the action field are grey and **Save** does not work.
- No more email can be sent about the ticket.
- The ticket no longer appears in the overviews, unless you use the **Archived cards** filter.
- If you still want to change something, unarchive the ticket first.

## Finding archived tickets

1. Open the ticket overview and click the **FILTER:** line below the title.
2. Under **Archived cards** choose *Archived only* or *Active and archived*.

## Unarchiving

Open the archived ticket and choose **More → Unarchive**. No reason is asked. The ticket can be changed again straight away.

## Archiving automatically

Closed tickets can be archived automatically after a number of days. Set this under **Settings → Module settings → Ticket management → General** with **Automatically archive closed tickets after (days)**. 0 means never.

## Deleting a ticket

1. Open the ticket and choose **More → Delete**.
2. Confirm in the window *Permanently delete ticket …?* with **Delete**.

Deleting cannot be undone. If in doubt, archive.

## Common problems

- **This card is archived and cannot be changed. Unarchive it first.** – You are trying to save an archived ticket, for example from a tab that was already open. Unarchive the ticket first.
- **I don't see Archive or Delete in the menu.** – You are missing the permission for it. Ask your administrator.

## See also

- [Resolving, closing or reopening a ticket](/tickets/resolve-and-close)
- [Resolving, closing or archiving several tickets at once](/tickets/bulk-actions)
- [GDPR: anonymising and setting retention periods](/administration/gdpr)
