---
title: "Registering time spent and asking for it"
description: "Recording time spent on tickets, having TicketFox ask for it automatically when escalating, resolving or changing the status, and seeing the time in reports."
source: "bestede-tijd"
---

# Registering time spent and asking for it

With time registration you record how much time was spent on a ticket. That is useful for invoicing or to see where the time goes. You can fill in the time yourself with an action, or have TicketFox ask for it at set moments.

## Before you start

- You need the **Ticket management settings** permission (write) to change the settings.
- Time registration must be turned on: **Settings → Module settings → Ticket management → General**, tick box **Use time registration (time spent on actions)**.

## Filling in time with an action

If time registration is on, the action field of a ticket has a field for the time spent in minutes. Fill it in and save the ticket. The time is added to the action in the timeline and counts towards the ticket's total.

## Having TicketFox ask for the time automatically

1. Open **Settings → Module settings → Ticket management → General**.
2. Find the **Time spent** block. It is only there if time registration is on.
3. Tick the moments at which TicketFox should ask (see the table).
4. Choose whether the time is required and whether a reason is needed.
5. Click **Save**.

| Setting | What it does |
| --- | --- |
| When escalating and de-escalating | Ask when the ticket moves to the other line. |
| When resolving | Ask when the ticket is resolved. |
| When changing the status | Ask when the status of the ticket changes. |
| Time spent required (can only save after entering it) | The ticket is only saved once the time is filled in. |
| Ask for reason (short explanation of the time) | Ask for a short explanation besides the minutes, for example "Remote support session". |

Everything is off by default.

## What the operator sees

If an operator saves a ticket at one of the ticked moments, and no time has been filled in for that save yet, the **Time spent** window opens:

- Choose **5 min**, **15 min**, **30 min** or **60 min**, or fill in the number of **minutes** yourself.
- If asked, choose a reason from the list under **Reason** and optionally fill in an **Explanation (optional)**. You manage the reasons in the *Time registration reason* lookup list; if that list is empty, the reason is free text.
- Click **Save**. The ticket is saved, with the time as an action in the timeline.
- **Skip** saves without time. That button isn't there if the time is required.
- **Cancel** takes you back to the ticket; nothing is saved.

If the operator has already filled in the time with the action, the window doesn't appear. It isn't asked for a new ticket or for actions on several tickets at once from the overview.

The reason is shown in the timeline next to the minutes, for example *20 min · Remote support session*.

## Reports

Under **Main menu → Overview ▸ Reports → Standard reports** there are three reports on time spent:

- **Time spent per organisation** – the time per organisation of the requester.
- **Time spent per operator** – the time per operator who registered it.
- **Time spent per month** – the time per month, split per operator.

In your own report on the **Time spent (tickets)** source you can also group by **Reason** and **Explanation**.

These reports count each registration on the day it was made and for the operator who made it. Choose the period at the top, for example **Last month**. The total is at the bottom and **Export** downloads the result as a CSV file. Time on archived tickets also counts.

## Common problems

- **The Time spent block is missing** – time registration is off. First turn on **Use time registration (time spent on actions)** and save.
- **"Fill in the time spent."** – the time is required at this moment. Fill in the number of minutes.
- **It isn't asked** – time was already filled in for this save, or the moment isn't ticked.

## See also

- [Creating and exporting reports](/reports/reports)
- [Permission groups: deciding who can do what](/people/permission-groups)
