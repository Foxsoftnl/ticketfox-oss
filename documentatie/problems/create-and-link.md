---
title: "Creating a problem and linking tickets"
description: "Registering a problem (also from a ticket), linking tickets, knowledge articles and objects, creating tickets from a problem, and the Current problems widget."
source: "problemen-aanmaken-en-koppelen"
---

# Creating a problem and linking tickets

If you get several tickets with the same cause, or you want to solve the cause of an incident for good, register a **problem**. You link all tickets caused by it to the problem. That way you only have to investigate the cause once, and later you can close all tickets in one go.

## Before you start

- The *Problem management* feature is on. See [Turning features (modules) on or off](/getting-started/modules).
- In your permission group, under **Problem management**, you have the permission **Problems (problem operator)**: *Create* to create a problem and *Write* to update and link it.

## Creating a problem

1. Choose Main menu (TicketFox logo) → **New ▸ Problem**.
2. Fill in the **Short description** (required) and describe the problem on the right in the **Problem description**.
3. Under *Details*, fill in the **Type**, **Category** and **Subcategory**, and under *Object/location* the **Object** or the **Site**.
4. Under *Planning*, fill in **Impact** and **Urgency**. The **Priority** follows from the priority matrix. Choose the **Problem manager**, a **Duration** and, if needed, a **Target date**.
5. Under *Handling*, choose the **Operator group**, the **Operator** and the **Status**.
6. Click **Save**.

## A problem from a ticket

1. Open the ticket and choose **Create → Problem**. You can also do this on the **Links → Problems** tab of the ticket with **New problem**.
2. The problem takes over the brief description, category, subcategory, impact, urgency, priority, operator group, object, site and request of the ticket.
3. Save the problem. The ticket is then linked.

## Linking tickets

A ticket can be linked to one problem. There are two ways:

- **From the problem**: go to **Links → Tickets**, click **Link wizard**, search for the tickets and click **Link**.
- **From the ticket**: choose **More → Link to problem…**, or the **Link to problem** button on the **Links → Problems** tab. If the ticket is already linked to another problem, the button is called **Link another problem**.

The problem's timeline shows *Ticket … linked*, the ticket's timeline *Linked to problem …*. At the top of the ticket there is then a *Problem:* block with the number and brief description. If the problem is a known error, the workaround is shown there too. To unlink, use *Unlink* next to the ticket on the problem, or **Unlink** on the Links → Problems tab of the ticket.

## Creating a ticket from a problem

If someone reports the same problem, choose **Create → First-line ticket** or **Second-line ticket** on the problem. The ticket takes over the brief description, category, subcategory, object, site and impact of the problem. If there is a ticket type *Incident*, the ticket gets that type. When saved, the ticket is linked to the problem straight away.

## Knowledge articles, objects and changes

- **Links → Knowledge articles**: click **Link wizard** and link knowledge articles, for example the explanation of the workaround.
- **Links → Objects**: link all assets affected by the problem. See [Linking objects to problems, change activities and knowledge articles](/assets/link-to-problems-changes-knowledge).
- **Links → Changes**: shows the changes that solve or caused this problem. Create a change with **Create → Simple change** or **Extended change**; it is linked automatically.
- **Links → Activities** and **Appointments**: change activities and appointments linked to this problem.

## Other tabs

- **Known error** – see [Registering a workaround and known error](/problems/known-errors).
- **Management** – budgeted and realised time and costs.
- **Notes** – internal notes on the problem.
- **Additional information** – **Closure code**, **External number**, the **Workaround** and the **Cause**.

## Finding problems

- Main menu → **Overview ▸ Problems ▸ Problems**. Filter by **Operator** (*Assigned to me*, *Me and my groups*, *All problems*) and **Status** (*Not resolved*, *Known errors*, *Resolved*, *All*).
- Main menu → **Overview ▸ Problems ▸ Known errors** shows the known errors that have not been closed yet.

## The Current problems widget

On the home page, use **Add widget** to place the **Current problems** widget. You see the problems that are not resolved yet, with the most linked tickets at the top (15 at most). Each problem shows the number, brief description, status and number of linked tickets; a known error is highlighted. With the ticket icons next to a problem you directly create a first-line or second-line ticket linked to that problem. You only see those icons if you are allowed to create tickets of that line.

## Problem management settings

Under Settings → Module settings → **Problem management** you find the **Numbering** and the **Lookup lists**: *Problem type*, *Problem status* (with *Means resolved (solved)* and *Means closed*), *Problem closure code*, *Known error cause* and *Known error status*. For this you need the **Problem management settings** permission.

## Archiving

Use **More → Archive** to remove a problem from the overviews; you need the *Archive* permission for this. An archived problem is read-only. Use **More → Unarchive** to bring it back.

## Common problems

- **"Enter a brief description."** – the short description is required.
- **Create → Problem is missing on the ticket** – you do not have the *Create* permission on Problems, or the Problem management feature is off.
- **The Current problems widget is empty** – there are no unresolved problems, or you do not have read permission on problems.

## See also

- [Registering a workaround and known error](/problems/known-errors)
- [Resolving and closing a problem with the Closing wizard](/problems/resolve-and-close)
- [Linking objects to problems, change activities and knowledge articles](/assets/link-to-problems-changes-knowledge)
- [Creating a change: simple or extended](/changes/create)
- [Priority matrix and durations (SLA)](/tickets/priority-matrix)
