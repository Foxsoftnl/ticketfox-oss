---
title: "Managing lookup lists: adding values, ordering, choosing a default and archiving"
description: "You fill the choice lists in TicketFox yourself, such as ticket type, status and archive reason: add values, set the order, choose a default value and archive values you no longer use."
source: "beheer-opzoeklijsten"
---

# Managing lookup lists: adding values, ordering, choosing a default and archiving

Many fields in TicketFox are a choice list, for example *Ticket type*, *Status*, *Impact* or *Archive reason*. The values in those lists are called lookup lists and you set them up yourself. That way TicketFox uses the words your organisation is used to.

## Before you start

- For the general lookup lists you need the permission *General settings* with Write (permission group, section Administration).
- For the lookup lists of a module you need that module's settings permission, for example *Ticket management settings*, *Problem management settings* or *Change templates and change management settings*.
- With Read only you can see the lists, but you can't change anything. *Read only* is then shown at the top right.

## Where to find it

Main menu (TicketFox logo) → **Settings**. The lookup lists are in the tree on the left in four places:

- **Functional settings → General lookup lists** – lists that apply to all sections, such as *Archive reason*.
- **Module settings → Ticket management → Lookup lists** – including Ticket type, Entry type, Impact, Urgency, Priority, Duration, Status, Closure code, Objects without asset card and the reasons for escalation and de-escalation.
- **Module settings → Change management → Lookup lists** – including Change type, Change statuses and Activity status.
- **Module settings → Problem management → Lookup lists** – including Problem type, Problem status, Problem closure code and the lists for known errors.

You can also find a list quickly by typing its name in the field *Search for a setting…*. If a feature is turned off (main menu → Settings → Features (on/off)), you don't see that feature's lookup lists.

## Step by step

1. Open the lookup list. At the top it says *Lookup list:* with the name of the list.
2. Click **Add** for a new value and type the **Name**. You change existing names by clicking in them and typing.
3. Set the order with the arrows *Move up* and *Move down*. The values appear in the choice lists in this order.
4. If you want a value to be filled in beforehand on a new card, select it in the **Default** column. Click the same radio button again to remove the default value.
5. Fill in the extra columns if the list has them (see below).
6. Click **Save** at the top right or press **Ctrl+S**.

## Options above the list

- **Sort alphabetically** – the values are in alphabetical order, both in the settings and in the choice lists. The arrows then disappear.
- **Show archived** – also shows the archived values (displayed lighter), so you can unarchive them.

## Extra columns

Some lists have extra columns next to the name. They determine how TicketFox calculates with the value. For example:

- **Priority** – *Duration 1st line*, *Duration 2nd line* and *Colour*.
- **Duration** – *Duration (working minutes)*.
- **Status** – *On hold (SLA paused)*, *Means resolved* and *Means closed*.
- Status lists of problems, known errors, changes and activities – checkboxes such as *Means resolved*, *Means closed* or *Means completed*.

What these columns do exactly is explained on the pages about those sections, such as [Priority matrix and durations (SLA)](/tickets/priority-matrix).

## The general lists Reason for change, Attention and Time registration reason

- **Reason for change** – the choice list **Reason** on a change, below Type. As soon as the list has a value, the field appears on the change card. Via *Change management → Fields* you turn the field on or off per change type and make it required. In change reports you can group by *Reason for change*.
- **Attention** – for example *VIP* or *Phone only*. Choose the attention on a person or organisation (field **Attention**). On a ticket or change from that requester, the attention is then shown prominently with the requester, in the colour you choose in the *Colour* column. An attention on the organisation applies to all its persons. In the person and organisation overviews you can filter on **Attention**. On the person card you can hide the field or make it required via *Module settings → Supporting files → Persons*.
- **Time registration reason** – if *Ask for reason (short explanation of the time)* is on under Module settings → Ticket management → General, block Time spent, you choose a reason from this list in the **Time spent** window and optionally add an explanation. If the list is empty, you type the reason yourself. In the Time spent report you group by *Reason* or by *Explanation*.

## Archiving instead of deleting

You don't delete a value, you archive it with the archive button at the end of the row. An archived value:

- no longer appears in the choice lists and can no longer be the default value;
- stays on cards that already have it, so old tickets and reports remain correct.

With the same button (*Unarchive*) you bring a value back. To do so, first turn on *Show archived*.

## Common problems

- **"This name appears twice."** – two values in the same list have the same name (upper and lower case don't count). An archived value also counts; turn on *Show archived* to see it, and unarchive it instead of adding a new one.
- **"Name is required."** – a row is empty. Fill in a name, or drop the row by leaving the page without saving.
- **A value is not in the choice list on a card** – the value is archived. Unarchive it.
- **A new card doesn't get the default value** – no default has been chosen, or the default value is archived.

## See also

- [Setting up archive reasons](/administration/archive-reasons)
- [Priority matrix and durations (SLA)](/tickets/priority-matrix)
- [Setting up categories and the default operator group](/tickets/categories)
- [Transferring configuration to another environment (export and import)](/administration/transfer-configuration)
