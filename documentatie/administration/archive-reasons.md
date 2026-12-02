---
title: "Setting up archive reasons"
description: "With the lookup list Archive reason you decide which reasons operators can choose from when they archive a card, and whether a reason is required."
source: "beheer-redenen-voor-archiveren"
---

# Setting up archive reasons

In TicketFox you archive cards you no longer use, such as persons who have left or assets that have been disposed of, instead of deleting them. When archiving, the operator chooses a reason, for example *Out of service* or *Created twice*. That way you can always see later why a card is no longer active. You decide which reasons are available in a single list that applies to all kinds of cards.

## Before you start

- You need the permission *General settings* with Write (permission group, section Administration).
- To archive a card yourself, you need the permission *Archive* on that section. That is separate from this list.

## Where to find it

Main menu (TicketFox logo) → **Settings** → **Functional settings → General lookup lists → Archive reason**.

## Step by step

1. Open the list *Archive reason*. A new environment starts with, among others, *No longer in use*, *Out of service*, *Left the organisation*, *Created twice*, *Sold or disposed of*, *Broken* and *Other*.
2. Use **Add** to add the reasons you are missing, and change names where needed.
3. Archive reasons you don't want to use with the archive button at the end of the row.
4. Set the order with the arrows, or turn on **Sort alphabetically**.
5. Click **Save** or press **Ctrl+S**.

## Required or not

- If there is at least one active reason in the list, a reason is **required**: in the *Archive* window, the Archive button stays greyed out until a reason has been chosen.
- If you never want to ask for a reason, archive all reasons. The window then only asks for confirmation.
- Choosing a default reason has no effect here: the operator always chooses.

## Where you see the reason

- In the header of an archived card: *Archived · \[reason\]*. Some cards also show a grey bar *Archived on \[date\] · reason: \[reason\]*.
- In the card's history and in the audit log.
- When a card is unarchived, the reason is cleared. If the card is archived again later, you choose a reason again.

If you archive a reason that is already used on cards, it simply stays on those cards. It just can't be chosen any more.

## See also

- [Archiving, unarchiving or deleting cards](/people/archive-and-delete)
- [Archiving, unarchiving and deleting assets](/assets/archive-and-delete)
- [Managing lookup lists: adding values, ordering, choosing a default and archiving](/administration/lookup-lists)
- [Audit log and history: finding out who did what and when](/administration/audit-log)
