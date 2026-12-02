---
title: "Export and import asset types to another environment"
description: "Save asset types with their card layout, fields, dropdown lists and datasets in one file and load them into another TicketFox environment, for example from acceptance to production."
source: "assets-middelsoorten-exporteren-importeren"
---

# Export and import asset types to another environment

Once you have set up asset types (templates) properly, for example first in the acceptance environment, you don't need to build them again in another environment. You export them to one file and import that file in the other environment. This is also handy for sharing a proven template with another organisation.

## What is included

- The asset type itself: name, icon, numbering (prefix, sequence number length, automatic or manual), summary, description in the self-service portal, the setting *do not show in the self-service portal* and the column ratio.
- The card layout: all blocks and their position, including which fields are required.
- The fields used, with their type, choice values (lookup lists), maximum length and the *Unique* setting.
- The datasets (table blocks) with their columns.

**Not** included: the assets themselves, archived asset types and permissions. You transfer assets with *Export* in the asset overview and the asset import (see [Import people, organisations, sites, suppliers and assets from Excel or CSV](/administration/import-from-excel)).

## Before you start

- Export: you need the permission *Template designer and asset management settings* with Read.
- Import: the same permission with Write, in the environment you import into.

## Where to find it

Main menu (TicketFox logo) → **Modules → Asset management → Template designer**. Above the **Asset types** list there are two buttons: *Export asset types* (arrow down) and *Import asset types* (arrow up).

## Step by step: export

1. Click *Export asset types*.
2. Tick the asset types you want to include. By default they are all ticked; use **Everything** to tick or untick them all.
3. Click **Export**. You get a file *middelsoorten-yyyy-mm-dd.json*.

## Step by step: import

1. In the other environment, open the template designer and click *Import asset types*.
2. Choose the export file. The **Import asset types** window shows all asset types in the file, with the number of fields and the environment they come from.
3. Tick what you want to import. New asset types are ticked by default.
4. If an asset type with the same name already exists, it shows **Already exists – update**. Tick the asset type and *Already exists – update* if you want to overwrite the existing one with the layout from the file. If you don't, it is skipped.
5. Leave **Supplement choice lists of fields you already have with the values from the file** on if existing lookup lists should get the missing values from the file. Existing values are always kept.
6. Click **Import**.

## How fields and datasets are taken over

- If a field with the same type already exists in the field library, that field is reused. The label and settings of the existing field stay as they are.
- If a field already exists with a different type (for example text instead of date), a new field is created. The summary and description are moved to the new field automatically.
- A dataset with the same name and the same columns is reused; otherwise a new dataset is created.
- A new asset type starts at sequence number 1. Use **Set up numbering** to check that the *Start value* is right, so that no asset IDs are issued twice.

## After importing

- Check the imported asset types in the template designer.
- If you use permissions per asset type, grant permissions on the new asset types in the permission groups. They don't get them automatically.
- If you use *My objects* in the self-service portal with a selection of types, tick the new type there if needed.

## Common problems

- **"This is not a TicketFox asset type export file."** – you chose a different file, for example an export of the asset overview (CSV) or of the configuration. Use the file from *Export asset types*.
- **"Tick at least one asset type."** – nothing is ticked for import.
- **An asset type was not updated** – it already existed and *Already exists – update* was not ticked.
- **A field now appears twice in the library** – in the other environment, a field with the same name had a different type. Decide in the template designer which field you want to keep.

## See also

- [Set up asset types (templates) in the template designer](/assets/asset-types)
- [Acceptance environment: test without affecting production](/administration/acceptance-environment)
- [Import people, organisations, sites, suppliers and assets from Excel or CSV](/administration/import-from-excel)
