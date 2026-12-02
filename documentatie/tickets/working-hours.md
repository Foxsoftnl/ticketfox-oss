---
title: "Working hours, public holidays and service windows"
description: "Working days, working hours, public holidays and closing days determine how TicketFox calculates target dates. Service windows are fixed maintenance windows shown on the planner."
source: "KI 000031, beheer-aanvulling-ki-000031-feestdagen, planning-aanvulling-ki-000031-servicewindows"
---

# Working hours, public holidays and service windows

Target dates only count working time. A ticket with a duration of one working day that comes in on Friday afternoon therefore doesn't need to be done by Saturday. For that, TicketFox needs to know when you work and on which days you are closed. In addition, you record fixed maintenance moments in service windows, so planners see them on the planner.

## Before you start

- You need the **General settings** permission.
- Have the service desk's opening hours and the planned closing days at hand.

## Setting working hours

1. Go to the main menu (TicketFox logo) → **Settings** → **Functional settings → Country and language**.
2. In the **Country and language** block, check the **Time zone** (default Europe/Amsterdam), the **First day of the week** and the **Currency** for costs and hourly rates.
3. In the **Working hours (for target dates and SLA)** block, choose:
    - **Working days** – default Mon to Fri.
    - **Start of working day** – default 08:30.
    - **End of working day** – default 17:00.
4. Save.

## Public holidays and closing days

On these days the duration doesn't count. If the resolution time is two working days and Monday is a public holiday, the target date moves one day.

- **Dutch public holidays automatically** – on by default. These are New Year's Day, Easter, King's Day, Ascension Day, Whitsun and Christmas. TicketFox calculates the dates itself for each year.
- **Liberation Day (5 May)** – *Working day*, *Day off every 5 years (2025, 2030, …)* (default) or *Day off every year*.
- **Good Friday off** – off by default.
- **Own closing days** – add a row per day with **Date** and **Description**, for example a bridge day or a training day.

### Which public holidays exactly

With **Dutch public holidays automatically**, TicketFox counts these days as days off:

- New Year's Day (1 January)
- Easter Sunday and Easter Monday
- King's Day (27 April; if that falls on a Sunday, Saturday 26 April)
- Ascension Day
- Whit Sunday and Whit Monday
- Christmas Day and Boxing Day (25 and 26 December)

You only see the **Liberation Day (5 May)** and **Good Friday off** choices if *Dutch public holidays automatically* is on. If you turn that switch off, TicketFox only counts the **Own closing days**. That way you can also keep a completely custom list, for example if you don't work in the Netherlands.

An own closing day without a description still counts as a closed day. You don't need to set the automatic public holidays again every year; TicketFox calculates them per year itself. Own closing days only apply to the date you enter, so add them again each year.

### Where public holidays count

Public holidays and closing days count when calculating target dates and the actual duration of tickets. They play no role on the planner and in rosters; there you plan days off yourself.

## Service windows

A service window is a fixed window for maintenance, for example every Tuesday evening from 19:00 to 22:00.

1. Go to the main menu (TicketFox logo) → **Settings** → **Functional settings → Service window management**.
2. Add a row and fill in:
    - **Name** – for example "Tuesday evening".
    - **Days** – tick the days.
    - **From** and **Until** – start and end time.
    - **Default** – only default service windows appear on the planner.
3. Save.

On the planner a default service window appears as a hatched strip over the duration of the window. Whether they are shown is set under **Module settings → Planner → General** with *Show default service windows on the planner*.

## Service windows, working hours and the planner

The default service windows also determine the **opening hours** of the planner: a day on the planner runs by default from the earliest **From** to the latest **Until** of all service windows with **Default** on. A shift covering the whole opening time then fills the cell exactly.

- If there is no default service window at all, the planner uses **Start of working day** and **End of working day** from **Country and language**.
- If you don't want this, choose *Custom times* under *Default visible time* in **Module settings → Planner → General**. Operators can also choose a visible time themselves on the planner.
- A service window that runs past midnight, for example from 22:00 to 02:00, appears on the planner as a strip from 22:00 to the end of that day.
- Service windows without **Default** don't appear on the planner and don't count towards the opening hours.

The **Working days** and working hours in **Country and language** are meant for target dates and durations. Who is on duty when on the planner is recorded separately in the planner's default day schedule, rosters and block rosters. See [Setting up the planner: roles, day schedules and settings](/planner/planner-settings).

## Tips

- Enter closing days in TicketFox well in advance. Target dates of tickets that are already open are not recalculated.
- A duration is set in working minutes. With working hours from 08:30 to 17:00, a working day is 510 minutes.

## See also

- [Priority matrix and durations (SLA)](/tickets/priority-matrix)
- [Checklist: setting up a new TicketFox environment](/getting-started/new-environment-checklist)
