---
title: "Lay out the portal home page (portal designer)"
description: "With the portal designer you lay out the home page and subpages of the self-service portal: with tiles for services, forms, knowledge articles, shortcuts and formatted text, or in a grid with tiles of any size and widgets. You can also make a separate design for an organisation or group."
source: "KI 000027, portaal-aanvulling-ki-000027-ssp-designer"
---

# Lay out the portal home page (portal designer)

The home page of the self-service portal consists of tiles. With the portal designer you decide which tiles are shown, in which order and for whom. With subpages you group services, for example a "Workplace" page with all requests for hardware and software. On the left you see a preview as it appears in the portal, on the right the properties of the selected tile.

## Before you start

- You need the **Self-service portal: SSP designer** permission.
- First create the services and forms you want to put on tiles.

## Opening the designer

Go to Main menu → **Modules → Self-service portal → Portal designer (home and tiles)**. A new environment already has the tiles *Create a ticket*, *My requests*, *My items* and *Knowledge library*, plus one tile per service. **View portal** opens the page in a new browser tab.

## Classic or grid

There are two ways to lay out the tiles:

- **Classic** – tiles in a fixed grid of 3 or 4 columns, with fixed blocks for ongoing requests and news below them. This is how the portal looks by default.
- **Grid** – you choose the number of columns yourself (2, 3, 4 or 6), give each tile its own size and add widgets.

If you don't want to switch the portal over in one go, first create a separate layout:

1. Click **New portal layout** at the top and give it a name, for example *New design*. It starts as a copy of the current layout and is not live yet.
2. Click next to the tiles, so the home page properties appear on the right.
3. Under **Tile layout**, choose **Grid (size per tile, widgets)** and choose the number of **Columns**.
4. Set up the tiles (see below) and click **Save (not live)**. Requesters don't see anything yet.
5. Happy with it? Click **Make live as default** and confirm with **Make live**. The previous layout is kept, so you can always go back.

## Size of a tile

In a grid you give each tile its own size:

- Drag the **bottom-right corner** of a tile in the preview (visible when you hover over the tile), or
- on the right, under **Size in the grid (can also be dragged at the bottom-right corner)**, enter how many columns **Wide** and how many rows **High** the tile is (1 to 4), or tick **Full width**.

On a phone all tiles are stacked; on a tablet they are at most two columns wide.

## Widgets

In a grid, **Add tile** also offers **Widgets**. You can only place them on the home page.

- **My open requests** – the requester's open tickets and requests.
- **Current outages** – outages published in the self-service portal.
- **Popular knowledge articles** – the most read knowledge articles.
- **News** – the news items from the knowledge base.
- **Search the knowledge base** – a separate search field.
- **Announcement** – an eye-catching block of text, in the colour *Brand (information)*, *Orange (attention)* or *Green (good news)*. With **Show from** and **Show until** you show it only between two dates.
- **Contact and opening hours** – a block of formatted text.
- **HTML (own code)** – your own HTML in a sandboxed frame. Scripts work, but have no access to the portal, the login or the requester's data. Set the **Height (pixels)**.

For My open requests, Popular knowledge articles and News you choose the **Number of rows**. In the designer, widgets show sample data.

## Setting up the home page

Click next to the tiles to see the home page properties:

- **Welcome text** – the heading above the search bar. By default "How can we help you?".
- **Header** – *Brand colour*, *Light*, *Photo* or *No header*. If you choose Photo, you can use your own image with **Upload your own photo**; otherwise the login screen photo is used. With **Alignment** (*Centred* or *Left*) and **Height** (*Compact*, *Normal* or *Large*) you decide what the header looks like.
- **Text in the search bar** – the grey placeholder text in the search field.
- **Browser tab title** – by default "Self-service portal".
- **Tile size** – for Classic: *Large* (with description) or *Small* (title only).

Click **Save**. For the layout that is live, requesters see the changes straight away.

## More home page settings

- **Text below the welcome text** – a short line below the heading, for example "We're here for you on working days from 8:30 to 17:00."
- **Show greeting (Hello [first name])** – on by default. The requester's first name is then shown above the welcome text. Not available with *No header*.
- If you uploaded your own photo under *Photo*, **Use the login screen photo** takes you back to the login screen photo.
- **Blocks** – *Show disruptions (bar at the top and the Disruptions page)*, *Show my ongoing requests* and *Show knowledge articles and news*. In a grid, ongoing requests and news are not set here; you add them as widgets instead. Disruptions and knowledge articles are the same switches as in the portal settings.

