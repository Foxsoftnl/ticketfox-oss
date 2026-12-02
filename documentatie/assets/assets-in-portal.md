---
title: "Show assets in the self-service portal (My objects)"
description: "In the self-service portal, requesters see under My objects which assets are assigned to them, their site or their organisation. You decide which types, which text and which assets they see."
source: "assets-in-de-selfserviceportal-mijn-objecten"
---

# Show assets in the self-service portal (My objects)

In the self-service portal, **My objects** lists the assets that belong to the requester: their laptop and phone, and for example the printer at their site. This way the requester knows which device they have and can log a ticket more easily. If something is wrong, they report it with the *Let us know* link.

You set this up in three places: the portal settings (on/off and which types), the asset type (which text the requester sees, or hide the type completely) and the person (only their own objects or those of the organisation).

## Before you start

- The *Asset management* and *Self-service portal* features are switched on (see [Switch features (modules) on or off](/getting-started/modules)).
- For the portal settings you need the permission *Self-service portal: settings (general, search terms)*, for the asset type *Template designer and asset management settings* (Write), and for the person Write on *Persons*.
- The assets must be assigned to a person, site or organisation (**Assignments** block on the asset card).

## Which assets does the requester see

- Assets assigned to the requester themselves, under **Mine**.
- Assets assigned to their site, under **At my site**.
- If *'My objects' shows* on their person card is set to *Organisation* or *Organisation + subsidiaries*, they also see the assets assigned to that organisation (or those organisations), to their sites and to colleagues in that organisation. These also appear in the second section.
- They never see archived assets or assets of a hidden asset type.

For each asset the requester sees the icon of the asset type, the asset ID (bold), a description and the name of the type. The requester cannot change anything about the assets in the portal.

## Step 1: switch on My objects and choose types

1. Main menu (TicketFox logo) → **Settings** → **Module settings → Self-service portal → General**.
2. In the **What the requester sees** block, switch on **Show my objects (assigned to the person or their site)**. It is on by default. Off: the My objects page disappears from the portal.
3. Under **Which object types (nothing ticked = all)**, tick the asset types requesters may see, for example only Laptop and Mobile phone. Nothing ticked means: all types.
4. Click **Save**.

## Step 2: the description per asset type

By default the asset's summary is shown below the asset ID. That is often technical (serial numbers, versions). Per asset type you can set your own, easy-to-understand text for the portal.

1. Main menu → **Modules → Asset management → Template designer** and choose the asset type.
2. In the **General** block, click **Set up SSP description**.
3. Type the text and insert fields with **Insert field**, at the cursor position. For example: `{Brand} {Model}` or `Phone {Phone number}`. If a field is empty, it is left out together with the text before it.
4. Click **Set description** and then **Publish**.

If you leave the text empty, the requester sees the summary. In the General block of the template designer you see the portal text you set below the summary, preceded by *SSP:*.

## Hide an asset type in the portal

Some types don't belong in the portal, such as servers, switches or licences. In the same window (**Set up SSP description**), tick **Do not show this asset type in the self-service portal** and publish. The template designer then shows *SSP: not shown*. This works independently of the types you ticked in the portal settings: a hidden type is never visible.

## Step 3: own objects or those of the organisation

On the person card, the **Self-service portal** block contains the field **'My objects' shows**:

- **Own objects only** – assets of the person themselves and of their site. This is the default.
- **Organisation** – also all assets of their organisation, its sites and colleagues.
- **Organisation + subsidiaries** – the same, including subsidiaries.

Use Organisation for example for a contact person or IT coordinator at a customer. You set the value new people get under Main menu → **Settings** → **Module settings → Supporting files → Persons**, block **New persons**, field **'My objects' shows**.

## Common problems

- **The requester sees "No assets have been assigned to you."** – nothing is assigned to them or their site, or the types are excluded. Check the assignments on the asset card, the site on the person card, the ticked types and whether the type is hidden.
- **My objects is not in the portal** – *Show my objects* is off, or the Asset management feature is off.
- **A new asset type doesn't appear** – a selection has been made under *Which object types* that doesn't include the new type. Tick it.
- **"Unknown field in the description for the self-service portal"** – the text contains a field that doesn't exist. Insert fields with *Insert field* instead of typing them.
- **An archived asset is no longer listed** – that's correct: archived assets are not shown in the portal.

## See also

- [Switch on and set up the self-service portal](/self-service-portal/set-up)
- [Give requesters access to the self-service portal](/self-service-portal/access-for-requesters)
- [Set up asset types (templates) in the template designer](/assets/asset-types)
- [Create, assign and link assets](/assets/create-and-link)
