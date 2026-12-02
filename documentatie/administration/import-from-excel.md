---
title: "Importing persons, organisations, sites, suppliers and assets from Excel or CSV"
description: "Record or update many cards at once from an Excel or CSV file: map columns, check a preview first, fix error rows and undo an import if necessary."
source: "importeren-uit-excel-of-csv"
---

# Importing persons, organisations, sites, suppliers and assets from Excel or CSV

If you have many persons, organisations, sites, suppliers or assets to record, for example when moving from another system, you don't have to create them one by one. You import them all at once from an Excel or CSV file. Before anything is saved, you see per row what is going to happen. If something does go wrong, you undo the import.

## Before you start

- You need the permission *Create* to import new cards and *Write* to update existing cards, on the section you are importing (permission group, section Relations or Asset management).
- Import in this order: first **organisations**, then **sites**, then **persons** and **suppliers**, and finally **assets**. An import looks up linked cards (such as a person's organisation) by name; those must already exist.
- You don't import operators. Every operator counts towards the licence; create them as described in [Adding and inviting a new operator](/people/add-operator).

## Where to find it

- Main menu (TicketFox logo) → **Modules → Supporting files** → block **Import** → *Persons*, *Organisations*, *Sites* or *Suppliers*.
- Main menu → **Modules → Asset management** → block **Import** → *Assets*.

The import opens in its own tab. You can carry on working in other tabs in the meantime.

## The file

- An Excel file (.xlsx, the first sheet) or a CSV file (separated by semicolon, comma or tab).
- The **first row** contains the column names. Each following row is one card.
- On the first step, download the **example file** (button *Excel* or *CSV*). It contains all columns and one example row. You can use it as a starting point.
- Under **What can you import** you see per column whether it is required and what it should contain: yes/no, a date (such as 31-12-2026), a choice from a fixed list or the name of an existing card.
- Columns you don't need can be left out or set to *Do not import* later.

## Step by step

1. **Choose file.** Drag the file onto the *Choose file* box or click it. For assets, first choose the **Asset type**: you always import assets of one type, with the fields of that type's template.
2. **Map columns.** TicketFox suggests a field for each column based on the column name. Check this in the column *Import as* and adjust where needed. Choose *Do not import* for columns you want to skip. Under *Example* you see the first values from your file.
3. **Existing cards.** Under **Recognise by**, choose which field TicketFox uses to see that a card already exists, and under **What to do** whether you add new cards, update existing ones, or both (see below).
4. **View example.** TicketFox shows per row what is going to happen. Nothing has been saved yet. Use *Back* to adjust the mapping.
5. **Import.** Click **Import**. A bar shows the progress; *Stop* cancels after the batch that is being processed at that moment. You then see the **Result** with the numbers and all rows with an error.

## Recognising existing cards

| Section | Recognise by |
| --- | --- |
| Persons | Email address, login name, network login name or the person number |
| Organisations | Name or the organisation number |
| Sites | Name (within the organisation, if it is in the file) |
| Suppliers | Name or debtor number |
| Assets | Asset ID, or a field such as serial number or name |

Upper and lower case and spaces at the start or end don't matter for recognition. Under **What to do** you choose:

- **Add new and update existing** – the usual choice.
- **Only add new (skip existing)** – existing cards are skipped and stay as they are.
- **Only update existing (skip new)** – rows that don't match an existing card are skipped.

When updating, only what is in the file changes. An **empty cell leaves the existing value as it is**.

## The preview and error rows

For each row you see the result:

- **New** – a new card is created.
- **Update row** – an existing card is changed; per field you see the old and the new value.
- **Unchanged** – the card already exists and the file changes nothing.
- **Skipped** – for example because you only add new cards, or (for assets) because the row belongs to another type.
- **Error** – with the reason, for example an unknown organisation, a required field that is empty, an invalid date or a row that appears twice in the file.

Click the buttons above the table (such as *Error 3*) to see only those rows. A row with an error is **skipped** during the import; the other rows go ahead. Correct the error rows in your file and import it again: cards that came in correctly are then recognised and not created twice.

Linked cards (organisation, site, manager, supplier) are looked up by **name**; a person also by email address or number. If the name doesn't exist, or there are several cards with that name, the row becomes an error row. TicketFox never creates a missing organisation or site itself. If there are several sites with the same name, also include the *Organisation* column.

## Importing assets

- The columns match **Asset overview → Export**. That way you can edit an export in Excel and import it again.
- **Asset ID** may stay empty if the type numbers automatically; new assets then get the next number.
- **Type** is a check: rows of another type are skipped. That way you can import an export with several types one type at a time.
- **Status**: *Operational* or *Not operational*. If the status is in the file, it is no longer determined automatically for that asset.
- **Assigned to**: the name of a person, site (optionally *Site – Location*) or organisation. Separate several with a semicolon. Existing assignments stay in place.
- A field with a fixed list of choices only accepts values from that list; a supplier must already exist.

## Undoing an import

Straight after importing, the button **Undo import** appears below the result. You can also do it later: on the first step of the import tab there is the block **Previous imports** with the date, who, the file and the numbers, with *Undo* for each import.

- **Newly created cards** are deleted. If such a card has since been linked to something (for example as requester of a ticket or as the assigned person of an asset) or changed by someone, it is **archived** instead of deleted.
- **Updated fields** get their old value back. A field that someone changed after the import stays as it is.
- Afterwards you see what was deleted, archived and restored, with an explanation for cards that could not be (fully) reverted.

## Log

Every card that an import creates or changes appears in that card's history and in the **Audit log**, with the source **Data import** under *Via* and the name of the file. For assets, the history also shows the entry *Imported*.

## Common problems

- **Strange characters (Ã© instead of é)** – this doesn't happen with Excel files. For CSV, TicketFox recognises both UTF-8 and Excel's default encoding; if you still see it, save the file as *CSV UTF-8* or as .xlsx.
- **Every row becomes a new card** – the column for *Recognise by* is not mapped or contains different values than in TicketFox (such as a different email address).
- **Leading zeros gone (phone number 612… for example)** – Excel stored the column as a number. Set the column to *Text* in Excel and enter the values again, or use CSV.
- **"Unknown organisation"** – import the organisations first, or check that the name matches the name in TicketFox exactly.
- **The View example button doesn't work** – no column has been mapped yet, or a field that is required for new cards has no column (this is shown in red under *Existing cards*).

## See also

- [Creating persons, organisations and sites](/people/people-organisations-sites)
- [Creating, assigning and linking assets](/assets/create-and-link)
- [Checklist: setting up a new TicketFox environment](/getting-started/new-environment-checklist)
