---
title: "Set up asset types (templates) in the template designer"
description: "In the template designer you decide which kinds of assets you keep track of and what the card of each type looks like: blocks, fields, datasets, numbering and summary."
source: "KI 000037, assets-aanvulling-ki-000037-archiveren-en-overzetten, assets-aanvulling-ki-000037-dataset-van-kaart-halen, assets-aanvulling-ki-000037-omschrijving-ssp"
---

# Set up asset types (templates) in the template designer

Every asset in TicketFox belongs to an **asset type**, such as Laptop, Mobile phone, Printer or Licence. The asset type is the template: it determines which fields are on the card, how the card is laid out, how new assets are numbered and which summary you see in overviews. You set this up yourself in the template designer.

## Before you start

- You need the permission *Template designer and asset management settings* (Read to view, Write to change).
- The Asset management feature must be switched on (see [Switch features (modules) on or off](/getting-started/modules)).
- Think in advance about which data you really want to keep per type. A few fields that are filled in well work better than lots of empty fields.

## Open the template designer

- Main menu → **Modules → Asset management → Template designer**, or
- in the asset overview (*All assets*), click **Template designer** at the top right, or
- on an asset card via **Open design mode**. You then edit the template of that type directly.

On the left are all asset types with the number of assets per type. Archived types are at the bottom under *Archived*. On the right you see the template in the form of the asset card.

## Step by step: set up an asset type

1. Click the plus above the list (*New asset type*), type a name (for example "Tablet") and click **Create**. Or choose an existing type.
2. In the **General** block, use **Change icon** to choose an icon. You can search by name, for example "printer" or "licence".
3. Use **Set up numbering** to choose how the asset ID is determined (see below).
4. Use **Add block** to add the blocks you want on the card.
5. In a fields block, use **Add field** to add fields. Click the circle next to a field to make it required (red) or optional again.
6. Use **Set up summary** to set the summary text.
7. Click **Publish** (Ctrl+S). Only then do operators see the new layout.

## Blocks

With **Add block** you choose from:

- **Fields** – a block with fields. Can appear more than once on the card, for example "Hardware" and "Purchase".
- **Dataset** – a table with its own columns and multiple rows per asset, for example installed software or maintenance visits. Can also appear more than once.
- **Assignments** – which people and locations the asset is assigned to.
- **Relations** – linked assets, as parent, child or equal.
- **History** – tickets, changes and other events of the asset.
- **Asset notes** – a free text field.

Assignments, Relations, History and Asset notes can only appear once on the card; if they are already there, they are greyed out. Without an Assignments block you cannot assign assets of that type, and without Relations you cannot link them. Drag blocks to another place or column. Use **Column ratio** to choose the layout: *One column*, *Wide left, narrow right*, *Two equal columns* or *Narrow left, wide right*.

## Fields

Fields live in a shared field library. In **Add field** you choose **Reuse existing field** or **Create new field**. So you create a field such as "Purchase date" or "Serial number" once and use it in all types. Field types:

- **Text** and **Text (multiple lines)**
- **Number**
- **Lookup list** – a dropdown list; you enter the values one per line.
- **Date** and **Date/time**
- **Check box** – yes or no.
- **Supplier (link)** – a supplier from the list of suppliers.

**Unique**: for every field except a check box you choose *Not unique*, *Unique in this template* or *Unique across all templates*. When saving, TicketFox then checks whether the value is already on another asset, including archived ones. Useful for serial numbers and IMEI numbers.

If you edit an existing field (label, values, unique) that is also used in other types, you see a warning. The change applies everywhere.

## Dataset

A dataset is a table with its own columns. Add columns with **Add column**; for each column you choose a name and a type: *Text*, *Numeric*, *Date*, *Tick* or *Dropdown list*. You can use a dataset in several types via **Reuse existing dataset** at the bottom of the Add block menu. Changing columns then applies to all types with that dataset; values already filled in are kept. A dataset holds at most 500 rows per asset.

Remove a dataset from the card with the bin in the block header (*Remove dataset from this card*). The dataset itself still exists and can be added again via **Reuse existing dataset**. Use the pencil next to the name (*Rename dataset*) to rename the dataset. Click a column (*Edit column*) to change the name, type or choice values of that column. A dataset can only appear once in the same template. Operators fill in the rows on the asset card with **Add row**.

## Numbering

- **Assign asset ID automatically** – on: TicketFox assigns an asset ID itself when saving. Off: the operator enters the asset ID.
- **Number prefix** – the fixed text before the number, for example `PC-{YY}`. With `{YY}`, `{YYYY}` or `{MM}` the year and month update automatically.
- **Sequence number length** and **Start value** – determine the sequence number. Under *Example* you immediately see the result, for example `PC-260001`.

## Summary

The summary is a short text shown with the asset in overviews and search results. You type it yourself and insert fields with **Insert field**, at the cursor position. Example: `SN: {Serial number} - {Model}`. If a field is empty, it is left out together with the text before it.

## Description in the self-service portal

Requesters see their assets in the self-service portal under *My objects*: the asset ID in bold, with a description below it. By default that is the summary. With **Set up SSP description** in the **General** block you set your own, easy-to-understand text per asset type, just like the summary with **Insert field**, for example `{Brand} {Model}`. Click **Set description** and then **Publish**. Empty = the summary.

In the same window, tick **Do not show this asset type in the self-service portal** for types requesters don't need to see, such as servers or licences. The General block then shows *SSP: not shown*; otherwise you see the text you set after *SSP:*. See [Show assets in the self-service portal (My objects)](/assets/assets-in-portal).

## Archive or delete an asset type

- **Archive asset type** – the type can no longer be chosen for new assets. Existing assets keep existing; you can choose to archive them as well. You can always restore it.
- **Delete** – only possible if there are no assets of that type. The fields stay in the library.

With **Archive asset type**, TicketFox asks for a **Reason for archiving**. If the type has assets, you can tick **Also archive all … assets of this type** in the same window. Bring back an archived type with **Unarchive**; its assets then stay archived. See [Archive, unarchive and delete assets](/assets/archive-and-delete).

## Asset types to another environment

With the buttons *Export asset types* and *Import asset types* above the Asset types list, you transfer asset types with their layout, fields and datasets to another environment, for example from acceptance to production. See [Export and import asset types to another environment](/assets/export-import-asset-types).

## Tips

- In permission groups you can give a separate permission per asset type (*Asset type: name*), on top of the general *Assets* permission. This way, telephony administrators can for example only change mobile phones. See [Permissions per asset type: who can see and change which assets](/assets/permissions-per-asset-type).
- If you switch to another type while there are unpublished changes, TicketFox asks whether you want to save them first.
- Only make fields required if operators really know the value when creating the asset.

## See also

- [Create, assign and link assets](/assets/create-and-link)
- [Set asset status automatically based on outages](/assets/automatic-status)
- [Permission groups: decide who can do what](/people/permission-groups)
- [Switch features (modules) on or off](/getting-started/modules)
