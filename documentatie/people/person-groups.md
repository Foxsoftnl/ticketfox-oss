---
title: "Creating and using person groups"
description: "Group persons together, independently of their organisation, and use that group to decide who sees a service, form or custom home page in the self-service portal."
source: "relaties-persoonsgroepen"
---

# Creating and using person groups

With a **person group** you bring together persons who don't necessarily belong to the same organisation, for example *Team leaders*, *Home workers* or *Users of the accounting package*. A person can be in several groups. In the self-service portal you use person groups to decide who gets to see a service, a form or a custom home page.

## Before you start

- Person groups fall under the permission **Persons** (permission group, section Relations). With *Create* you make a new group, with *Write* you change a group and link persons, and with *Archive* you archive a group.
- The persons you want to put in a group already exist. See [Creating persons, organisations and sites](/people/people-organisations-sites).

## Where to find it

- Create: main menu (TicketFox logo) → **New ▸ Relations** → *Person group*.
- Overview: main menu → **Overview ▸ Relations** → *Person groups*, or main menu → **Modules → Supporting files** → *Person groups*. You can also add the overview as a button to your sidebar.

## Step by step

1. Choose main menu → **New ▸ Relations** → *Person group*.
2. Fill in the **Name** (required and unique) and optionally a **Description**, so colleagues know what the group is for.
3. Click **Save**.
4. Open the **Persons** tab and click **Link**. Search for the persons, tick them and click **Link**. You can add several persons at once.

It also works the other way round: open a person card, go to the **Person groups** tab and click **Link**. You remove someone from a group with the *Unlink* icon at the end of the row, on the group or on the person.

## Using person groups in the self-service portal

- **Service** – in the **Visible to** block, choose *Specific* under **Who** and fill in **Person groups**. Only members of those groups see the service.
- **Form** – under **Available to** it works the same way. Choose *Everyone who sees the service* or *Specific*.
- **Custom home page** – in the SSP designer, tick **Live for specific organisations or groups** for a design and choose the **Person groups**.

If you fill in both **Organisations** and **Person groups**, the person must belong to one of the organisations *and* be in one of the person groups. If you leave one of the two empty, that field doesn't restrict anything.

## Tips

- The overview shows the number of persons per group. Archived persons don't count.
- Archive a group you no longer use. An archived group no longer counts towards what someone sees in the portal and no longer appears in the choice lists.

## Common problems

- **"The name has already been taken."** – a person group with this name already exists, possibly archived. Search the overview with the filter *Active and archived*.
- **A requester doesn't see a service** – check whether the person is in the group (Person groups tab on the person card) and, if organisations have been filled in, whether they also belong to one of the chosen organisations.
- **You don't see a Link button** – you are missing the permission *Write* on Persons.

## See also

- [Creating persons, organisations and sites](/people/people-organisations-sites)
- [Creating services and forms in the self-service portal](/self-service-portal/services-and-forms)
- [Setting up the portal home page (SSP designer)](/self-service-portal/portal-designer)
- [Archiving, unarchiving or deleting cards](/people/archive-and-delete)
