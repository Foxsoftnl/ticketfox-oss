---
title: "Permissions per asset type: who can see and change which assets"
description: "With the general Assets permission or a permission per asset type, you decide who can view, create, change, archive and delete which assets."
source: "assets-rechten-per-middelsoort"
---

# Permissions per asset type: who can see and change which assets

Not everyone needs access to all assets. Telephony administrators, for example, only work with mobile phones and SIM cards, and facilities only with furniture. That's why in TicketFox you grant permissions on all assets at once or per asset type.

## Before you start

- You need Write on **Permission groups** (part of Administration). See [Permission groups: decide who can do what](/people/permission-groups).
- The Asset management feature is switched on.

## The permissions

In the permission group, under the **Asset management** section, you find:

| Permission | What it controls |
| --- | --- |
| Assets | All asset types at once, including types added later. |
| Asset type: *name* | Only the assets of that one type. There is a row per (non-archived) asset type. |
| Template designer and asset management settings | Setting up asset types, design mode, export and import of asset types and Settings → Module settings → Asset management. Read = view, Write = change. |

For each permission you tick the actions:

- **Read** – see the assets in the asset overview, open them, export them and choose them as the object of a ticket.
- **Create** – create new assets of that type.
- **Write** – change fields, assign, move, link and use the bulk edit action *Fill in field*.
- **Archive** – archive and unarchive, including through bulk edit.
- **Delete** – delete an asset permanently.

## How the permissions work together

- The general *Assets* permission and the permissions per asset type add up. If someone has Read on Assets and Write on *Asset type: Mobile phone*, they see all assets but can only change phones.
- Someone with permissions on only a few types still sees the Asset management menu. The asset overview, the Asset types filter, the export, the choice of type under **New ▸ Asset** and the Object field on a ticket then only show those types.
- In a bulk edit, assets of types you don't have permission for are skipped.
- In the tree views, assets of types you are not allowed to read are left out.
- A new asset type doesn't get permissions automatically. Someone with only per-type permissions only sees the new type once you tick it in the permission group. Someone with *Assets* sees it straight away.
- A SaaS Admin always has all permissions.

## Step by step: a permission group for one type

1. Go to Main menu → **Modules → Supporting files → Permission groups** and open a permission group, or create one with **New ▸ Management → Permission group**, for example *Telephony management*.
2. Don't tick anything for **Assets** (or only Read, if they may view everything).
3. For **Asset type: Mobile phone**, tick the actions they need, for example Read, Create, Write and Archive.
4. Click **Save** and link the permission group to the operator group of the telephony administrators.

## Common problems

- **"You do not have permission for this asset type."** – you are opening an asset of a type you have no read permission on.
- **An operator doesn't see a type under New ▸ Asset** – they have no Create on Assets or on that asset type, or the type is archived.
- **The Save button is missing on the asset card** – no Write on this type, or the asset is archived.
- **More → Delete is missing** – the Delete permission is missing for this type.
- **An archived asset type is not in the permissions matrix** – that's correct; it comes back after unarchiving.

## See also

- [Permission groups: decide who can do what](/people/permission-groups)
- [Set up asset types (templates) in the template designer](/assets/asset-types)
- [Create, assign and link assets](/assets/create-and-link)
