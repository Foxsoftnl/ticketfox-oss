---
title: "Resolving, closing or archiving several tickets at once"
description: "From the ticket overview, resolve, close, archive, add to your basket or print several tickets in one go, and see which tickets were skipped."
source: "meldingen-bulkacties"
---

# Resolving, closing or archiving several tickets at once

Do you need to finish a whole series of tickets, for example after an outage has been fixed or to clean up test tickets? You can do that in one go from the ticket overview. Each ticket is processed separately, with the same rules as on the card: permissions, mandatory fields, history and notifications all apply as usual.

## Before you start

- **Resolve tickets** – write permission on *First-line tickets* or *Second-line tickets*.
- **Close tickets** – in addition, the *Closing tickets* permission.
- **Archive** – the *Archive* action on the ticket permissions.
- You only see the actions you have permissions for.

## Step by step

1. Open the overview of first-line or second-line tickets.
2. Tick the tickets in the first column. The box in the column header selects everything on the page. If you tick nothing, the action applies to the row that is currently selected.
3. Click **More** at the top right. The top of the menu shows how many tickets are selected.
4. Choose the action.

## The actions

| Action | What happens |
| --- | --- |
| Resolve tickets… | A window opens where you can type an action that is added to every ticket. With **Internal (not visible to the requester)** that action stays hidden from the requester. Click **Resolve tickets**. Tickets with empty mandatory fields are skipped. |
| Close tickets… | The same window. The tickets are closed, and therefore also resolved. When closing in bulk, empty mandatory fields are not checked, so you can also clean up incomplete tickets, such as spam or test tickets. |
| Archive | After confirmation the tickets are archived. No reason is asked here. |
| Add to basket | Bookmarks the tickets. You find them again under *My bookmarks*. |
| Print | Opens a printer-friendly version, with each ticket on its own page. |

## The result

- If everything worked, a short message at the bottom says how many tickets were processed. The processed tickets are unticked.
- If something was skipped, a window opens with *… succeeded, … skipped* and the reason per ticket. The skipped tickets stay ticked, so you can open and complete them straight away.

Reasons for skipping are, for example:

- *Already resolved.* or *Already closed.*
- *Already archived.* or *Archived ticket.*
- *First fill in: Category, Closure code.* – mandatory fields that are empty.
- *No permission to change this ticket.* or *No permission to close tickets.*
- *Already in your basket.*

You can process at most 500 tickets at once.

## See also

- [The ticket overview: filters, columns and views](/tickets/overview)
- [Resolving, closing or reopening a ticket](/tickets/resolve-and-close)
- [Archiving, unarchiving or deleting a ticket](/tickets/archive-and-delete)
- [Setting up mandatory fields on tickets](/tickets/mandatory-fields)
