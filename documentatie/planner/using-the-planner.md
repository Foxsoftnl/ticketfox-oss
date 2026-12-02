---
title: "Working with the planner: scheduling tickets and appointments"
description: "The planner shows, per operator group, who is on shift when, which tickets are due on which day and which appointments there are. You schedule a ticket by dragging it to an operator and a day."
source: "planning-planbord-gebruiken"
---

# Working with the planner: scheduling tickets and appointments

The planner shows the operators per operator group, with for each day their day schedule (when they are on shift), their appointments and their tasks: the open tickets with a target date on that day. On the left is the dispatch panel with tickets nobody has yet. That way you see at a glance who is busy and who still has room.

## Before you start

- To open the planner you need the **View planner / schedule** permission (read). To schedule tickets you also need write access on that permission, and write access on first-line or second-line tickets.
- Only operator groups with the *Visible on planner* task appear on the planner. If you see the message *No operator groups on the planner*, tick that task on the operator group card.
- Changing rosters and creating appointments require their own permissions. See [Rosters on the planner: day schedule per day and block roster](/planner/schedules) and [Creating, linking and finding appointments](/planner/appointments).

## Opening the planner

- Click **Planner** in the sidebar. If the button isn't there, add it via **Edit** at the bottom of the sidebar.
- Or go to the main menu (TicketFox logo) → **Modules** → block **Planner** → **Planner**.

The planner refreshes itself every minute while the tab is open. The **Refresh** button at the top right refreshes it straight away.

## What you see

- **Group row** (grey) – for each operator group, the tickets that are with the group but don't have an operator yet. The arrow before the name collapses or expands the group.
- **Operator rows** – for each operator and each day, the day schedule as a coloured bar, the appointments as white blocks and a blue counter with the number of tasks with a target date on that day. Click an operator's name to open their card.
- **Counters on the left** – grey: tasks without a target date; red: tasks whose target date was more than a week before this period, and tasks whose target date was in the week before this period.
- **Counter on the right** (blue) – tasks with a target date after this period.
- **Service windows** – a hatched strip at the top of a day shows when a default service window applies.

Hover over a bar, appointment or counter for more information. Click a counter to see the tasks as a list.

## Browsing and choosing the view

- Use **Previous**, **Today** and **Next** at the top to browse by week (or by day in the day view). The date field jumps to a date. The week number is shown next to the title.
- At the top right, choose **1** (Day view), **5** (Work week) or **7** (Week). If you click the header of a day, that day opens in the day view, with a time bar per hour.
- **Visible time** – choose from which time to which time a day runs and click **OK**. **Opening hours** takes you back to the default.
- **Show** – turn *Tasks (tickets by target date)*, *Appointments* and *Availability (day schedule)* on or off.
- The small filter next to *Operator groups* (**Choose groups**) lets you choose which groups you see. **Show all groups** shows them all again.

These choices only apply to you. TicketFox remembers them for next time.

## Scheduling a ticket

1. Open the dispatch panel with the **Open dispatch panel** button to the left of the planner. The number on the button is the number of tickets in the panel.
2. At the top of the panel, choose which tickets you see: *Not assigned to an operator*, *Without target date* or *All open tickets*. Optionally limit to one operator group and search by number, description, requester or organisation.
3. Drag a ticket to an operator's cell on a day.

TicketFox then assigns the ticket to that operator and to the operator group of the row, and sets the target date to that day. The time of the target date stays the same. If the ticket didn't have a target date yet, it becomes 17:00. The change is added to the ticket's history and the operator gets a notification, just like when assigning on the ticket itself.

- If you drag a ticket to the **group row**, it goes to that group without an operator, with the target date on that day.
- You can also drag a task from the list behind a counter, or a task already on a day, to another operator or day.
- Click a ticket to open it in its own tab.

## Moving an appointment

Drag an appointment to another operator or day. The duration stays the same. In the day view, the place where you drop it determines the new start time, in steps of 15 minutes. Click an appointment for a small window with the details, with **Edit** and **Open**.

## Common problems

- **No operator groups on the planner** – no active operator group has the *Visible on planner* task, or you have hidden groups via **Choose groups**.
- **Dragging doesn't work** – you don't have write access on *View planner / schedule* or on the tickets you want to schedule.
- **Resolved tickets don't appear on the planner** – they aren't shown by default. An administrator can turn that on in the planner settings.

## See also

- [Setting up the planner: roles, day schedules and settings](/planner/planner-settings)
- [Rosters on the planner: day schedule per day and block roster](/planner/schedules)
- [Creating, linking and finding appointments](/planner/appointments)
- [Operator groups and automatic assignment](/people/operator-groups)
- [Working hours, holidays and service windows](/tickets/working-hours)
