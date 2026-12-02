---
title: "The asset overview: search, filter, columns, bulk edit and export"
description: "Set up the All assets overview the way you want: search, filter by asset type and archive status, choose and sort columns, update or archive many assets at once and export the list to Excel."
source: "assets-overzicht-filteren-kolommen-bulk-exporteren"
---

# The asset overview: search, filter, columns, bulk edit and export

The asset overview (*All assets*) lists all assets. You set up the overview yourself: which asset types, which columns and in which order. TicketFox remembers your columns and view per operator. From the overview you can also update many assets at once and export the list.

## Before you start

- You need Read on *Assets* or on one or more asset types. You only see assets of types you are allowed to read.
- For **Bulk edit** you need Write (fill in field) or Archive (archive and unarchive).

## Where to find it

Main menu (TicketFox logo) → **Overview ▸ Asset overview**, or Main menu → **Modules → Asset management → Asset overview**.

## Search

- Type in **Search assets** (Ctrl+F). TicketFox searches the asset ID, the summary and all filled-in fields, such as serial number, brand or IMEI.
- The list updates as you type.

## Filter: Overview layout

On the left is the **Overview layout** panel. Use the double arrow to collapse or expand it. On the **Filters** tab:

- **Show archived items** – *Active only* (default), *Archived only* or *Active and archived*. Archived assets are shown in grey in the list.
- **Asset types** – tick one or more types. Each type shows the number of active assets. Use *Search for asset type* to find a type quickly; use **Select all** and **Deselect all** to switch everything on or off. Nothing ticked means: all types.

The tab shows in brackets how many filters are active.

## Choose and sort columns

On the **Columns** tab:

- Under **Shown** are the columns you see. *Asset ID* is always first. Move a column with the *Up* and *Down* arrows, or remove it with the cross (*Hide*).
- Under **Add** you choose extra columns: *Type*, *Summary*, *Assigned to*, *Status*, *Modified* and every field from the templates (marked *template field*), for example Brand or Purchase date. Search with *Search column or field…*.
- Click a column header to sort by that column; click again to reverse the order. You cannot sort by *Assigned to*.
- Drag the edge of a column header to make the column wider or narrower.

The *Status* column is only available if asset status is tracked (see [Set asset status automatically based on outages](/assets/automatic-status)).

## View and paging

- **Compact view** – smaller rows, 100 assets per page instead of 50.
- At the bottom you page through with the arrows, or jump to the first or last page.
- Click an asset ID or double-click a row to open the asset card. On the card you page through the assets of the overview you last viewed with the *Previous* and *Next* arrows.
- **Create** (Ctrl+N) creates a new asset. Use **Template designer** at the top right to open the template designer, if you have permission.

## Bulk edit

1. Tick the assets. The tick box in the header selects all assets on the current page. At the bottom you see how many are selected.
2. Click **Bulk edit**.
3. Choose an action:
    - **Fill in field** – choose a field and enter the value. All selected assets get that value, for example a new *Supplier* or *End of warranty*.
    - **Archive** – archive all selected assets.
    - **Unarchive** – bring all selected assets back from the archive.
4. Click **Apply**.

Assets whose template does not have the chosen field, and assets of types you don't have permission for, are skipped. Every change is recorded in the asset's history. You only see Archive and Unarchive if you have the Archive permission. Archiving through bulk edit does not ask for a reason; if you want to record a reason, archive from the card (see [Archive, unarchive and delete assets](/assets/archive-and-delete)).

## Export

- Click **Export**. You get a CSV file (*middelen-yyyy-mm-dd.csv*, semicolon as separator) that opens directly in Excel.
- The export contains the assets matching your search, filters and sorting, across all pages, not just the page you see.
- Columns: Item ID, Type, Summary, Assigned to, Status, followed by all fields from the field library (yes/no fields as Yes or No). The columns you chose in the overview don't affect the export.
- Every export is recorded in the audit log.

## Common problems

- **Bulk edit is greyed out** – nothing is ticked yet.
- **A bulk change was not applied to some of the assets** – those assets don't have the field in their template, or you don't have permission for their asset type.
- **An asset is missing from the list** – it is archived (change *Show archived items*), it falls outside the ticked asset types, or you don't have read permission for that type.
- **The Status column is missing** – status tracking is switched off under Settings → Module settings → Asset management → General.

## See also

- [Create, assign and link assets](/assets/create-and-link)
- [Archive, unarchive and delete assets](/assets/archive-and-delete)
- [Import people, organisations, sites, suppliers and assets from Excel or CSV](/administration/import-from-excel)
- [Permissions per asset type: who can see and change which assets](/assets/permissions-per-asset-type)
