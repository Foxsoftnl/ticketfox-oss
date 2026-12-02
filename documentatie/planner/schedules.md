---
title: "Rosters on the planner: day schedule per day and block roster"
description: "This is how you roster operators on the planner: choose a day schedule per day, fill many days at once with the paintbrush, or create a block roster that repeats every few weeks."
source: "planning-roosters"
---

# Rosters on the planner: day schedule per day and block roster

Who is on shift when is shown on the planner as a coloured bar per operator per day. That bar comes from the roster. There are three ways to roster: a fixed **block roster** per operator that repeats, separate **exceptions** per day, and the **paintbrush** to put a day schedule on many days quickly.

## Before you start

- You need the **Rosters (daily schedule of operators)** permission: read to view a block roster, write to roster.
- The roles and day schedules must already exist. See [Setting up the planner: roles, day schedules and settings](/planner/planner-settings).

## Creating a block roster

A block roster is a cycle of 1 to 8 weeks that repeats, for example a four-week roster with every other Friday off.

1. On the planner, move your mouse over the operator's name and click the **Block roster (repeating weekly pattern)** icon.
2. Under **Cycle of**, choose the number of weeks.
3. Under **Week 1 starts on**, choose the week in which the cycle starts. TicketFox shows which week of the cycle the current week falls in.
4. Click a day schedule or **Not rostered** at the top. Then click the days in the grid, or hold down the mouse button and drag across several days.
5. If the operator already has exceptions from today onwards, you can clear them all at once with the tick box at the bottom. If you leave it unticked, they stay and take precedence over the block roster.
6. Click **Save**.

**Delete block roster** removes the block roster. The days then fall back to the default day schedule.

## Changing one day (exception)

1. On the planner, click in the operator's cell on that day.
2. Under **Day schedule**, choose one of the day schedules. You only see the day schedules available for that operator group.
3. Or choose **Custom times…**, set the segments and click **Apply**.

- **Clear** – the operator is not rostered that day.
- **Back to block roster** – remove the exception. The block roster or the default day schedule applies again.

At the top of the window you see the current times for that day. If it says *(default)* after them, the day comes from the block roster or the default day schedule.

## Many days at once: the paintbrush

1. At the top right of the planner, click the paintbrush button (**Paintbrush: apply day schedule**) and choose a day schedule. You can also choose **Back to block roster / default** or **Not rostered (clear)**.
2. Click a day or drag across several days and operators. Every cell you touch gets that day schedule straight away.
3. Stop with **Stop painting** in the bar *Click or drag across days to apply …*, or choose the day schedule again in the list.

## Order

For each day: an exception on that day takes precedence over the block roster, and the block roster takes precedence over the default day schedule from the planner settings.

## Common problems

- **Clicking a day does nothing** – you don't have permission to roster or to create appointments, or the paintbrush is still on.
- **The block roster doesn't show on a day** – there is an exception on that day. Choose **Back to block roster**.
- **A day schedule is missing from the list** – it isn't available for the operator group of that row.

## See also

- [Setting up the planner: roles, day schedules and settings](/planner/planner-settings)
- [Working with the planner: scheduling tickets and appointments](/planner/using-the-planner)
