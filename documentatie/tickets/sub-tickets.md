---
title: "Sub-tickets: splitting up a ticket"
description: "Splitting a second-line ticket into sub-tickets for other operator groups, following progress and finishing the parent ticket."
source: "meldingen-deelmeldingen"
---

# Sub-tickets: splitting up a ticket

Sometimes several operator groups each have to do part of a ticket. For example for a new employee: one group creates the account, the other supplies the laptop. You then split the ticket into **sub-tickets**. The original ticket is the **parent ticket**; each sub-ticket gets the number of the parent ticket followed by a sequence number: -1, -2 and so on.

## Before you start

- By default you create sub-tickets from a second-line ticket. A sub-ticket is itself always second-line.
- You need write permission on the parent ticket and permission to create second-line tickets.
- A sub-ticket cannot have sub-tickets of its own.

## Creating a sub-ticket

1. Open the parent ticket and go to the **Sub-tickets** tab. Click **New sub-ticket**, or choose **Create → Ticket…**.
2. In the window, tick what should be copied from the parent ticket, such as the requester details and the request.
3. Click **Sub-ticket**. A new card opens with the label *Sub-ticket of …*.
4. Choose the **Operator group** that will pick up this part. It is deliberately empty, because a sub-ticket usually goes to another group.
5. Adjust the brief description to the part that needs to be done and click **Save**.

The timeline of the parent ticket shows *Sub-ticket … created: …*.

## Following progress

The **Sub-tickets** tab on the parent ticket shows all sub-tickets with number, brief description, operator group, operator, status, resolved and target date, and at the top how many are resolved. Click a sub-ticket to open it. From a sub-ticket you go back to the parent ticket by clicking the *Sub-ticket of …* label.

When a sub-ticket is resolved, this is shown in the timeline of the parent ticket. When all sub-tickets are resolved, *All sub-tickets are resolved* appears and the operator of the parent ticket gets a notification. If the parent ticket has no operator, the operator group gets the notification.

## Finishing the parent ticket

If you resolve or close the parent ticket while sub-tickets are still open, the window *There are still open sub-tickets* appears with the list. Choose **Resolve anyway** to continue; the sub-tickets then stay open. Or choose **Cancel** and finish the sub-tickets first.

You only resolve a sub-ticket itself. It has no Closed tick box and no Escalate button.

## Settings for administrators

Go to **Settings → Module settings → Ticket management → Sub-tickets**:

- **Sub-tickets for first-line tickets too** – by default only second-line tickets can have sub-tickets. If you turn this on, first-line tickets can have them too. The sub-tickets themselves stay second-line.
- **Default duration** – the duration a new sub-ticket gets if you don't choose a duration or target date yourself.

In the ticket overview you find all sub-tickets with the **Type** filter: *Sub-tickets*.

## Common problems

- **I don't see the Sub-tickets tab.** – The ticket is first-line (and sub-tickets for first-line tickets are turned off), or the ticket is a sub-ticket itself.
- **A sub-ticket always stays second-line.** – A sub-ticket cannot go to the first line. If needed, create a normal first-line ticket via **Create → Ticket…**.

## See also

- [The ticket card: requester, details, planning and handling](/tickets/ticket-card)
- [Resolving, closing or reopening a ticket](/tickets/resolve-and-close)
- [Major incidents: one outage, many requesters](/tickets/major-incidents)
