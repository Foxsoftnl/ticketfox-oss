---
title: "Creating standard solutions and using them in a ticket"
description: "With a standard solution you fill in the fields, request and action of a ticket in one go for a question that comes up often, such as a password reset."
source: "actiebeheer-standaardoplossingen"
---

# Creating standard solutions and using them in a ticket

Many tickets look alike: resetting a password, adding a printer, requesting an account. With a standard solution you record once what such a ticket looks like: which fields are filled in and which action text goes with it. On the ticket you choose the standard solution via the lamp next to **Details**, and TicketFox fills everything in for you. You check it and save.

## Before you start

- To manage standard solutions you need the **Standard solutions** permission (part of Ticket management): *Read* to view them, *Create* for new ones, *Write* to change them and *Archive* to clean them up.
- You don't need that permission to use a standard solution on a ticket. You do need to be able to change the ticket.

## Where to find it

Open the main menu and choose **Modules**. In the **Ticket management** block you find **Standard solutions**. The overview shows per solution the **Line**, **Name**, **Category**, **Subcategory** and how often it has been **Used**. You can search by name or category. You can also add *Standard solutions* and *New standard solution* as buttons to your sidebar.

## Creating a standard solution

1. In the overview, click **New standard solution**.
2. In the **Standard solution** block, fill in the **Name**, for example *Reset password*, and under **Description** when to use this solution. You see that description later in the lamp's menu.
3. Under **Line** tick which tickets it applies to: *First-line*, *Second-line* or both.
4. Under **Applies to category** and **Subcategory** choose where the solution belongs. If you leave both empty, the solution is always available.
5. Fill in the fields the solution should set on the ticket (see below).
6. On the right, write the **Request** and the **Action**. Tick **Make invisible to requester** if the action is for operators only.
7. Click **Save**.

## The fields a standard solution fills in

Only the fields you fill in are set on the ticket when applying it. Empty fields leave the ticket unchanged.

| Block | Fields |
| --- | --- |
| Details | Brief description, Entry type, Ticket type |
| Object | Object (an asset) |
| Planning | Impact, Urgency, Priority, Duration |
| Handling | Operator group, Operator, Status, Closure code |
| Request | Added to the request on a new ticket. On an existing ticket the request stays as it is. |
| Action | Added after the text that is already in the field for the new action. With *Make invisible to requester* the action becomes internal. |

If you fill in **Impact** and **Urgency** but no **Priority**, the ticket calculates the priority and duration as usual via the priority matrix.

## Using a standard solution in a ticket

1. On the ticket, first choose the **Category** and optionally the **Subcategory**.
2. Look at the lamp to the right of **Details**. If it is yellow, there are standard solutions for this category. Grey means: no standard solutions for this category.
3. Click the lamp and choose a solution. You can also choose **More → Apply standard solution**.
4. Check the filled-in fields and the action, and adjust them where needed.
5. Click **Save**. Only then is the ticket actually changed.

The lamp's menu first lists the solutions for the chosen subcategory, then those for the category and then the general ones. Within each group the most used are at the top.

## Archiving

You archive a standard solution you no longer use with **Archive** on the card. It then no longer appears under the lamp. You see archived solutions in the overview with the **Archived** button. Open one and click **Unarchive** to use it again.

## Common problems

- **The lamp stays grey** – there is no standard solution for this category or subcategory and this line, and no general one either. Check *Line*, *Applies to category* and *Subcategory* on the standard solution.
- **The request is not filled in** – the request is only added to on a new ticket.
- **The lamp can't be clicked** – the ticket is read-only, for example because it is archived or because you are not allowed to change it.

## See also

- [Setting up categories and default operator groups](/tickets/categories)
- [Priority matrix and durations (SLA)](/tickets/priority-matrix)
- [Permission groups: deciding who can do what](/people/permission-groups)
- [Finding your way in TicketFox: main menu, sidebar and tabs](/getting-started/navigating)
