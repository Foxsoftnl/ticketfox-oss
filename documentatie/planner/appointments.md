---
title: "Creating, linking and finding appointments"
description: "An appointment reserves an operator's time on the planner, for example for a visit on site. You create it from the planner, from a ticket or on its own, and link it to tickets, changes, problems and persons."
source: "planning-afspraken"
---

# Creating, linking and finding appointments

With an appointment you schedule an operator for a certain time, for example to visit a requester. The appointment appears as a block on the planner and has its own number, such as `AP2611 0001`. An appointment can belong to a ticket and can also be linked to other cards.

## Before you start

- You need the **Appointments** permission: create to make an appointment, write to change or move it, delete to remove it.
- Anyone who can view the planner can also open and read appointments.

## Creating an appointment

There are three ways:

- **On the planner** – click in an operator's cell on a day and click **Appointment**. The operator and date are already filled in; the appointment starts at the beginning of their shift and lasts one hour.
- **From a ticket** – on the ticket, open the **Links** tab, choose **Appointments** and click **Schedule appointment**. The brief description, contact person (the requester) and site are copied from the ticket.
- **On its own** – via the main menu (TicketFox logo) → **Modules** → block **Planner** → **New** → **Appointment**, or with **New** in the Appointments overview.

The appointment card opens as a tab. Fill in:

- **Requester** – **Contact person**, **Site** and **Location** (a room within the site).
- **Brief description** – required, up to 150 characters.
- **Planning** – **Starts at** and **End**. The end must be after the start.
- **Handling** – the **Operator** (required) and optionally the **Ticket**. Under **Shift** you see the operator's shift on that day, with the appointment in it. That way you can see straight away whether the appointment falls within their shift.
- **Description** – on the right, for all the details.

Save. The appointment gets a number and appears on the planner. If you chose a ticket, a system line *Appointment … scheduled: …* is added to that ticket's timeline.

## Linking to other cards

1. Open the appointment and go to the **Links** tab.
2. Choose **Tickets**, **Problems**, **Changes**, **Activities** or **Persons**. You only see the types you have permissions for and that are turned on in your environment.
3. Click **Link** and choose the card. **Unlink** removes a link.

On the linked ticket, change, activity or problem you see the appointment under **Links → Appointments**. You always create the link from the appointment.

## Finding and changing appointments

- **Overview** – main menu → **Overview ▸ Planner ▸ Appointments**. You see the columns Appointment number, Subject, Operator, Starts at, End and Ticket. Search by description or number.
- **On the planner** – click an appointment for a small window with the time, operator, person, place and ticket. Choose **Open** or **Edit**. Drag the appointment to another operator or day to move it.
- **On a ticket** – under **Links → Appointments**. Appointments in the past are shown in grey.

## Numbering

Appointment numbers are by default `AP`, the year and month, and a four-digit sequence number that starts again each month. An administrator can change that format under Settings → **Module settings** → **Planner** → **Appointment numbering**. How a number format works is explained in [Changing ticket numbering](/tickets/numbering).

## See also

- [Working with the planner: scheduling tickets and appointments](/planner/using-the-planner)
- [Rosters on the planner: day schedule per day and block roster](/planner/schedules)
- [Changing ticket numbering](/tickets/numbering)
- [Showing or hiding system actions in the timeline](/tickets/system-actions-in-timeline)
