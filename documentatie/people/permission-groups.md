---
title: "Permission groups: deciding who can do what"
description: "With permission groups you decide per section what operators can read, write, create, archive and delete. You link them to operator groups or directly to an operator."
source: "KI 000036, aanvulling-ki-000036-rechtengroepen"
---

# Permission groups: deciding who can do what

A permission group is a set of permissions with a recognisable name, such as *Service desk*, *Change management* or *Read only*. You never give permissions to individual operators, but always through a permission group. That keeps things clear: when you change a permission group, the change applies to everyone who has it.

## Before you start

- You need the permission *Create* or *Write* on **Permission groups** (section Administration). SaaS Admins always have it.
- Think about which roles you have beforehand. A handful of permission groups per role works better than one group per person.

## Step by step

1. Go to main menu → **New ▸ Management → Permission group**. You find the overview under **Modules → Supporting files → Permission groups**.
2. Give the group a **Name**. It must be unique.
3. In the matrix, tick per section the actions this group is allowed to do.
4. Click **Save**.
5. Link the permission group on the **Operator groups** tab with the **Link** button. All members of those operator groups get the permissions. Only for exceptions do you link an individual operator on the **Operators (directly)** tab.

## The actions

- **Read** – see and open the section.
- **Write** – change existing cards.
- **Create** – make new cards.
- **Archive** – archive cards and bring them back.
- **Delete** – delete cards permanently.

Not every section has all five actions. For example, *Closing tickets* and [Send email from a ticket](/email/send-from-ticket) only have Write, and the audit log only Read.

## The sections

- **Ticket management** – first-line and second-line tickets separately, escalating and de-escalating, closing, sending email, standard solutions and the ticket management settings.
- **Problem management**, **Change management** – the cards, change activities, the change coordinator role (approving or rejecting phases) and the settings.
- **Asset management** – *Assets* applies to all asset types. Below it there is a separate row per asset type (*Asset type: …*). That way you can, for example, give telephony administrators write permissions only on the type Mobile phone.
- **Tasks**, **Contract management** – see below.
- **Knowledge base**, **Planner** – knowledge articles, folders, planner, rosters and appointments.
- **Reports** – Read is viewing, Create is saving your own reports, Write is managing shared reports.
- **Relations** – organisations, sites, persons and suppliers.
- **Administration** – operators, operator passwords, operator groups, permission groups, automations, audit log, mail import and the services and forms of the self-service portal, plus the settings per section (see below).

## Tasks and contract management

| Permission | Section | What it controls |
| --- | --- | --- |
| Tasks (operational activities) | Tasks | Viewing, creating, updating and completing, archiving and deleting tasks. |
| Task series (recurring tasks) | Tasks | Viewing, creating, changing, activating and archiving series. With *Create* you can also make a series from a task (Make recurring). |
| Task settings | Tasks | Planning ahead, completing, time spent, numbering and the lookup lists Task type and Task status. |
| Contracts | Contract management | Viewing, creating, changing, renewing, archiving and deleting contracts, and managing attachments and objects. |
| Agreements (draft, send, register on paper) | Contract management | Drafting, sending and registering agreements. |
| Contract management settings | Contract management | The default for the reminder ticket (days in advance, line, operator group), and the templates and rules for agreements. |

A SaaS Admin always has these permissions. Tick them for other permission groups if that group is going to work with them.

## Settings per section

The environment settings have a separate permission per section, with Read and Write. That way someone can, for example, change the branding without having access to the login settings.

| Permission | What it covers |
| --- | --- |
| General settings | General, country and language, lookup lists, default views, task notifications and service windows. |
| Branding | Look & feel, logo and login screen photos. |
| Login and security | Login settings, password policy and single sign-on. |
| Email settings | Outgoing mail, sender and allowed domains. |
| Features on/off | Turning modules on and off. |
| Privacy and data | Responsible data use and the data storage dashboard. |
| Export / import configuration | Transferring configuration to or from another environment. |
| Export environment | Exporting the complete environment with all data, to move to another server. |
| Mobile app | TicketFox Mobile settings. |
| Person settings | Settings for persons and the requester block. |
| Self-service portal: settings | General settings and search terms of the portal. |
| Self-service portal: SSP designer | The portal home page and tiles. |
| Mail import: spam prevention | The Spam prevention tab of the mailboxes. |

If a feature is turned off (Settings → Features (on/off)), its permissions disappear from the matrix. They are kept, though, and come back when you turn the feature on again.

## How permissions add up

- An operator gets the permissions of all permission groups linked to them via their operator groups or directly. These add up; you can't take a permission away through another group.
- On the operator card, the **Permissions** tab shows the total. The **Permission groups via operator groups** tab shows where they come from.
- An archived permission group no longer counts.

## Administrators: SaaS Admin

- The permission group **SaaS Admin** is the administrator role of your environment. A SaaS Admin always has **all** permissions, on all sections and modules. That way you can never lock yourself out.
- These permissions are fixed. The SaaS Admin matrix shows *All permissions (fixed)* and the checkboxes can't be changed. Only features that are turned off also drop out for a SaaS Admin.
- SaaS Admin can't be renamed or archived, and there must always be at least one active SaaS Admin.
- Only a SaaS Admin can change the password of another SaaS Admin.

## Tips

- Give at least two people the SaaS Admin role, so you don't get stuck when someone is away.
- Work with basic groups plus additions, for example *Basic operator* for everyone and *Change coordinator* for a few people.
- Test a new set-up on a test operator or in the acceptance environment first.

## Common problems

- **An operator is missing a menu item or button** – the permission is missing. On the operator card's **Permissions** tab, check which action is not there.
- **An operator can't see tickets of one line** – first-line and second-line tickets are separate permissions. Turn on both if needed.
- **"The SaaS Admin permission group cannot be renamed."** – the administrator role depends on this name. Create a new group if you want a different name.

## See also

- [Operator groups and automatic assignment](/people/operator-groups)
- [Adding and inviting a new operator](/people/add-operator)
- [Turning features (modules) on or off](/getting-started/modules)
- [Creating and exporting reports](/reports/reports)