## Headings, shortcuts and copying

- With the **Heading** tile (group *Structure*) you put a subheading above a group of tiles, for example "Report and request". A heading spans the full width and has a title and optionally a *Text below the title*.
- For a **Shortcut**, tick **Open in a new tab** for an external website.
- With **Copy** (or **Ctrl+C** on a selected tile) and then **Paste** (**Ctrl+V**) you put a copy of a tile on another page or in another layout. **Ctrl+S** saves everything at once.
- Subpages go at most three levels deep: home page → page → page.

## Managing layouts

- At the top you choose which layout you are editing. Each layout shows whether it is *Default, live in the portal*, *Live for organisations/groups* or *Not live (in preparation)*.
- Under **Note** you record what a layout is for, for example "live at the launch of the app".
- You delete a layout that is not live with the bin icon (*Delete portal layout*). You cannot delete the live layout.
- If someone else is working on the same layout at the same time and saves first, you get a message and their work is not overwritten. Copy what you want to keep and reload the designer.

## Adding a tile

1. Click **Add tile** and choose a type:
    - **Built-in** – Create ticket, My requests, My items and Knowledge library.
    - **Services** – Service or Form. A form tile opens one form directly.
    - **Knowledge system** – Knowledge article, for a frequently used guide.
    - **Structure** – Shortcut (to an address starting with https://, mailto: or /), Subpage, Text and Heading.
    - **Widgets** – only with the Grid layout (see above).
2. On the right, choose the target: the service, form, knowledge article or address. Without a target the tile is not shown yet.
3. Optionally change the **Title**, **Description** and **Icon**. If you leave them empty, the tile takes them from the service or uses the default icon.
4. Under **Visible to**, choose *Everyone* or *Only specific organisations*.
5. Leave **Show in the portal** on and click **Save**.

## Order and subpages

- Drag tiles in the preview to change the order.
- Double-click a subpage tile, or click **Open**, to set up that page. Use the breadcrumb at the top to go back.
- On a subpage you set the title and a **Text below the title**.
- If you delete a subpage, the tiles on it are deleted too. The services, forms and knowledge articles themselves remain.

## Formatting text

In a **Text** tile (and in an Announcement or Contact widget) you format text as in an action: bold, italic, underline, lists and links. You paste or drag an image into the text and choose **In the text**. A text tile does not need a title.

## A separate design for an organisation or group

Besides the default layout, a layout can be live for specific organisations or person groups, with its own tiles and its own header:

1. Open the layout (not the default layout) and click next to the tiles.
2. Tick **Live for specific organisations or groups** and choose the **Organisations** and/or **Person groups**.
3. If someone matches more than one design, the design with the lowest number under **Order** applies.
4. Click **Save**. Those requesters now see this design; everyone else sees the default layout.

## Why don't I see a tile in the portal?

A tile the portal does not show is half transparent in the designer, with a label:

- **Not visible** – *Show in the portal* is off.
- **Choose a target** – no service, form or knowledge article has been chosen yet, or the target no longer exists.
- **Target is switched off** – the service, form or knowledge article is not active.
- **No address** – a shortcut without an address.
- **Feature is switched off** – for example My items or Knowledge library while Asset management or the Knowledge system is switched off, or knowledge articles are switched off in the portal settings.

An announcement only appears in the portal between the dates under *Show from* and *Show until*.

For a service tile, the visibility of the service itself also applies. If the service is only open to specific organisations, others don't see the tile.

## Tips

- You set the logo, colour and login screen photo under *Look & feel (branding)*. The designer has a link to it.
- Keep the home page short. Group many services on subpages.

## See also

- [Create services and forms in the self-service portal](/self-service-portal/services-and-forms)
- [Set up branding: logo, colour and login screen](/getting-started/branding)
- [Switch on and set up the self-service portal](/self-service-portal/set-up)
- [Create and publish knowledge articles in the self-service portal](/knowledge-base/knowledge-articles)
