---
title: "Setting up mandatory fields on tickets"
description: "Deciding per line which fields on a ticket are visible and required and which default value they get, and what an operator sees when something is missing."
source: "meldingen-verplichte-velden"
---

# Setting up mandatory fields on tickets

Per line you set which fields on a ticket are visible, when they are required and which value they start with on a new ticket. That way you can make sure, for example, that the category is always filled in, or that there is a closure code before a ticket is closed.

## Before you start

- You need the *Ticket management settings* permission (write).
- First-line and second-line tickets each have their own setting.

## Step by step

1. Go to **Settings → Module settings → Ticket management → First-line tickets** (or **Second-line tickets**).
2. In the **Fields** table, tick or clear **Visible** per field.
3. Under **Required** choose when the field is required (see below).
4. Optionally choose under **Default** the value a new ticket starts with.
5. Click **Save**.

## The choices under Required

| Choice | Meaning |
| --- | --- |
| Not required | The field may stay empty. |
| Always required | The ticket can only be saved once the field is filled in. |
| Required when resolving or closing | It may be empty during handling, but not at the moment the ticket is resolved or closed. |
| Required when closing | Only required once the ticket is closed. |

Good to know:

- **Brief description**, **Request** and **Operator group** are always required. You cannot change that.
- **Action** required means: there must be at least one action on the ticket. If there is already an action, you don't need to add a new one when saving.
- **Object** required is also satisfied if an object without an asset card has been chosen.
- TicketFox calculates the priority, duration and target date itself. They don't block saving.
- If **Show external number** or **Use closure code** is turned off under **Ticket management → General**, that field is greyed out here and not visible anywhere.

## Default values

A default value is filled in on a new ticket and on tickets that come in through the self-service portal, email or the app, if the field is still empty at that point. What the portal or mail import fills in itself, such as the entry type, is kept. You can set default values for, among others, entry type, ticket type, category, impact, urgency, status and operator group.

## The Handling block

- **Fill in operator automatically** – *Never*, or *With the logged-in operator (on creation)*. With the second choice, whoever creates the ticket becomes the operator.
- **Minimum time spent** and **Round time spent to** – only relevant if time registration is on. See *Registering time spent and asking for it*.

## What does the operator see?

- Required fields have a red asterisk. If the field is empty, it is highlighted in red.
- If an empty required field is in a collapsed block, that block expands automatically. This also happens when a field becomes required later, for example when you tick **Resolved**.
- If the operator clicks **Save** anyway, the window *Not everything has been filled in yet* appears with the list of fields that are still empty. Nothing is saved until they are filled in.

## See also

- [The ticket card: requester, details, planning and handling](/tickets/ticket-card)
- [Resolving, closing or reopening a ticket](/tickets/resolve-and-close)
- [Setting up categories and default operator groups](/tickets/categories)
- [Registering time spent and asking for it](/tickets/time-spent)
