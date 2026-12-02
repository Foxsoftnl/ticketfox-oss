---
title: "Setting up the mobile app for the whole environment"
description: "As an administrator you decide whether TicketFox Mobile is on and what operators may do in the app: create tickets, swipe, view, scan, edit and create assets, and how devices are secured."
source: "mobiel-instellingen-omgeving"
---

# Setting up the mobile app for the whole environment

TicketFox Mobile uses the same permissions as the desktop workspace. What an operator can't do on the computer, they can't do in the app either. On top of that, as an administrator you decide what the app itself allows. For example, you can turn scanning on but leave creating assets to the computer.

## Before you start

- For the app settings you need the **Mobile app (TicketFox Mobile settings)** permission (part of Management) with write access.
- To turn the app on or off completely you need the **Features on/off** permission.
- For push notifications for the whole environment you need the **General settings (general, country and language, lookup lists, default views, task notifications, service windows)** permission.

## Turning the app on or off

1. Go to the main menu (TicketFox logo) → **Settings** → **Functional settings → Features (on/off)**.
2. Turn **Mobile app (TicketFox Mobile for phone and tablet, push notifications)** on or off. It is on by default.
3. Click **Save**.

If the feature is off, TicketFox opens the regular desktop workspace on a phone, no more push notifications are sent and the Mobile app page disappears from the settings.

## What the app allows

Go to the main menu → **Settings** → **Functional settings → Mobile app**. You can also type *mobile* in the settings search field.

| Setting | Default | What it does |
| --- | --- | --- |
| Open the mobile app automatically on a phone | On | An operator who opens TicketFox on a phone goes straight to the app. Off: the desktop workspace opens on the phone. |
| Create tickets in the app | On | The **Add new** button in the bottom bar. The *Create* permission on first-line or second-line tickets is also needed. |
| Swipe in the list to pick up or resolve | On | In the Tickets list, swipe a ticket to the right to pick it up, or to the left to resolve it. |
| View assets in the app | On | The **Assets** button in the bottom bar and assets in the search results. Only if asset management is also on. |
| Scan with the camera (QR label or barcode) | On | The scan button on Assets and in the Object field of a new ticket. |
| Edit assets in the app (operational, assign) | On | Switching the operational status and assigning or unlinking persons. |
| Create assets in the app | Off | Creating a new asset from the app, with the fields of the chosen asset type. |

You only see the asset settings if *View assets in the app* is on.

## Devices and PIN

In the **Devices** block you decide how phones and tablets are secured:

- **Ask whether it is a personal or shared device** – on by default. After signing in, the operator chooses *My own device* or *Shared device*.
- **Personal device: stay logged in and unlock with a 6-digit PIN** – on by default. Off: on a personal device the operator stays signed in without a PIN.
- **Personal device: always ask for the PIN when opening the app** – on by default.
- **Personal device: lock after (minutes not used)** – default 15, from 1 to 1440.
- **Shared device: log out after (minutes not used)** – default 30, from 5 to 1440.

Click **Save**. The settings apply immediately to all operators.

## Push notifications for the whole environment

Push notifications have their own setting, under **Functional settings → Task notifications**: **Push notifications on phone and tablet (TicketFox Mobile)**, on by default. See [Mobile app: push notifications and notifications](/mobile/push-notifications).

## Permissions in the app

There is no separate permission for using the app. What an operator can do in the app follows from their permission groups:

- **First-line tickets** and **Second-line tickets** – which tickets they see, edit and create.
- **Escalate / de-escalate tickets** – switching the line in the Handling screen.
- **Send email from a ticket** – the mail button on a ticket. See [Sending email from a ticket](/email/send-from-ticket).
- **Assets** and **Asset type: …** – which assets they see, edit and create.
- **Persons** – assigning persons to an asset.

## Common problems

- **An operator is missing the Add new button** – *Create tickets in the app* is off, or they are not allowed to create tickets.
- **An operator is missing the Assets button** – asset management or *View assets in the app* is off, or they have no read permission on assets.
- **Swiping does nothing** – *Swipe in the list to pick up or resolve* is off.

## See also

- [Turning features (modules) on or off](/getting-started/modules)
- [Permission groups: deciding who can do what](/people/permission-groups)
- [Mobile app: personal or shared device and the PIN](/mobile/pin-and-shared-devices)
- [Mobile app: finding, scanning and creating assets](/mobile/assets-and-scanning)
