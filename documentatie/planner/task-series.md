---
title: "Task series: recurring tasks on a fixed schedule"
description: "With a task series TicketFox creates tasks automatically on a fixed schedule, for example installing updates every first Tuesday of the month. The tasks are created in advance, so they appear in your queue, on the task board and on the planner."
source: "taken-takenreeksen"
---

# Task series: recurring tasks on a fixed schedule

With a task series TicketFox creates tasks automatically on a fixed schedule, for example installing updates every first Tuesday of the month. The tasks are created in advance, so they appear in your queue, on the task board and on the planner.

## Before you start

- The **Tasks** feature is on and you have the **Task series (recurring tasks)** permission.

## Creating a series

1. Choose **New task series** in the sidebar or via Modules → Tasks → **Task series**. From a saved task you can also use the **Make recurring** button; on a new, unsaved task use **Repeat…**. The task's details are then copied and that task belongs to the series.
2. Fill in the **brief description**. `{maand}`, `{jaar}`, `{datum}` and `{week}` are filled in per task with the planned date.
3. Fill in the **task template**: type, category, operator group, operator, status, **Duration (minutes)** and description. Every task gets these details; the end date is the start plus the duration.
4. Choose the **recurrence pattern**: daily, weekly (on which days), monthly, quarterly or yearly. For monthly you choose a fixed day or a weekday, such as the first Tuesday or the last Friday. Set the time, the start date and optionally an end date.
5. Click **Save**. The series is now *In preparation*: no tasks are created yet.
6. After saving you can link **objects** to the series. They are linked to every new task.

## Activating

Click **Activate**. TicketFox immediately creates the tasks from today up to the configured period ahead, one year by default. After that TicketFox tops up every night, so there is always that period planned ahead. A task is never created twice. The **Tasks** tab of the series shows all tasks in the series.

## Changing an active series

You can keep editing an active series. When you click **Save**, a window first shows how many future tasks will change. Then:

- If you changed the **recurrence pattern** (such as the day or the time), the future tasks that haven't started yet are rescheduled according to the new pattern.
- If you only changed the **template** (such as the description, operator group, operator or duration), those future tasks are updated. They keep their number.
- If you move the **end date** earlier, for example to today, the future tasks after that date are cancelled.

Tasks that have already been completed, whose start date has passed or that already contain an action always stay as they are.

## How far ahead

Under Settings → Module settings → Tasks → General → **Create tasks in advance (months)** you set how far ahead the tasks are created, from 1 to 36 months. The default is 12 months.

## Placeholders in the brief description

You can use placeholders in the brief description of a series. Each task the series creates then gets the right value for its own date. That way you can see straight away in an overview which month or week a task is about. The placeholders are in Dutch and work the same in every language.

| Placeholder | Becomes | Example |
| --- | --- | --- |
| `{maand}` | name of the month | December |
| `{jaar}` | year | 2026 |
| `{week}` | week number | 49 |
| `{datum}` | date of the task | 01-12-2026 |

Example: `Install updates {maand} {jaar}` becomes `Install updates December 2026` for the December task. Placeholders only work in a series; in a single task they stay exactly as you type them.
