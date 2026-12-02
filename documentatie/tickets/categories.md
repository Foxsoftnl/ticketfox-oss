---
title: "Setting up categories and default operator groups"
description: "How to create categories and subcategories and decide per category which operator group a new ticket goes to. With keywords, a ticket without a category gets one automatically."
source: "KI 000028"
---

# Setting up categories and default operator groups

With categories and subcategories you classify tickets by subject, for example "Hardware → Printer". That helps with reports, but also with routing: per category you set which operator group a new ticket goes to, separately for first and second line. With keywords, TicketFox fills in the category itself if it is still empty, for example for tickets from email.

## Before you start

- You need the **Ticket management settings** permission.
- The operator groups already exist and have the task for first-line and/or second-line tickets.

## Step by step

1. Go to the main menu (TicketFox logo) → **Settings** → **Module settings → Ticket management → Categories and subcategories**.
2. Click **+ Category** and type the name.
3. Under **Default operator group 1st line** and **Default operator group 2nd line** choose the group. The list only shows groups that handle that line.
4. Optionally fill in **keywords**, separated by commas, for example "printer, toner, printing".
5. Expand the category and click **+ Add subcategory** for the subcategories. A subcategory can also have its own group and its own keywords.
6. Save.

## How the operator group is chosen

For a new ticket without an operator group, or when you change the category while the group is empty, TicketFox looks:

1. first at the group of the **subcategory**;
2. then at the group of the **main category**.

A subcategory without its own group therefore follows the main category. A group you choose yourself on the ticket always takes precedence. If the group has automatic assignment turned on, the ticket then also gets an operator straight away.

The same applies in the self-service portal. If the portal setting **Operator group** is set to *By category* and the category has no group, the ticket goes to the first group that handles the line.

## Categorising automatically by keywords

If a new ticket has no category yet, TicketFox looks for the keywords in the short description and the request. On a match the ticket gets that category and subcategory, and with it the default operator group.

You turn this on or off under **Ticket management → General**, block **Functionality**:

- **Automatically categorise by keywords in the subject …** – on by default.
- **Only exactly matching keywords (whole words)** – off by default. Turn this on if short keywords match too often, for example "pc" in "pcs".

## Cleaning up categories

You archive a category you no longer use. Existing tickets keep their category, but new tickets can no longer choose it. With **Show archived** you see them again and can restore them.

## Common problems

- **"This operator group does not handle first-line tickets."** – The chosen group doesn't have the task for that line. Change the tasks of the operator group or choose another group.
- **Tickets end up in the wrong group** – Check whether the subcategory has its own group that differs from the main category, or whether a keyword of another category matches first.
- **"Choose an operator group."** – No group was chosen and the category doesn't have one either. A ticket must always be in a group.

## See also

- [Operator groups and automatic assignment](/people/operator-groups)
- [Priority matrix and durations (SLA)](/tickets/priority-matrix)
- [Mail import: creating tickets automatically from incoming email](/email/mail-import)
- [Turning on and setting up the self-service portal](/self-service-portal/set-up)
