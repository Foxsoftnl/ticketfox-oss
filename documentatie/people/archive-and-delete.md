---
title: "Archiving, unarchiving or deleting cards"
description: "Archive persons, organisations, sites, locations, suppliers and person groups you no longer use, with a reason; bring them back later, or delete them permanently if they are no longer used anywhere."
source: "relaties-archiveren-en-verwijderen"
---

# Archiving, unarchiving or deleting cards

If a person no longer works for you, a site has closed or you no longer work with a supplier, you **archive** the card. An archived card is no longer offered anywhere, but everything that refers to it stays correct: old tickets keep their requester, for example. **Deleting** is permanent and is only possible if the card is not used anywhere. That is why archiving is almost always the best choice.

This applies to persons, person groups, organisations, sites, locations (rooms), suppliers and supplier contacts.

## Before you start

- Archiving and unarchiving: the permission **Archive**. Deleting permanently: the permission **Delete**. You set both in the permission group, section Relations:
    - *Persons* – also for person groups;
    - *Organisations*;
    - *Sites* – also for locations (rooms);
    - *Suppliers* – also for supplier contacts.
- When archiving, TicketFox asks for a reason from the list **Archive reason** (see below). If that list is empty, no reason is asked.

## Archiving a card

1. Open the card.
2. Click **More** at the top right and choose **Archive**.
3. In the window, choose a reason under **Reason for archiving**, for example *Out of service*.
4. Click **Archive**.

The card now shows the label **Archived** at the top, followed by the reason. The fields are grey and read-only, and there is no Save button any more. If you still want to change something, unarchive the card first.

## What happens after archiving

- The card no longer appears in choice lists, for example when choosing a requester, organisation or supplier on a ticket.
- The card disappears from the default overview and from the tabs on other cards, such as *Persons* on an organisation.
- Tickets, assets and other cards that refer to the archived card stay unchanged.
- An archived **person** can no longer log in to the self-service portal, and you can no longer send them email from the card.
- An archived **person group** no longer counts towards what someone sees in the self-service portal.
- If you archive an organisation, its persons and sites stay active. Archive those separately if needed.
- With the GDPR settings you can have archived persons anonymised after a set period. See [GDPR: anonymising and setting retention periods](/administration/gdpr).

## Finding archived cards

1. Open the overview, for example main menu → **Overview ▸ Relations** → *Persons*.
2. Click **FILTER** at the top, next to the title.
3. Under **Archived cards**, choose *Archived only* or *Active and archived*. The default is *Active only*.

## Unarchiving

Open the archived card, click **More** and choose **Unarchive**. The card is active and editable again straight away. The archive reason is cleared.

## Deleting permanently

1. Open the card, click **More** and choose **Delete**.
2. Read the question in the window and click **Delete**. This cannot be undone.

If the card is still used somewhere, TicketFox doesn't delete it. You then see, for example: *"Person cannot be deleted. This card is still used in: tickets (12), assets (1)."* In that case, archive the card. Things that only belong to the card itself are deleted along with it, such as membership of a person group. An asset assigned to the card also counts as use.

If you delete a **site**, its locations (rooms) are deleted too; if you delete a **supplier**, its contacts are deleted too. The window in which you confirm the deletion tells you this in advance, for example *Also 2 locations of this card will be deleted.* If one of those locations is still used (for example in an asset assignment), deleting is not possible and you see which location it is. In that case, archive the site, or remove that link first.

## Managing archive reasons

Go to main menu → **Settings** → **Functional settings → General lookup lists → Archive reason**. You need the permission *General settings* for this. By default the list contains: *No longer in use*, *Out of service*, *Left the organisation*, *Created twice*, *Sold or disposed of*, *Broken* and *Other*. Add your own reasons with **Add** and archive reasons you don't use. This list applies to all cards you archive, including assets.

## Common problems

- **You don't see Archive or Delete under More** – you are missing the permission Archive or Delete on this section.
- **The Archive button in the window stays greyed out** – choose a reason for archiving first.
- **"This card is archived and cannot be changed. Unarchive it first."** – the card is archived. Choose More → Unarchive, change the card and then archive it again if needed.
- **A person is not in the choice list on a ticket** – check in the overview with the filter *Active and archived* whether the person is archived.

## See also

- [Creating persons, organisations and sites](/people/people-organisations-sites)
- [GDPR: anonymising and setting retention periods](/administration/gdpr)
- [Permission groups: deciding who can do what](/people/permission-groups)
- [Setting up overviews: columns, preview and saved views](/getting-started/overviews)
