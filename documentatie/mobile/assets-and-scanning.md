---
title: "Mobile app: finding, scanning and creating assets"
description: "Look up an asset on site or scan its label with the camera, update its status and assignments, and (if enabled) create a new asset."
source: "mobiel-assets-en-scannen"
---

# Mobile app: finding, scanning and creating assets

When you are standing next to a laptop, printer or phone, you want to know straight away which asset it is, who it is assigned to and which tickets are open for it. In TicketFox Mobile you look up an asset or scan its label with your phone's camera. From the asset you can create a ticket right away.

## Before you start

- Asset management must be turned on, and *View assets in the app* must be on under Settings → Functional settings → Mobile app.
- You need read permission on **Assets** or on the relevant **Asset type**. To edit or create assets you also need write or create permission.
- The administrator turns scanning, editing and creating on separately. Creating assets in the app is off by default.

## Looking up an asset

1. Tap **Assets** in the bottom bar. Without a search term you see the most recently modified assets.
2. Type in the **Asset ID, name or serial number** field. The list updates as you type.
3. Tap an asset to open it. An asset that is not operational has the label *Not operational*.

## Scanning

1. Tap the scan icon in the search field. The camera opens.
2. Allow TicketFox to use the camera if your phone asks.
3. Point the camera at the QR label or barcode of the asset. If it is dark, turn on the **Torch** (if your phone supports it).
4. With one match the asset opens straight away. With more matches you see *Multiple assets found. Choose the right one:*. Tap the right one or choose **Scan again**.

The scanner recognises a QR code with the link to the asset in TicketFox, the asset ID (dashes and spaces don't matter) and the serial number. If scanning doesn't work, tap **Type code**, type the asset ID, serial number or name and tap **Search**. **Use camera** takes you back to the camera.

You can also scan in the **Object** field when you create a new ticket. The scanned asset then becomes the object of the ticket.

## Viewing and updating the asset

- **General** – asset ID, summary and status. Use the switch to set the asset to operational or not operational. **Create ticket** creates a ticket with this asset as the object.
- **Assignments** – who or what the asset is assigned to. **Assign person** links a person; the cross removes an assignment.
- **Current events** – the number is shown after it. These are the tickets open for this asset. Tap one to open it.
- Below that are the blocks of the asset type and the **Notes**.

You only see the status switch if *Track status of assets (operational / not operational)* is on (Settings → Module settings → Asset management → General). You can only change it if *Edit assets in the app (operational, assign)* is on and you have write permission on this asset type.

## Creating an asset

1. On **Assets**, tap the plus sign at the top right. If you don't see it, *Create assets in the app* is off.
2. Choose the asset type. You only see asset types you are allowed to create.
3. Fill in the **Asset ID**. If the asset type numbers automatically, you can leave it empty.
4. Fill in the fields of the template. Required fields must be filled in.
5. Tap **Save** at the top right. The new asset opens.

You fill in table blocks of the template and links afterwards on the desktop workspace.

## Common problems

- **"No access to the camera. Allow the camera for this site, or type the code."** – the camera was blocked. Allow the camera for TicketFox in your phone or browser settings.
- **"No asset found for "…"."** – the code doesn't belong to an asset you are allowed to see. Check the label or search by name.
- **"You do not have permission for assets."** – you don't have read permission on assets.
- **The status switch is greyed out** – you are not allowed to edit this asset, the asset is archived, or *Edit assets in the app (operational, assign)* is off.

## See also

- [Creating, assigning and linking assets](/assets/create-and-link)
- [Setting up asset types (templates) in the template designer](/assets/asset-types)
- [Setting asset status automatically based on outages](/assets/automatic-status)
- [Mobile app: creating a ticket](/mobile/create-ticket)
