---
title: "Recording suppliers and their contacts"
description: "Create suppliers with an address, contacts and a main contact, decide on which tickets they can be chosen and see what a supplier is involved in."
source: "relaties-leveranciers-en-contactpersonen"
---

# Recording suppliers and their contacts

A **supplier** is an external party you work with, such as your internet provider, the supplier of your printers or a software company. If you record your suppliers, you can link a ticket to a supplier, you see per supplier which tickets, problems and changes are open, and you always have the contact details to hand.

## Before you start

- You need the permission **Suppliers** (permission group, section Relations). This also covers supplier contacts. With *Create* you make new cards, with *Write* you change existing ones.
- Recording many suppliers at once? Import them from Excel or CSV. See [Importing persons, organisations, sites, suppliers and assets from Excel or CSV](/administration/import-from-excel).

## Where to find it

- Create: main menu (TicketFox logo) → **New ▸ Relations** → *Supplier*.
- Overview: main menu → **Overview ▸ Relations** → *Suppliers*, or main menu → **Modules → Supporting files**.
- All contacts of all suppliers: main menu → **Modules → Supporting files** → *Contact persons (suppliers)*.
- Contacts: on the supplier card, tab **Contacts**.

## Step by step

1. Choose main menu → **New ▸ Relations** → *Supplier*.
2. Fill in the **Name** (required). Fill in whatever else you need: **Specification** (what the supplier supplies, for example *Printers and copiers*), **Debtor number**, phone, address, **Postal address** and, under **Internet**, the email address and website. **Country** is filled in with *Nederland* by default.
3. Under **Tasks**, choose what you use the supplier for (see below).
4. Click **Save**.
5. Go to the **Contacts** tab and click **New**. The *Supplier contact* card opens with the supplier already filled in. Fill in at least the **Last name**, and further the first name, job title, phone, mobile number and email. There is room for notes under **Miscellaneous** and on the **Notes** tab. Save the contact.
6. Back on the supplier card, choose the regular contact in the **Main contact** block and save again.

The main contact is shown as a column in the supplier overview and in the preview at the bottom, with phone and email.

## Tasks: where the supplier can be chosen

| Task | Default | What it does |
| --- | --- | --- |
| Supplier for first-line tickets | On | The supplier appears in the **Supplier** choice list on first-line tickets. |
| Supplier for second-line tickets | On | The supplier appears in the **Supplier** choice list on second-line tickets. |
| Supplier for changes | On | The supplier appears in the **Supplier** choice list on changes. |
| Service supplier | Off | A marker for suppliers that provide a service (such as hosting or maintenance). You can filter the overview on it. |

In the supplier overview, choose for example *Service supplier* or *Supplier for changes* under **Task** to see only those suppliers.

The **Supplier** field only appears on a ticket if there is at least one supplier for that line, or if a supplier has already been filled in. With the dots menu next to the field, choose *Search…* to search all suppliers, or *Open supplier* to open the card.

## Tabs on the supplier card

- **Contacts** – all active contacts of this supplier. With *New* you create one, with *Link* you move an existing contact to this supplier.
- **Links** → **Tickets**, **Problems** and **Changes** – where this supplier has been filled in.
- **Contracts** – the contracts with this supplier. Only if Contract management is on and you are allowed to view contracts.
- **Notes** and **History** – free notes and all changes to the card.

## Common problems

- **The main contact can't be chosen** – the choice list only shows contacts of this supplier. For a new supplier, save first and create a contact on the *Contacts* tab; after that you can choose it.
- **The supplier is not in the choice list on a ticket** – the task for that line (first-line or second-line) is off, or the supplier is archived. Via *Search…* in the dots menu you can still find all active suppliers.
- **A contact can't be found** – contacts are not in the main menu. Open the supplier and look on the Contacts tab, or use Search (Ctrl+K).

## See also

- [Creating persons, organisations and sites](/people/people-organisations-sites)
- [Importing persons, organisations, sites, suppliers and assets from Excel or CSV](/administration/import-from-excel)
- [Archiving, unarchiving or deleting cards](/people/archive-and-delete)
- [Permission groups: deciding who can do what](/people/permission-groups)
