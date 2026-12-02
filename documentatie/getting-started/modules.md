---
title: "Turning features (modules) on or off"
description: "Turn off parts you do not use, such as changes, problems, knowledge base, assets or the self-service portal. They then disappear from everywhere in TicketFox, but the data is kept."
source: "KI 000014, aanvulling-ki-000014-functies, mobiel-aanvulling-ki-000014-functies"
---

# Turning features (modules) on or off

TicketFox consists of a number of parts (features or modules). Not every organisation uses all of them. You can turn off a feature you do not use. It then disappears completely: from menus, sidebar, search results, permissions and the self-service portal. That keeps TicketFox clear for operators and requesters.

Turning a feature off is not permanent. The data is kept and comes back as soon as you turn the feature on again.

## Before you start

- You need the permission *Features on/off* with write access.
- The change applies immediately to everyone in your environment, including operators who are logged in at that moment. So agree on it beforehand if people are already working with a feature.

## Step by step

1. Open the main menu (click the TicketFox logo) and choose **Settings**.
2. In the tree on the left, choose **Functional settings → Features (on/off)**. You can also type *features* in the search field *Search for a setting…*.
3. Turn the switches on or off (see the list below).
4. Click **Save** at the top right or press **Ctrl+S**.

## The features

The list contains these features. Most are on by default; new features, such as **Contract management** and **Tasks**, are off by default. That way nothing changes in your environment after an update until you turn them on yourself.

- **Change management** – changes, activities, the change calendar and change templates. If this is off, the portal forms used to request a change also disappear. On by default.
- **Problem management** – problems and known errors. On by default.
- **Knowledge base (knowledge articles and news)** – the knowledge base, news items, the knowledge suggestions on tickets, and the knowledge base and news in the portal. On by default.
- **Asset management** – assets, the template designer and the object field on tickets. In the portal, the requester's list of objects also disappears. On by default.
- **Contract management** – contracts with an end date, reminder tickets before the notice date, renewal, and agreements such as loans. Off by default. Off: no contracts in menus, sidebar and permissions, and no reminders or automatic renewals. See [Contract management: contracts, reminders and renewal](/contracts/contracts).
- **Tasks** – recurring work such as maintenance, updates and checks, one-off or on a fixed schedule. Off by default. Off: no tasks in menus, sidebar, home page, task board, planner, mobile app and permissions, and no tasks are created in advance. See [Tasks: working with operational activities](/planner/tasks).
- **Mobile app** – TicketFox Mobile for phone and tablet, with push notifications. On by default. See [TicketFox Mobile: installing the app on your phone or tablet and logging in](/mobile/install-and-log-in).
- **Self-service portal** – the portal for requesters, with services and forms, the SSP designer and the portal settings. On by default. If the portal is off, the login screen goes straight to the operator side. A link to the portal then also takes requesters to the operators' login screen.

**Tickets** and the **planner** are not in this list. They are always part of TicketFox and cannot be turned off.

## What happens when you turn a feature off

- The feature disappears from the main menu (New ▸ and Overview ▸), the Modules page, the sidebar, search, the home page and the settings tree.
- Permissions that belong to the feature no longer count. Even someone with all permissions does not see the feature.
- A direct link to a card or overview of that feature gives *Not found*.
- Tabs of the feature are not restored when someone logs in again.
- Buttons in someone's sidebar are hidden, not deleted. When you turn the feature on again, they are back.
- Existing data (changes, knowledge articles, assets and so on) is kept and comes back when you turn the feature on again.

## Common problems

- **An operator is missing a menu item or button.** Cause: the feature is off, or the operator does not have the permission. Solution: first check *Features (on/off)*, then the operator's permission groups.
- **Requesters do not see a knowledge base or news in the portal.** Cause: the Knowledge base feature is off, or *Show knowledge articles and news* is off in the portal settings. Solution: check both. You find the portal setting under *Settings → Module settings → Self-service portal → General*.
- **Requesters end up on the operators' login screen.** Cause: the Self-service portal feature is off. Solution: turn the feature on and save.

## See also

- [Checklist: setting up a new TicketFox environment](/getting-started/new-environment-checklist)
- [Turning on and setting up the self-service portal](/self-service-portal/set-up)
- [Permission groups: deciding who can do what](/people/permission-groups)
- [Finding your way in TicketFox: main menu, sidebar and tabs](/getting-started/navigating)
