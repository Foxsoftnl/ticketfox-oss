---
title: "Notifications: the bell and browser notifications"
description: "Operators get a notification in the bell at the top right when something happens with their tickets, and optionally a browser notification too. This is how you set who gets a notification when."
source: "KI 000032, algemeen-aanvulling-ki-000032-notificaties, mobiel-aanvulling-ki-000032-notificaties"
---

# Notifications: the bell and browser notifications

The bell at the top right of TicketFox shows what has changed for you: a ticket assigned to you, a reply on your ticket or a colleague tagging you. The red number is the number of unread notifications. If you also want to see them when TicketFox is not in the foreground, turn on browser notifications. The administrator sets the default; each operator can deviate from it.

## For the whole environment

You need the **General settings** permission.

1. Go to the main menu (TicketFox logo) → **Settings** → **Functional settings → Task notifications**.
2. In the **Notifications** block, choose:
    - **Use notifications** – on by default. If this is off, TicketFox no longer creates new notifications.
    - **Operators may turn on browser notifications** – on by default. If you turn this off, the *Browser notifications* tick box at the bottom of the bell disappears and nobody gets browser notifications any more. If you turn it back on later, each operator's own earlier choice applies again.
3. In the **Default for new operators** block, choose which notifications are on:
    - **Ticket assigned to me** – on by default. This also applies when your name is removed from a ticket.
    - **My ticket updated by someone else** – on by default.
    - **New ticket in one of my operator groups** – off by default. Only if the ticket doesn't have an operator yet.
    - **Someone tags me (@name)** – on by default.
4. Save.

This is the default. Operators who have already changed their own choice keep it.

## Per operator

1. Click the **bell** at the top right.
2. Click **Settings** at the bottom.
3. Under **Send me a notification when…** tick what you want to receive.
4. **Back to notifications** takes you back to the list.

## Browser notifications

1. Tick **Browser notifications** at the bottom of the bell. If you don't see this tick box, the administrator has turned off browser notifications for the environment.
2. The browser asks whether TicketFox may show notifications. Choose *Allow*.

You get a browser notification when TicketFox is in the background or the window doesn't have focus. If you click it, TicketFox opens and the notification counts as read.

## Push notifications on phone and tablet

With TicketFox Mobile, operators also get the same notifications as push notifications on their phone or tablet. For the whole environment you turn this on or off with **Push notifications on phone and tablet (TicketFox Mobile)** in the **Notifications** block under **Functional settings → Task notifications**. It is on by default. Each operator then turns on push notifications themselves in the app, under **More**; by default only during their shift on the planner. Which events trigger a push notification follows the choices under **Send me a notification when…**. See [Mobile app: push notifications and notifications](/mobile/push-notifications).

## Working with the bell

- At the top you choose **All** or **Unread**.
- Click a notification to open the ticket. It then counts as read.
- **Empty everything** clears the list. Click again to confirm.
- If a ticket is already open in a tab, you also see there that it was changed elsewhere.
- You don't get notifications about your own changes.

## Notifications for bookmarks

If you have put a star (bookmark) on a ticket, change or problem, you get a notification when someone else changes that card or adds an action to it. This is on by default for every operator; there is no environment setting for it. You turn it off yourself: click the bell → **Settings** and clear the tick box *someone updates a card I bookmarked*. See [Bookmarks: following tickets, changes and problems](/getting-started/bookmarks).

## More in the bell

- At the top you see the number of unread notifications. **Mark all read** marks them all as read in one go, without clearing them.
- The **Clear notification** button on a notification removes only that one.
- Notifications can also be about a change, activity or problem. Click one to open that card.

## Common problems

- **I don't get browser notifications** – The browser or operating system is blocking them. Allow notifications for TicketFox in the browser's site settings and check the notification settings or Do Not Disturb / Focus mode in Windows or macOS.
- **The Browser notifications tick box keeps clearing itself** – The browser refused permission. Allow notifications for the site and try again.
- **No notifications arrive at all** – Check whether *Use notifications* is on and whether the right options are ticked under *Send me a notification when…*.

## See also

- [Operator groups and automatic assignment](/people/operator-groups)
- [Finding your way in TicketFox: main menu, sidebar and tabs](/getting-started/navigating)
- [Your own account: password, two-step verification, passkey and display](/getting-started/your-account)
