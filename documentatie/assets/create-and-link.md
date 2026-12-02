---
title: "Create, assign and link assets"
description: "Record an asset, assign it to a person or location, link it to other assets and find it again in the asset overview, with bulk edit and export."
source: "KI 000038, aanvulling-ki-000038-assets, aanvulling-ki-000038-importeren, assets-aanvulling-ki-000038-archiveren, assets-aanvulling-ki-000038-boomweergaven, assets-aanvulling-ki-000038-datasets-en-middel-id, assets-aanvulling-ki-000038-overzicht"
---

# Create, assign and link assets

An asset (also called an *object* in TicketFox) is something you manage: a laptop, phone, printer, server or licence. On the asset card you record its details and see who or where it is assigned to, which other assets are connected to it and which tickets have been logged about it. The asset type determines which fields and blocks are on the card.

## Before you start

- You need the *Assets* permission: Read to view, Create for new assets, Write to change or assign. There can also be a separate permission per asset type.
- At least one asset type must exist (see [Set up asset types (templates) in the template designer](/assets/asset-types)).

## Create an asset

1. Main menu → **New ▸ Asset**, or **Create** in the asset overview (Ctrl+N).
2. Choose the asset type. Type part of the name and press Enter to pick the first match, or click it.
3. Fill in the fields. Fields with an asterisk are required.
4. **Asset ID**: with automatic numbering you see *Assigned automatically on save*. Otherwise you enter it yourself; each asset ID can only be used once.
5. Save. Only then can you assign and link the asset.

## Fill in tables (datasets)

If there is a dataset on the card, for example *Installed software* or *Maintenance visits*, add rows with **Add row** and delete a row with the bin (*Delete row*). Empty rows are left out when saving. A dataset holds at most 500 rows per asset. The history shows how many rows there were before and after the change.

## Change the asset ID

Click the pencil next to the asset ID in the **General** block (*Change asset ID*), change it and save. Each asset ID can only be used once; otherwise you see *This asset ID already exists.* The change is recorded in the history. Click the asset ID in the card header to copy it.

## Page through the overview

With the *Previous* and *Next* arrows at the top left of the card you page through the assets of the asset overview you last viewed, without going back to the list.

## Assign to a person or location

In the **Assignments** block:

- **Assign person** – search for the person by name or number and click **Assign**.
- **Assign location** – first choose an **Organisation**, then optionally a **Site** and within it optionally a **Location** (room, for example A2.05). Just an organisation is also fine, for example for a licence for the whole organisation.
- If the asset moves, use the pencil next to the assignment (*Move*) to change organisation, site or location in one go.
- Use *Remove link* on an assignment to remove it.

An asset can be assigned to several people and locations at the same time. Every assignment is recorded in the history.

## Link to other assets

1. In the **Relations** block, click **Link assets**.
2. Choose how the assets relate to this asset:
    - *As child* – the other asset sits under this asset, for example a monitor on a PC.
    - *As parent* – this asset sits under the other one, for example a server in a rack.
    - *Simply linked* – equal, without direction.
3. Search for one or more assets (for example by asset ID) and add them.
4. Click **Link selection**.

To unlink: tick the assets and click **Unlink assets**. With the **Tree** button at the top of the card you see all parents and children as a tree, including which assets are not operational or are affected by an outage above them.

In the tree you choose between four views: **List**, **Organisation chart**, **Universe** and **Impact**. On the right is a side panel with the details of the asset you click; in the universe it shows all fields, including empty ones. Impact shows which assets are affected if this asset fails. See [View how assets are connected: list, organisation chart, universe and impact](/assets/relationship-views).

## Link to problems, change activities and knowledge articles

You can also link an asset to a problem, a change activity or a knowledge article. The asset card then shows it among the events. See [Link objects to problems, change activities and knowledge articles](/assets/link-to-problems-changes-knowledge).

## History

In the **History** block you see under *Current events* the open tickets, changes, problems and change activities about the asset and the knowledge articles that are in use, and under *Past events* everything that happened before: creation, field changes, assignments, links and tickets. You can filter on tickets, changes or assignments.

## The asset overview

Main menu → **Overview ▸ Asset overview** opens *All assets*.

- **Search assets** – search the overview.
- **Overview layout** – on the left: under *Filters* you choose asset types and *Show archived items*; under *Columns* you choose which columns you see, including fields from the templates.
- **Compact view** – more rows on screen.
- **Bulk edit** – tick assets and choose *Fill in field*, *Archive* or *Unarchive*. Assets whose template doesn't have the field are skipped. Every change is recorded in the history.
- **Export** – a CSV file (semicolon as separator) with the assets matching your search and filters, with Item ID, Type, Summary, Assigned to, Status and the fields.

The overview remembers your columns and the compact view. You sort by clicking a column header, and search also covers all filled-in fields, such as serial numbers. All options are in [The asset overview: search, filter, columns, bulk edit and export](/assets/overview).

## Many assets at once: import

You import assets of one type in one go from Excel or CSV via Main menu (TicketFox logo) → **Modules → Asset management** → **Import** block → *Assets*. The columns match **Export** in the asset overview, so you can edit an export and import it again, including *Assigned to* and *Status*. See [Import people, organisations, sites, suppliers and assets from Excel or CSV](/administration/import-from-excel).

## Archive and delete

Via **More** on the card you can **Archive** an asset (can be undone later) or delete it permanently. Deleting also removes the assignments, relations and history. Tickets, changes and problems remain, but without this object. Archiving is usually the better choice.

When archiving you choose a **Reason for archiving**, for example *Broken*; it then appears in the card header (*Archived · Broken*) and in the history. An archived asset is read-only, cannot be chosen as the object of a ticket and is not visible in the self-service portal. To bring it back, use **More → Unarchive**. Archiving requires the Archive permission, deleting the Delete permission. See [Archive, unarchive and delete assets](/assets/archive-and-delete).

## Assets on tickets and in the portal

- On a ticket you choose an asset as the **Object**. That object is also linked automatically under Links → Assets, and the ticket appears in the asset's history.
- Requesters see in the self-service portal under *My objects* the assets assigned to them or to their site, if that is switched on in the portal settings. On the person card, *'My objects' shows* determines whether someone sees only their own objects or those of the whole organisation.

## Only the requester's objects

With **Settings → Module settings → Ticket management → General → Objects on a ticket** you decide which objects can be chosen in the **Object** field of a ticket once there is a requester:

- **All objects** (default).
- **Only those of the requester (and their site)**.
- **Those of the requester's organisation**.

If the filter is on, the bottom of the dropdown list shows **Show other objects**. Click it to choose a different object anyway. **Only show objects of the requester** takes you back. If the requester has no objects, you see all objects straight away.

## Contracts on the asset card

If an asset is linked to a contract, the contract appears in the **History** block: a running contract under *Current events*, an expired contract under *Past events*. Click it to open the contract. See [Contract management: contracts, reminders and renewals](/contracts/contracts).

## Common problems

- **I don't see an Assignments or Relations block** – the block is not in the template of this asset type. Add it in the template designer.
- **"… is already in use by …"** – the field is set to unique and the value is already on another asset, possibly an archived one.

## See also

- [Set up asset types (templates) in the template designer](/assets/asset-types)
- [Link objects to problems, change activities and knowledge articles](/assets/link-to-problems-changes-knowledge)
- [Set asset status automatically based on outages](/assets/automatic-status)
- [Create people, organisations and sites](/people/people-organisations-sites)
- [Switch on and set up the self-service portal](/self-service-portal/set-up)
