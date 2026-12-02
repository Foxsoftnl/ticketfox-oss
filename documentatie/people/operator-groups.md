---
title: "Operator groups and automatic assignment"
description: "Record teams as operator groups, decide which tickets a group handles and have new tickets distributed automatically among the members."
source: "KI 000035, aanvulling-ki-000035-groepstaken"
---

# Operator groups and automatic assignment

An operator group is a team, such as the service desk, application management or network management. Tickets always end up with an operator group and then, optionally, with an operator from that group. The group also determines which permissions the members get: preferably link permission groups to the operator group, not to individual people.

## Before you start

- You need the permission *Create* on **Operator groups**. To link permission groups to the group, you also need *Write* on **Permission groups**.
- Make sure the operators who will be in the group already have an operator card.

## Step by step

1. Go to main menu → **New ▸ Management → Operator group**. You find the overview under **Modules → Supporting files → Operator groups**.
2. Fill in the **Group name**. It must be unique.
3. Optionally fill in **Organisation**, **Site**, **Email** and **Phone**.
4. Choose the **Tasks** (see below) and the way of **Automatic assignment**.
5. Click **Save**.
6. On the **Operators** tab, link the members with the **Link** button.
7. On the **Permission groups** tab, link the permissions that all members get.

## Tasks

Tasks determine in which choice lists the group appears. A new group gets *First-line ticket operator*, *Second-line ticket operator* and *Visible on planner* by default.

- **First-line ticket operator** / **Second-line ticket operator** – the group can be chosen for first-line or second-line tickets. So a second-line team without the first-line task does not appear in the list for first-line tickets.
- **Change operator** – the group can be chosen for changes and activities.
- **Knowledge base manager**, **Installer**, **External help desk party**, **Account manager** – for the choice lists of those roles.
- **Visible on planner** – the group can be chosen on the planner.

## Group tasks Task operator and Problem operator

Under **Tasks** on the operator group and on the operator there are also these two checkboxes:

- **Task operator** – only groups and operators with this task can be chosen on a task and in a task series. On the home page, the group gets the Tasks queue in *My tasks*.
- **Problem operator** – on the home page, the group gets the Problems queue in *My tasks*.

These tasks are not on by default. Tick them for the groups and operators who will work with them.

## Automatic assignment

Under **New tickets without an operator** you choose:

- **Do not assign automatically** (default) – the ticket stays with the group until someone picks it up.
- **To each operator in turn** – TicketFox goes through the members one by one and remembers who got the previous ticket.
- **To the operator with the fewest open tickets** – TicketFox counts per member the tickets that are not yet resolved and chooses whoever has the fewest. All open tickets of that operator count, including those in other groups.

This happens when a ticket arrives in this group without an operator: for a new ticket, and also when you pass a ticket on to this group. Only members who can log in (*Has access* on, not archived) get tickets. If nobody is available, the ticket stays with the group.

## Tickets automatically with the right group

Link the group as the default group to categories: main menu → **Settings** → **Module settings → Ticket management → Categories and subcategories**. For each (sub)category you choose a *Default operator group 1st line* and *2nd line*. A new ticket in that category then ends up with the right group by itself, and with automatic assignment straight away with an operator.

## Tips

- Members can turn on a notification for *New ticket in one of my operator groups* via the bell → Settings.
- Give permissions through the group. When a colleague joins, you only need to link them to the group.
- On an operator card, the **Operator groups** tab shows which groups someone is in.

## Common problems

- **"This operator group does not handle first-line tickets."** – the group is missing the task for that line. Turn on the right task or choose a different group.
- **Tickets are not assigned automatically** – is *Automatic assignment* set to something other than *Do not assign automatically*, does the group have members with access, and does the ticket still have no operator? A ticket that already has an operator is not redistributed.
- **The group is not in the choice list** – the group doesn't have the task for that list, or it is archived.

## See also

- [Setting up categories and the default operator group](/tickets/categories)
- [Permission groups: deciding who can do what](/people/permission-groups)
- [Adding and inviting a new operator](/people/add-operator)
- [Notifications: the bell and browser notifications](/tickets/notifications)
