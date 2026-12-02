---
title: "Archive, unarchive and delete assets"
description: "Archive an asset that is no longer in use with a reason, bring it back later, or delete it permanently; also for a whole asset type."
source: "assets-archiveren-de-archiveren-verwijderen"
---

# Archive, unarchive and delete assets

When a laptop is taken out of service, a phone is lost or an asset was accidentally created twice, you archive it. An archived asset disappears from dropdown lists and from the self-service portal, but its data and history are kept. You can always bring it back. Permanent deletion is also possible, but is usually not the best choice.

## Before you start

- Archive and unarchive: the *Archive* permission on *Assets* or on the asset type.
- Permanent deletion: the *Delete* permission on *Assets* or on the asset type.
- Archive or delete a whole asset type: the *Template designer and asset management settings* permission with Write.

## Archive an asset

1. Open the asset card and click **More → Archive** at the top right.
2. In the **Archive asset** window, choose a **Reason for archiving**, for example *Broken* or *Sold or disposed of*. The reason is required if the list of reasons has values.
3. Click **Archive**.

The card header then shows *Archived · Broken*. The **History** block shows *Archived (Broken)* with who did it and when.

## What archiving does

- The card is **read-only**: there is no Save button and you can no longer assign or link. If you want to change something, unarchive it first.
- The asset can no longer be chosen as the object of a ticket and no longer appears under *My objects* in the portal.
- In the asset overview you only see it with **Show archived items** set to *Archived only* or *Active and archived*. It is then shown in grey.
- Unique fields still apply: the serial number of an archived asset cannot be used again (see [Set up asset types (templates) in the template designer](/assets/asset-types), Unique).
- Tickets, assignments, links and history are kept.

## Unarchive

Open the archived asset card and click **More → Unarchive**. No window appears; the asset is active again straight away and the reason is cleared. The history shows *Unarchived*.

## Many assets at once

In the asset overview, tick the assets, choose **Bulk edit** and then **Archive** or **Unarchive**. Bulk edit does not ask for a reason. See [The asset overview: search, filter, columns, bulk edit and export](/assets/overview).

## Change the list of reasons

The reasons come from the general lookup list **Reason for archiving**. That list applies to all cards you archive, such as people and organisations. By default it includes *No longer in use*, *Out of service*, *Left the organisation*, *Created twice*, *Sold or disposed of*, *Broken* and *Other*. You change the list via Main menu (TicketFox logo) → **Settings** → **Functional settings → General lookup lists → Reason for archiving**. For this you need Write on the permission *General settings (general, country and language, lookup lists, default views, task notifications, service windows)*.

## Delete an asset permanently

1. Open the asset card and click **More → Delete**.
2. Confirm with **Delete**.

The asset disappears together with its assignments, relations and history. Tickets, changes and problems remain, but without this object. This cannot be undone. Only use delete for an asset that should never have existed, for example a test asset; archive in all other cases.

## Archive a whole asset type

1. Main menu → **Modules → Asset management → Template designer** and choose the asset type.
2. Click **Archive asset type**.
3. Choose a **Reason for archiving**. If the type has assets, you can tick **Also archive all … assets of this type**. Their history then shows the reason with *asset type archived*.
4. Click **Archive**.

The type can then no longer be chosen for new assets and appears at the bottom of the template designer under *Archived*. Existing assets remain if you don't archive them along with it. Use **Unarchive** to bring the type back; archived assets of that type stay archived.

You can only **delete** an asset type if there are no assets of that type at all, not even archived ones. Otherwise the **Delete** button is greyed out.

## Common problems

- **"This card is archived and cannot be changed. Unarchive it first."** – the asset is archived. Choose *More → Unarchive*.
- **The Archive button in the window stays greyed out** – choose a reason first.
- **More is missing or has no Delete** – you lack the Archive or Delete permission on this asset type.
- **"… still has assets and cannot be deleted"** – there are still assets of this type, including archived ones. Archive the asset type instead of deleting it.

## See also

- [Create, assign and link assets](/assets/create-and-link)
- [The asset overview: search, filter, columns, bulk edit and export](/assets/overview)
- [Set up asset types (templates) in the template designer](/assets/asset-types)
- [GDPR: anonymise data and set retention periods](/administration/gdpr)
