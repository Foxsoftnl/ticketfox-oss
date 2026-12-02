---
title: "Resolving, closing or reopening a ticket"
description: "The difference between resolved and closed, how to resolve a ticket or close it with a closure code, how to reopen it and what TicketFox does automatically."
source: "meldingen-gereed-afmelden"
---

# Resolving, closing or reopening a ticket

You finish a ticket in two steps. First you **resolve** it: the operator is done. Then it is **closed**: the ticket is finished for good. Between those two moments the requester can still let you know that it isn't solved after all.

## Before you start

- To resolve you need write permission on *First-line tickets* or *Second-line tickets*.
- To close you also need the *Closing tickets* permission. Without it there is a padlock next to the **Closed** tick box.

## Resolving

1. Open the ticket and expand the **Handling** block.
2. Tick **Resolved**, or choose a status that means resolved.
3. Type an action with the solution.
4. Click **Save**.

The tick box and status go together: if you tick **Resolved**, the ticket gets the status that means resolved. If you choose such a status, the tick box is ticked automatically. After saving, the timeline shows *Ticket resolved* and the date and time appear next to the tick box.

## Closing

1. In the **Handling** block, tick **Closed**. A closed ticket is always resolved too.
2. Choose a **Closure code**, for example *Solved* or *Duplicate ticket*. This field appears as soon as you close.
3. Click **Save**.

The header of the card then shows the label *Closed* and the timeline shows *Ticket closed*. A sub-ticket has no Closed tick box; you only resolve it.

## Reopening

Clear the **Resolved** tick box (and **Closed**, if ticked), or choose a status that doesn't mean resolved, and save. The ticket is open again and the timeline shows *Ticket reopened*.

A ticket can also reopen by itself, for example when the requester indicates in the self-service portal that it isn't solved after all.

## Settings for administrators

Go to **Settings → Module settings → Ticket management → General**:

- **Automatically close resolved tickets after (days)** – within this period the requester can still respond. 0 means never close automatically.
- **Automatically archive closed tickets after (days)** – 0 means never.
- **Use closure code** – if you turn this off, the Closure code field disappears.

You set which statuses mean resolved or closed under **Ticket management → Lookup lists → Status** with the *Means resolved* and *Means closed* tick boxes. The closure codes are under **Lookup lists → Closure code**. If you want certain fields to be filled in before a ticket is resolved or closed, choose *Required when resolving or closing* or *Required when closing*. See [Setting up mandatory fields on tickets](/tickets/mandatory-fields).

## Good to know

- If a ticket still has open sub-tickets, TicketFox warns you before you resolve it. See [Sub-tickets: splitting up a ticket](/tickets/sub-tickets).
- Resolving a major incident doesn't close the linked tickets automatically. TicketFox then offers to open the close wizard. See [Major incidents: one outage, many requesters](/tickets/major-incidents).
- You can resolve or close several tickets at once from the overview. See [Resolving, closing or archiving several tickets at once](/tickets/bulk-actions).

## Common problems

- **You do not have permission to close tickets.** – Ask your administrator for the *Closing tickets* permission, or only resolve the ticket.
- **Window Not everything has been filled in yet** – a field is required when resolving or closing. Fill in the listed fields and save again.

## See also

- [Setting up mandatory fields on tickets](/tickets/mandatory-fields)
- [Archiving, unarchiving or deleting a ticket](/tickets/archive-and-delete)
- [Resolving, closing or archiving several tickets at once](/tickets/bulk-actions)
