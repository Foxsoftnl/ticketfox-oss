---
title: "Changing ticket numbering"
description: 'How to set the format of ticket numbers, for example "26 11 25 001", and decide when the sequence number starts again.'
source: "KI 000030, planning-aanvulling-ki-000030-nummering"
---

# Changing ticket numbering

Every ticket gets a unique number when it is created. By default it consists of the year, the month, the day and a sequence number, for example `26 11 25 001` for the first ticket on 25 November 2026. You can change this format, for example to write the year in full or make the sequence number longer.

## Before you start

- You need the **Ticket management settings** permission.
- A new format only applies to tickets you create afterwards. Existing tickets keep their number.

## Step by step

1. Go to the main menu (TicketFox logo) → **Settings** → **Module settings → Ticket management → Numbering**.
2. Change the format under **Format**. Click a building block below the field to add it at the end.
3. Under **Restart sequence number** choose when the sequence number starts at 1 again.
4. Check under **Example** what the number looks like and save.

## Building blocks

- `{YYYY}` – year with four digits, for example 2026.
- `{YY}` – year with two digits, for example 26.
- `{MM}` – month, for example 11.
- `{DD}` – day, for example 25.
- `{###}` – sequence number. The number of # is the number of digits, at least 2 and at most 8. With `{####}` the first number is 0001.

You may put spaces and other characters between the building blocks. The format is at most 40 characters and must contain a sequence number. The date in the number is the date the ticket was created.

## Restart sequence number

- **Every day** – the default. Suits a format that includes the day.
- **Every month** or **Every year** – suits a format with the month or year.
- **Never (continuous)** – the sequence number always keeps counting.

Choose a restart that matches the date in the format. It prevents duplicate numbers. If a number is already taken, TicketFox moves on to the next free number itself, but then the series is no longer neat.

## Examples

- `{YY} {MM} {DD} {###}` restarting every day → `26 11 25 001` (default).
- `{YYYY}-{#####}` restarting every year → `2026-00001`.
- `{YY}{MM} {####}` restarting every month → `2611 0001`.

## Numbering of changes, activities, problems, tasks and appointments

Changes, change activities, problems, tasks and appointments also get a number according to a configurable format. You use the same building blocks and the same choices under **Restart sequence number** as for tickets. Each type has its own page:

| Card type | Where | Permission | Default |
| --- | --- | --- | --- |
| Changes | Module settings → Change management → Change numbering | Change templates and change management settings | `W{YY}{MM} {###}`, restarting every month → `W2611 001` |
| Activities | Module settings → Change management → Activity numbering | Change templates and change management settings | `A{YY}{MM} {###}`, restarting every month → `A2611 001` |
| Problems | Module settings → Problem management → Numbering | Problem management settings | `P{YY}{MM} {###}`, restarting every month → `P2611 001` |
| Tasks | Module settings → Tasks → Numbering | Task settings | `T{YY}{MM} {###}`, restarting every month → `T2611 001` |
| Appointments | Module settings → Planner → Appointment numbering | Roles, day schedules and planner settings | `AP{YY}{MM} {####}`, restarting every month → `AP2611 0001` |

1. Go to the main menu (TicketFox logo) → **Settings** and open the page from the table. You only see the pages for changes, problems and tasks if those features are turned on.
2. Change the format under **Format** and under **Restart sequence number** choose when the sequence number starts at 1 again.
3. Check the first numbers under **Example** and save.

The same rules apply as for tickets: the format is at most 40 characters, contains a sequence number of 2 to 8 digits and only applies to new cards. A fixed prefix such as `W` or `CHG-` makes it clear straight away what kind of card it is; choose a different prefix for each type, so numbers don't look alike.

## After changing a format

- Existing cards keep their number.
- Numbers in texts (actions, descriptions) become clickable if they are in the **configured** format. Numbers in an old format are no longer recognised after the change and are then no longer clickable.
- Searching for a complete old number still works.
- Mail import only links an incoming email to a **ticket**. If the subject contains a change, activity or problem number, mail import creates a new ticket with a reference to that card. For that too, the number must be in the configured format.

## Tips

- Put the ticket number in the subject of outgoing email. Mail import then links a reply to the right ticket automatically.
- If there are more tickets in a day than the number of digits can handle, the sequence number simply gets one digit longer.

## Common problems

- **Email replies are not linked to the ticket** – Mail import looks in the subject for a number in the configured format, for example `INC-00042` or `2026/0042`, and also for the default format for older tickets. Spaces are ignored. The number must stand on its own: `XINC-00042` is not recognised. Check that the ticket number is in the subject of the email; most email programs keep it when replying.
- **Saving doesn't work** – The format contains no sequence number, or the sequence number has fewer than 2 or more than 8 #.

## See also

- [Mail import: creating tickets automatically from incoming email](/email/mail-import)
- [Setting up categories and default operator groups](/tickets/categories)
