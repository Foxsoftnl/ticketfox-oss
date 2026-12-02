---
title: "Widgets on the home page: what they show and what you can configure"
description: "For each home page widget: what it shows, where clicking takes you and which settings you can change with the pencil."
source: "dashboard-widgets"
---

# Widgets on the home page: what they show and what you can configure

On your home page (the **Start** tab) you choose which widgets you see. Below, for each widget, is what it shows and what you can configure. How to add, move and remove widgets is explained in [Arranging your home page: adding, moving and removing widgets](/getting-started/home-page).

You can give every widget its own **Title** (at most 60 characters) via the pencil. Widgets without a pencil have no other settings.

## My tasks

All your queues in one overview, per operator group. You see all operator groups whose queues you are allowed to read; groups you are a member of are at the top. Under each group, only the queues that belong to that group (the group tasks of the operator group) are shown:

- *First-line tickets* and *Second-line tickets* – open tickets.
- *Changes* – ongoing changes, with the number of emergency changes in brackets if there are any.
- *Change activities* – activities whose turn it is (the phase has started) and that are not finished yet.
- *Problems* – problems that are not resolved yet.
- *Tasks* – tasks whose start date has been reached and that have not been completed yet.

Each queue has two columns: **Me** (assigned to you in this group) and **Group** (in this group, not assigned to anyone yet). Click a number to open the overview with exactly those cards.

- A queue is only shown if the group has that group task, the feature is on and you have read permission for those cards. A group without queues is not shown.
- **Setting**: under *Show operator groups*, tick the groups you want to see. Nothing ticked means all groups.
- The former widget *Tickets per operator group* has been merged into this overview. If it was on your home page, you now see My tasks in its place.

## Quick access

Large tiles in the brand colour to overviews and new cards. A tile you have no permissions for is grey and does nothing.

- **Setting**: under *Tiles*, tick the tiles you want to see: New ticket, Tickets, Persons, Organisations, Operators, Operator groups, Assets, New asset, Knowledge base, Changes, Change calendar, Problems, Planner, Task board, Modules and Settings. Tiles of features that are turned off are not shown.

## Latest news

The ten most recent news items from the knowledge base, with the knowledge article number and the date. The newest item is shown in full; for the others you see the first lines. Click an item to open it in a tab. If you are allowed to create knowledge articles, **+ News item** is shown at the bottom. See [Posting news items](/knowledge-base/news).

## Current major incidents

The ongoing major incidents (large disruptions) that are not resolved yet, with number, description and target date. You only see major incidents of the line you have read permissions for.

- Expand a major incident to see the priority, the status, the number of linked tickets and whether it has been published on the self-service portal.
- Use the ticket icons to create a new first-line or second-line ticket that is already linked to the major incident. Useful when many people call about the same outage.

## Upcoming changes

At most fifteen ongoing changes. Emergency changes are at the top, then changes that need to happen as soon as possible, then the rest in order of planned implementation. For each change you see the number, description, phase, coordinator and planned date. At the bottom, **Change calendar** opens the calendar.

## Current problems

At most fifteen problems that are not resolved yet, with the most linked tickets at the top. Known errors are marked. Use the ticket icons to register a new ticket that is linked to the problem straight away.

## Shortcuts

Your own list of links, for example to monitoring, documentation or a frequently used overview in TicketFox.

- **Setting**: enter a *Title* and an address and click the plus button. Use the bin to remove a link. At most 20 links.
- An address that starts with `https://` or `http://` opens in a new browser window.
- An address that starts with `/` is a page within TicketFox and opens as a tab, for example `/meldingen/eerstelijns`.

## Knowledge article

Shows one knowledge article in full and formatted on your home page, for example a work instruction or an overview of contact details you often need. Click the title to open the knowledge article in its own tab.

- To set it up: click the widget's pencil, then **Choose…** next to **Knowledge article**, and choose the article in the window *Choose knowledge article*. Then click **Save**.
- As long as nothing has been chosen, the widget says *No knowledge article chosen yet. Click the pencil to choose one.*
- If you want several knowledge articles on your home page, add the widget several times.

## Web widget

Shows a web page in the widget, for example a status page or a monitoring screen.

- **Settings**: *Address (https)* – the address must start with `https://`. *Height (px)* – the height of the widget, from 100 to 1200 pixels (default 300).

## Common problems

- **The web widget stays empty or shows an error.** Many websites do not allow themselves to be shown inside another page. The website decides this; you cannot fix it in TicketFox. Use a shortcut instead.
- **'Use an https:// address.'** The web widget only accepts secure addresses.
- **'Enter a title and an https:// address.'** A shortcut is missing its title, or the address does not start with `https://`, `http://` or `/`.
- **A group is missing in My tasks.** Only active operator groups with at least one queue (group task) you have read permission for are shown. Also check whether the group is ticked under *Show operator groups*. See [Operator groups and automatic assignment](/people/operator-groups).

## See also

- [Arranging your home page: adding, moving and removing widgets](/getting-started/home-page)
- [Posting news items](/knowledge-base/news)
- [Operator groups and automatic assignment](/people/operator-groups)
- [Turning features (modules) on or off](/getting-started/modules)
