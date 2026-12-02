---
title: "Tasks: working with operational activities"
description: "A task is recurring or planned work that isn't a ticket, such as maintenance, installing updates or checking a backup. You plan it with a start and end date, assign it and complete it as Resolved, Skipped or Anomaly."
source: "taken-werken-met-taken"
---

# Tasks: working with operational activities

A task is recurring or planned work that isn't a ticket, such as maintenance, installing updates or checking a backup. You plan it with a start and end date, assign it and complete it as Resolved, Skipped or Anomaly.

## Before you start

- The **Tasks** feature is turned on via Settings → **Functional settings** → **Features (on/off)**. It is off by default.
- Your permission group has the **Tasks (operational activities)** permission.
- The operator group and the operator have the group task **Task operator**. Only they can be chosen on a task. See [Operator groups and automatic assignment](/people/operator-groups).

## Creating a task

1. Choose **New task** in the sidebar, or via the main menu → **Modules** → block **Tasks** → **Task**.
2. Fill in the **brief description** and optionally choose the **type of task** and the **category**.
3. Under **Planning**, set the start date and the end date.
4. Under **Task handling**, choose the operator group, the operator and the status. Describe on the right what needs to be done.
5. Click **Save**. The task gets a number, such as `T2611 001`.

Does the task need to happen more often? Click **Repeat…**. A new task series opens with what you had already filled in. See [Task series: recurring tasks on a fixed schedule](/planner/task-series).

## Task from a series

If the task belongs to a series, the series is shown at the top of the task and you open it with **Manage series**. On a single task, that place shows **Make recurring**.

## Updating and time spent

- Write what you did in the **Action** field. The actions appear with the system lines in the timeline, just like on a ticket.
- Under **Time spent**, fill in how much time you spent on it (hh:mm). The total is shown next to it. If this is set up, TicketFox also asks for the time in a window when you complete the task or change the status.

## Completing

Under **Complete**, click one of the three buttons and save:

- **Resolved** – the task has been carried out.
- **Skipped** – the task was deliberately not carried out.
- **Anomaly** – the task has been carried out, but something unusual happened.

Give a **reason**. For Skipped and Anomaly it is required by default. To reopen the task, click the same button again and save.

## Links, attachments and history

- On the **Links** tab you link tickets, sites, locations and objects. A task with an object also appears among the events on the asset card.
- **Create → First-line ticket** or **Second-line ticket** creates a ticket that is already linked to the task, with the brief description, category and object filled in.
- On the **Attachments** tab you add files. The **History** tab shows all changes.
- **More → Archive** removes a task from the overviews.

## Where you see tasks

- **Tasks overview** – filter by operator group, by *Assigned to me*, *Me and my operator groups* or *Unassigned (in my groups or the selected group)*, and by *To do (begin date reached)*, *Not completed*, *Overdue (end date passed)*, *Today*, *This week* or *Completed*. Overdue tasks are shown in red.
- **Home** – in *My tasks* the Tasks queue counts per operator group, as soon as the start date is reached.
- **Task board** and **planner** – tasks appear next to the tickets.
- **Mobile app** – choose in a view whether you want to see tickets, tasks or both.
- **Reports** – with the Tasks source, for example completed or overdue tasks. See [Creating and exporting reports](/reports/reports).

## Settings

Under Settings → **Module settings** → **Tasks** → **General** you set: how far ahead series plan, the status and duration of a new task, whether the category is shown on the task, when a reason is required and when time spent is asked for. Under **Tasks** you also find the **Numbering** (default `T{YY}{MM} {###}`) and the lookup lists **Task type** and **Task status**.
