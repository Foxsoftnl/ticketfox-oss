---
title: "Setting up the planner: roles, day schedules and settings"
description: "Before you work with the planner, you define which roles there are (such as shift or day off), which day schedules you use and what the default is for every operator."
source: "planning-planbord-inrichten"
---

# Setting up the planner: roles, day schedules and settings

On the planner every operator has a day schedule for each day: one or more time slots (segments) with a role, for example *Shift* from 08:30 to 12:30 and *Day off* in the afternoon. The roles determine the colour on the planner and whether someone is present at that time. The day schedules are the fixed blocks you build a roster from. You set this up once; after that, planners roster with a few clicks.

## Before you start

- You need the **Roles, day schedules and planner settings** permission.
- For every operator group that should appear on the planner, turn on the *Visible on planner* task. You do this on the operator group card.
- Work in this order: first roles, then day schedules, then the default day schedule.

## Step 1: creating roles

1. Go to the main menu (TicketFox logo) → **New ▸ Planner ▸ Role**. You find the overview under **Overview ▸ Planner ▸ Roles (planner)**.
2. Fill in on the card:
    - **Name** – for example Shift, On-call, Day off or Sick. The name must be unique.
    - **Brief description** – optional.
    - **Colour** – the colour of the bar on the planner.
    - **Show hatched** – show the bar striped, useful to make absence stand out.
    - **Availability** – *Present* or *Absent*. A time slot with an absent role doesn't count as a shift. TicketFox Mobile uses this, for example, to send push notifications only during a shift.
3. Under **Available for**, choose *All operator groups*, or untick it and choose the groups.
4. Save.

## Step 2: creating day schedules

1. Go to the main menu → **New ▸ Planner ▸ Day schedule**. You find the overview under **Overview ▸ Planner ▸ Day schedules**.
2. Enter a unique **Name**, for example Early shift, and optionally a **Brief description**.
3. Under **Segments**, set the start time, end time and role for each time slot. **Add segment** adds a time slot; the bin removes one. A day schedule has at least 1 and at most 12 segments. At the top you see a preview of the bar.
4. Under **Available for**, choose for which operator groups the day schedule can be selected.
5. Save.

In the overview you see, for each day schedule, the start time of the first segment and the end time of the last segment.

## Step 3: setting the default and the display

1. Go to the main menu → **Settings** → **Module settings → Planner → General**.
2. Block **Default day schedule**: set the **Segments** and choose the **Working days**. This applies to every operator on those days, as long as no block roster or other day schedule has been rostered for them.
3. Block **Display**:
    - **Default visible time** – *Opening hours (service window)* or *Custom times*. With opening hours, a day on the planner runs from the earliest start time to the latest end time of the default service windows. If there are none, the working hours from *Country and language* apply. A shift covering the whole opening hours then fills the cell exactly.
    - **Show resolved tickets on the planner** – off by default.
    - **Show default service windows on the planner (Service window management)** – on by default.
4. Save.

Operators can choose a different visible time on the planner themselves. That only applies to them.

## How TicketFox determines the day schedule for a day

1. If something has been rostered for that operator on that day on the planner (an exception), that applies.
2. Otherwise: if the operator has a block roster, the day schedule from the block roster applies.
3. Otherwise: if it is one of the working days of the default day schedule, the default day schedule applies. On other days the operator is not rostered.

## Common problems

- **Segments must not overlap.** – a segment starts before the previous one has ended. Adjust the times.
- **Segment …–…: the end time must be after the start time.** – a segment ends at or before its start time. A segment past midnight isn't possible; split it over two days.
- **A day schedule isn't in the list on the planner** – it isn't available for the operator group of that row. Adjust *Available for*.

## See also

- [Working with the planner: scheduling tickets and appointments](/planner/using-the-planner)
- [Rosters on the planner: day schedule per day and block roster](/planner/schedules)
- [Working hours, holidays and service windows](/tickets/working-hours)
- [Operator groups and automatic assignment](/people/operator-groups)
- [Permission groups: deciding who can do what](/people/permission-groups)
