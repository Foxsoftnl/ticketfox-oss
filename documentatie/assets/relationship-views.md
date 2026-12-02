---
title: "View how assets are connected: list, organisation chart, universe and impact"
description: "With the Tree button on the asset card you see which assets sit above and below an asset and what an outage affects, as a list, organisation chart, universe or impact overview."
source: "assets-boomweergaven-lijst-organogram-universum-impact"
---

# View how assets are connected: list, organisation chart, universe and impact

Assets are often connected: a monitor to a PC, a server in a rack, a switch above a whole floor. With the **Tree** button on the asset card you see those connections at a glance: which assets sit above it (parents), which below it (children) and which are linked to it as equals. You also see straight away what an outage affects. There are four views: **List**, **Organisation chart**, **Universe** and **Impact**.

## Before you start

- You need read permission on *Assets* or on the asset type of the asset (permission group, Asset management section).
- Assets of asset types you are not allowed to read are left out of the views.
- You record the links in the **Relations** block of the asset card, with **Link assets** (as child, as parent or simply linked). See [Create, assign and link assets](/assets/create-and-link).

## Where to find it

1. Open an asset, for example via Main menu → **Overview ▸ Asset overview**.
2. At the top right, next to **Save**, click **Tree**. Use **Card** to go back to the normal card.
3. Choose the view at the top: **List**, **Organisation chart**, **Universe** or **Impact**. TicketFox remembers your choice; next time the tree opens in the same view.

## Colours and messages at the top

- **Red** – the asset itself is *not operational*.
- **Orange** – the asset itself works, but is *affected*: something above it is not operational. You see for example *Affected by SW-0012*.
- **Red dotted line** – this is where the outage runs, from a broken or affected asset to its children.
- **Red dot with outage below** – a collapsed branch contains an asset that is not operational.

Above the view there is a bar when something is wrong, for example *SW-0012 is not operational. As a result, 14 assets below it are affected.*, *… is affected: … above it is not operational* or *Below …, 2 assets are not operational.* An affected asset keeps its own status; the colour is only a warning. How the status itself is determined is explained in [Set asset status automatically based on outages](/assets/automatic-status).

## The side panel

In List, Organisation chart and Universe there is a side panel on the right. Click an asset in the view and the panel shows that asset: asset ID, type, summary, status, the filled-in fields per block, **Assigned to**, the number of parents, children and linked assets, the **Open tickets** (click a number to open the ticket) and the notes. Use the arrow at the top right to open the asset card in its own tab; use the cross to close the panel.

In **Universe**, the panel shows **all** fields of the card, including empty ones. This way you immediately see which data is still missing.

## List

An expandable list, like a file explorer.

- At the top **Parents**, in the middle the asset itself (framed), below it **Children** and at the bottom **Linked** (assets linked as equals).
- Expand or collapse a branch with the arrow. On a parent, use *Show parents* to show its parents, and *Show other children* to show the other assets under the same parent.
- A branch with an outage below it opens automatically.
- Use the arrow at the end of a row (visible when you hover over it) to open the card of that asset.

## Organisation chart

A diagram from top to bottom: the parents above, the asset in the middle, the children below. Assets linked as equals are to the right, connected with a dotted line.

- Children without children of their own are listed one below the other, so the diagram doesn't get too wide.
- Below a box with children there is a circle: **−** collapses the branch, **+3** expands it again. If the circle is red, the collapsed branch contains an outage.
- At the top right you zoom with **−** and **+**. **Fit** shrinks the diagram so it fits on screen.
- Hover over a box and click the arrow (*Open card*) to open the asset card.

## Universe

The asset is shown as a large bubble in the middle, with the linked assets in a circle around it. An arrow runs from parent to child; a line without an arrow is a link between equals. Children are placed below their parent, so you can see what sits above what. The universe is useful for exploring a large network step by step.

- **Expand** – click the **+** at the bottom right of a bubble (*Show links of this item*). The links of that asset appear around it. Use **−** (*Collapse*) to remove them again, including anything expanded below it. The + is only shown if there is more to show; a red + means there is an outage below it.
- **Select** – click a bubble to see it in the side panel.
- **Open** – double-click a bubble, or click the arrow at the top right (*Open in a new tab*).
- **Arrange** – drag a bubble to another place; it stays there and whatever it touches moves aside. Drag the background to pan and scroll to zoom in and out.
- **Fit everything** zooms so that all bubbles are visible. **Rearrange** puts everything back in the starting layout.

## Impact

Impact answers the question: what goes down if this asset fails?

- At the top you see for example *If SW-0012 fails, that affects 14 assets*, with a count per type (*8 × Workstation, 6 × Printer*). If the asset is already not operational, it says *SW-0012 is down: 14 assets affected*.
- Below that are all assets that sit (directly or through other assets) below this asset, grouped by type. For assets that are not directly below this asset, you see the path to them, for example *via SW-0012 → PP-0003*.
- On the right, **… depends on** lists all assets above it, nearest first. Assets that are not operational are marked red.
- Click an asset ID to open the asset card.

## Common problems

- **The Tree button is missing** – the asset hasn't been saved yet. Save it first.
- **There is nothing above or below the asset** – there are no parent or child links. Assets linked as equals only appear under *Linked*, on the right in the organisation chart and in the universe; they don't count towards the impact.
- **An asset I expect is not there** – you don't have read permission on that asset type.
- **An asset is orange but works fine** – orange only means that something above it is not operational. If that asset's status is no longer correct, change it or resolve the outage ticket.

## See also

- [Create, assign and link assets](/assets/create-and-link)
- [Set asset status automatically based on outages](/assets/automatic-status)
- [Permissions per asset type: who can see and change which assets](/assets/permissions-per-asset-type)
