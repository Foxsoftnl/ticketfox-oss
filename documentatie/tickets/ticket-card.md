---
title: "The ticket card: requester, details, planning and handling"
description: "How the ticket card is laid out, what is in each block and on each tab, and how to create and save a new ticket."
source: "meldingen-de-meldingkaart"
---

# The ticket card: requester, details, planning and handling

Every ticket has its own card, which opens in its own tab. The fields are on the left, divided over collapsible blocks. On the right you see the requester's request at the top, below it the field for a new action, and below that the timeline with all actions, newest first.

TicketFox has two kinds of tickets:

- **First-line ticket** – handled by the service desk itself, usually straight away or within a short time.
- **Second-line ticket** – goes to an operator group with specialist knowledge. A first-line ticket becomes second-line by escalating it.

## Before you start

- You need the *First-line tickets* and/or *Second-line tickets* permission: *Read* to view a ticket, *Create* for new tickets and *Write* to change them.
- Without write permission, or if the ticket is archived, the card is read-only: the fields are grey and the **Save** button doesn't work.
- The administrator sets which fields are visible and required. See [Setting up mandatory fields on tickets](/tickets/mandatory-fields).

## Creating a new ticket

1. In the main menu choose **New ▸ Tickets ▸ First-line ticket** or **Second-line ticket**. In the ticket overview you can also use **New first-line ticket** or **New second-line ticket**.
2. In the **Requester** block, look up the person under **Requester name**. Organisation, phone and email are copied.
3. Fill in the **Brief description** and type the **Request**: what the requester is asking or reporting.
4. Fill in the other fields. An asterisk means required.
5. Click **Save**. The ticket number is already at the top of the card and becomes final when you save.

On a new ticket you can already prepare links and files on the **Links** and **Attachments** tabs. They are added when you first save.

## The blocks

Click the title of a block to expand or collapse it. A collapsed block shows a short summary of the filled-in fields. On an existing ticket, **Requester** and **Planning** are collapsed by default. A block with an empty required field always expands automatically.

| Block | What it contains |
| --- | --- |
| Requester | Requester name, organisation, phone number and email, and optionally extra details such as department or site. With the button with the three dots you open the person card, create a new person or choose *Unregistered requester* for someone without a person card (if that is allowed). If you change the phone or email of a registered requester, the person card is updated if you have the *Persons* permission (write). |
| Details | Brief description, entry type, ticket type, category, subcategory and external number. Below Category a suggested category may appear based on the keywords in the brief description; click it to apply it. |
| Object/location | The object (asset) the ticket is about and the site. With an object, the **Object info** tab appears. |
| Planning | Impact and urgency. TicketFox calculates the priority, duration and target date from these via the priority matrix. You can also change them yourself. |
| Handling | Operator group, operator, supplier, status, the **Resolved** and **Closed** tick boxes and the closure code. With the *Assign to me* button next to Operator you assign the ticket to yourself. |
| Feedback | Only if the requester has given feedback: the number of stars, the explanation and the date. |

## The card header

- Click the **ticket number** to copy it.
- Labels next to the title show what is going on: *Past target date*, *On hold*, *Closed*, *Archived*, *Sub-ticket of …* or *Idle (… days)* if a second-line ticket has had no new action for longer than the monitored period.
- With the **star** you bookmark the ticket. The refresh button fetches the latest details.
- **Escalate** or **De-escalate** moves the ticket to the other line. See [Escalating or de-escalating a ticket](/tickets/escalate).
- **Create** – a new ticket based on this ticket, a major incident, a problem or a change (depending on your permissions).
- **More** – among others *Apply standard solution*, *Link to problem…*, *Mail to requester*, *Copy ticket number*, *Print*, *Archive* and *Delete*.

## A new ticket based on this ticket

Is someone calling about the same subject, or is a second ticket needed? Choose **Create → Ticket…**. In the *New ticket* window, tick what should be copied:

- **Copy requester details**
- **Copy request**
- **Copy data from the action field** – the text you currently have in the action field, even if it hasn't been saved yet.
- **Copy other details** – brief description, type and category, object, planning and operator (group). The status is never copied.

Then choose **First-line ticket**, **Second-line ticket** or, where possible, **Sub-ticket**. TicketFox remembers your last choice.

## The tabs

- **General** – the fields, the request and the timeline.
- **Information** – report date, triage, totals (actual duration, duration until resolved, time on hold and registered time, in working time), whether the target date was met, the escalation details and the link to a major incident.
- **Links** – linked persons, assets, knowledge articles, appointments, problem, changes and activities.
- **Sub-tickets** – only on tickets that can have sub-tickets.
- **Object info** – the asset card of the chosen object.
- **Attachments** – documents and sent email messages.
- **History** – every change with date, who, which field and the old and new value.

At the bottom of the card you see when and by whom the ticket was created and last changed.

## Saving

Click **Save**. Only the fields you changed are saved. If a required field is still empty, a window opens with the fields you still need to fill in. See [Setting up mandatory fields on tickets](/tickets/mandatory-fields).

If you refresh the page before saving, TicketFox keeps what you entered in the action field and the fields, so you don't lose anything.

## Common problems

- **This operator group does not handle first-line (or second-line) tickets.** – The chosen group doesn't belong to this line. Choose another group, or have the administrator change the group's tasks.
- **Choose an operator group.** – A ticket must always be in an operator group. Choose one, or set a default group on the category.
- **This card is archived and cannot be changed. Unarchive it first.** – See [Archiving, unarchiving or deleting a ticket](/tickets/archive-and-delete).

## See also

- [Setting up mandatory fields on tickets](/tickets/mandatory-fields)
- [Actions and the timeline of a ticket](/tickets/actions-and-timeline)
- [Working on a ticket together: who has it open and who changed it](/tickets/working-together)
- [Setting up categories and default operator groups](/tickets/categories)
- [Priority matrix and durations (SLA)](/tickets/priority-matrix)
- [Finding your way in TicketFox: main menu, sidebar and tabs](/getting-started/navigating)
