---
title: "Priority matrix and durations (SLA)"
description: "TicketFox determines a ticket's priority from urgency and impact, and the target date from the duration that belongs to that priority. This is how you set up the values, the matrix and the durations."
source: "KI 000029"
---

# Priority matrix and durations (SLA)

The priority of a ticket follows from two questions: how quickly must it be solved (**urgency**) and how many people or processes does it affect (**impact**). In the priority matrix you record which priority belongs to each combination. Each priority has a **duration**, and that determines the **target date** of the ticket. That way your agreements on resolution times (SLA) are applied automatically to every ticket.

## Before you start

- You need the **Ticket management settings** permission.
- Set up the working hours and public holidays correctly. The target date only counts working time.

## Step 1: filling the lookup lists

Go to the main menu (TicketFox logo) → **Settings** → **Module settings → Ticket management → Lookup lists** and fill these lists, in this order:

1. **Duration** – for example "4 hours", "1 working day", "3 working days". Under **Duration (working minutes)** fill in the number of working minutes. The screen shows after it roughly how many working days that is, calculated at 480 minutes per working day.
2. **Priority** – for example P1 to P4. Choose per priority the **Duration 1st line** and optionally a different **Duration 2nd line**. Empty for the 2nd line means the same as the 1st line. With **Colour** the priority stands out in overviews.
3. **Impact** and **Urgency** – for example "One person", "Department", "Whole organisation" and "Low", "Normal", "High".

## Step 2: filling in the matrix

1. Go to **Ticket management → Priority matrix**.
2. You see a grid with the urgencies in the rows and the impacts in the columns.
3. In each cell choose the priority that belongs to that combination and save.

## How it works on a ticket

- When you choose urgency and impact on a ticket, TicketFox fills in the priority according to the matrix.
- When the priority changes, the ticket gets the duration of that priority for its line.
- The target date is the start time plus the duration, counted only within working days and working hours. Example: working hours until 17:00, ticket on Friday at 16:00 with a duration of 120 minutes. Friday counts 60 minutes and the target date is on Monday one hour after the start of the working day.
- An empty cell in the matrix means: no automatic priority.

## Settings that count

Under **Ticket management → General**:

- **Target date is determined by** – *Time of reporting + duration* (default) or *Time of change + duration*.
- **Duration when (de-)escalating** – *Leave as is* (default), *Clear*, *Default value* or *Again via priority (duration of the new line)*.
- **Pause target date/SLA while a ticket is on hold** – the time on hold is added to the target date. You set which statuses are on hold in the **Status** lookup list with *On hold (SLA paused)*.

## Tips

- Keep the lists short: three or four values per list is usually enough.
- In a self-service portal form you can prefill impact and urgency. An urgent tick box gives the ticket the top urgency from the list. So put the most urgent value at the top.

## See also

- [Working hours, public holidays and service windows](/tickets/working-hours)
- [Setting up categories and default operator groups](/tickets/categories)
- [Creating services and forms in the self-service portal](/self-service-portal/services-and-forms)
- [Creating and exporting reports](/reports/reports)
