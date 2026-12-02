---
title: "Resolving and closing a problem with the Closing wizard"
description: "Resolving and closing a problem or known error, and resolving or closing all linked tickets in one go with the Closing wizard."
source: "problemen-gereed-afmelden"
---

# Resolving and closing a problem with the Closing wizard

Once a problem is solved, you also want to handle all tickets linked to it. With the **Closing wizard** you do that in one go: you choose the status, write one action text and decide whether the requesters get a resolution notice.

## Before you start

- You have *Write* on **Problems (problem operator)**.
- To change tickets you need *Write* on **First-line tickets** and/or **Second-line tickets**. Tickets you have no write permission on are skipped.
- To close tickets (not just resolve them) you also need the **Closing tickets** permission.

## Resolving and closing the problem

1. Open the problem. On the **Additional information** tab, fill in the **Closure code** and the **Cause** if needed.
2. On the **General** tab under *Handling*, tick **Resolved**. You can only tick **Closed** once Resolved is ticked. If you choose a **Status** that *Means resolved (solved)* or *Means closed*, the boxes are ticked automatically.
3. Click **Save**. The timeline shows *Problem resolved* or *Problem closed*.

You handle a known error the same way on the **Known error** tab.

## Handling the linked tickets

If open tickets are still linked, TicketFox asks after saving whether you want to resolve or close them now with the Closing wizard. You can also start the Closing wizard later on the **Links → Tickets** tab with the **Closing wizard** button.

1. **Tickets** – choose *Everything*: the Closing wizard handles all linked tickets that have not been closed yet.
2. **Status** – choose a ticket status that resolves or closes the ticket (required).
3. **Action** – fill in the text that goes into the action field of all tickets. For a known error, the solution is already filled in.
4. Under **Resolution notice to the requesters**, choose *Compose one resolution notice for everyone* (it opens as an email you can adjust after Finish), *Send the standard emails from automations immediately* or *No email*.
5. **Finish** – click **Finish**. With many tickets this may take a while.
6. **Result** – you see how many first-line and second-line tickets were changed and which were skipped.

The problem's timeline shows *… linked ticket(s) resolved/closed with the Close wizard*.

## Common problems

- **"Choose a status that resolves or closes the ticket."** – the chosen status does not have *Means resolved* or *Means closed* in the lookup list.
- **"You are not allowed to close tickets."** – choose a status that only resolves, or ask for the *Closing tickets* permission.
- **Tickets are skipped** – they were already closed, or you have no write permission on that line.
- **The Closing wizard button is missing** – all linked tickets are already closed, or you only have read permission on the problem.

## See also

- [Creating a problem and linking tickets](/problems/create-and-link)
- [Registering a workaround and known error](/problems/known-errors)
- [Permission groups: deciding who can do what](/people/permission-groups)
