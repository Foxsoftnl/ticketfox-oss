---
title: "Set asset status automatically based on outages"
description: "TicketFox can automatically set an asset to \"not operational\" while an open outage ticket is linked to it, and back to operational when the ticket is resolved. This page explains how to set it up and how it works."
source: "KI 000039, assets-aanvulling-ki-000039-impact-en-geschiedenis"
---

# Set asset status automatically based on outages

Every asset has a status: *operational* or *not operational*. You can keep track of that status by hand, but TicketFox can also do it automatically based on tickets. As long as an open ticket of an outage type is linked to the asset, it is not operational. Once that ticket is resolved, the asset becomes operational again by itself. This way you see straight away in the asset overview and on tickets which devices are broken right now.

## Before you start

- You need the permission *Template designer and asset management settings* (Write).
- Decide which ticket types count as an outage. By default that is the type *Incident*.

## Set up

1. Main menu (TicketFox logo) → **Settings** → **Module settings → Asset management → General**.
2. Check the settings in the **Status of assets** block (see below).
3. Click **Save**.

## The settings

- **Track status of assets (operational / not operational)** – on by default. Off: there is no status and no switch on the asset card and no Status column in the overview.
- **Determine status automatically based on tickets** – on by default. Only visible if status is tracked.
- **Ticket types that count as an outage** – tick the ticket types that make an asset not operational. Nothing ticked means: the type *Incident*.

## How it works

- An asset belongs to a ticket if it is the **Object** on the ticket, or if it is linked via **Links → Assets**.
- If there is at least one ticket of an outage type that is not yet resolved and not archived, the asset becomes not operational.
- When the last of those tickets is resolved (or unlinked, or changed to another type), the asset becomes operational again.
- The status is updated when a ticket is saved or linked, or when the asset itself is saved.
- Every automatic change is recorded in the asset's history, for example *"Not operational because of ticket …"* and *"Operational (fault resolved)"*.

## Per asset: automatic or manual

On the asset card there is a choice next to the status:

- **Determine status automatically** – the status follows the tickets. The switch cannot be changed by hand.
- **Set status manually** – you set the asset to operational or not operational yourself with the switch. This always takes precedence over the automatic status.

New assets are set to automatic by default. Use manual for example for a device that is being repaired without a ticket for it.

## Where you see the status

- On the asset card: *This asset is operational.* or *This asset is not operational.*
- In the asset overview in the **Status** column, and in the export.
- On a ticket, next to the chosen object.
- In the tree view of an asset. There you also see which assets below it are *affected* by an outage above them. Those assets keep their own status.

In the tree of an asset (**Tree** button), the **Impact** view shows which assets below it are affected if the asset is not operational, grouped by type. A bar at the top sums it up, for example *… is not operational. As a result, 14 assets below it are affected.* See [View how assets are connected: list, organisation chart, universe and impact](/assets/relationship-views).

Automatic status changes are recorded in the asset's history under the name *System*. The ticket number in the line is clickable and opens the ticket that changed the status.

## Tips

- Make sure operators always choose the right object on the ticket for an outage. Otherwise the status is not updated.
- If you switch on automatic status later, existing assets are updated as soon as a linked ticket or the asset itself is saved. There is no one-off recalculation of all assets.
- Should a type such as "Network outage" also count as an outage? Then tick it as well under **Ticket types that count as an outage**. Note: once you tick something, *Incident* only counts if you tick it too.

## See also

- [Create, assign and link assets](/assets/create-and-link)
- [Set up asset types (templates) in the template designer](/assets/asset-types)
