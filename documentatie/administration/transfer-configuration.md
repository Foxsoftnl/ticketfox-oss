---
title: "Transferring configuration to another environment (export and import)"
description: "Export categories, lookup lists and the priority matrix to a file and import them into another TicketFox environment, for example from acceptance to production."
source: "beheer-inrichting-overzetten"
---

# Transferring configuration to another environment (export and import)

If you have set up the categories, lookup lists or priority matrix properly in one environment, for example in your acceptance environment, you don't have to retype them in another environment. You export the configuration to a file and import that file into the other environment. You choose which parts to take along.

## Before you start

- You need the permission *Export / import configuration* (permission group, section Administration): *Read* to export, *Write* to import. You also need that permission in the other environment.
- Importing adds and updates, but **never deletes** anything. Values that exist in the target environment and are not in the file simply stay.
- Preferably try an import in an acceptance environment first.

## Where to find it

Main menu (TicketFox logo) → **Settings** → **Functional settings → Export / import configuration**. You can also type *export* in the field *Search for a setting…*.

## What you can transfer

- **Categories and subcategories** – with description and keywords.
- **Lookup lists** – each list separately, for example *Lookup list: Ticket type*, *Lookup list: Status* or *Lookup list: Archive reason*. A list's extra columns come along, such as the duration and colour of a priority, the length of a duration and the checkboxes of a status.
- **Priority matrix** – which priority belongs to which combination of impact and urgency.

Each part shows how many values there are in this environment. Asset types (asset templates) are not transferred here, but in the template designer.

## Step by step: exporting

1. In the environment **where the configuration is right**, open the page *Export / import configuration*.
2. In the **Export** block, tick what you want to include. By default everything is ticked; use *All* to tick or untick everything at once.
3. Click **Export**. You download a file named *inrichting-* followed by today's date.

## Step by step: importing

1. Open the same page in the **target environment**.
2. In the **Import** block, click **Choose file** and select the export file. You see which environment and which date the file comes from.
3. Tick the parts you want to take over. You only see the parts that are in the file, with the number of values in the file. By default nothing is ticked.
4. Click **Import**. Afterwards you see how many rows were added or updated.

## How an existing value is recognised

TicketFox recognises values by **name**; upper and lower case don't matter.

- If a value with the same name already exists, it is updated with the data from the file (for example the description of a category or the colour of a priority). Whether it is archived doesn't change.
- If the name doesn't exist yet, the value is added at the bottom of the list. If the value was archived in the source environment, it also comes in archived.
- A subcategory is looked up within the category it belongs to.
- References to another list, such as the duration of a priority, also go by name. So import the durations together with the priorities, or make sure they already exist with the same name.
- For the priority matrix, the impact, urgency and priority must exist with the same name in the target environment. Combinations where a name is missing are skipped. So include the lookup lists Impact, Urgency and Priority if they don't exist yet.

## What doesn't come along

- The default value of a lookup list and the setting *Sort alphabetically*.
- The default operator group of a category.
- All other settings, such as fields, numbering, email, branding and permissions. You set these up in the target environment yourself.
- Data such as tickets, persons and assets. For that you use the import from Excel or CSV.

If you want to move a complete environment with all its data, for example to your own server, see [Export and import an environment](/administration/export-import-environment).

## Common problems

- **"This is not an export file with the TicketFox configuration."** – the selected file was not made with *Export* on this page, or it was changed afterwards. Export again and select the new file.
- **"Tick at least one part."** – select at least one part in the Import block.
- **A value appears twice after importing** – the name was written differently in the source (for example an extra word or a typo). Archive the value you no longer want to use.
- **The priority matrix was not (fully) taken over** – an impact, urgency or priority doesn't exist with the same name in the target environment. Include those lookup lists in the import and then import the matrix again.

## See also

- [Acceptance environment: testing without affecting production](/administration/acceptance-environment)
- [Setting up categories and the default operator group](/tickets/categories)
- [Priority matrix and durations (SLA)](/tickets/priority-matrix)
- [Managing lookup lists: adding values, ordering, choosing a default and archiving](/administration/lookup-lists)
- [Setting up asset types (templates) in the template designer](/assets/asset-types)
- [Importing persons, organisations, sites, suppliers and assets from Excel or CSV](/administration/import-from-excel)
- [Export and import an environment](/administration/export-import-environment)
