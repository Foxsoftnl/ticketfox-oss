---
title: "Link objects to problems, change activities and knowledge articles"
description: "Link assets (objects) to a problem, a change activity or a knowledge article, and see on the asset card what is linked to an asset."
source: "KI 000072"
---

# Link objects to problems, change activities and knowledge articles

A problem can affect several servers, a change activity is often about a few devices, and a knowledge article can be about exactly one type of printer. That's why you can link one or more **objects** (assets) to problems, change activities and knowledge articles. The asset card then shows everything linked to the asset.

## Before you start

- The *Asset management* feature is switched on.
- You have write permission on the problem, change activity or knowledge article you are linking to.

## Where do you link?

| Card | Where |
| --- | --- |
| Problem | **Links → Objects** tab |
| Change activity | **Objects** block on the activity card |
| Knowledge article | **Objects** block on the knowledge article |

On a ticket and a change you still choose the object in the **Object** field.

## Step by step

1. Open the problem, change activity or knowledge article. Save a new card first.
2. Go to **Objects** and click **Link object**.
3. Search for one or more assets, for example by asset ID or name, and add them.
4. Confirm the link. The assets appear in the list with number, type and description.

Click the number to open the asset card. Use *Unlink* at the end of the row to remove the link again. Linking and unlinking are recorded in the card's history, for example *Object linked: LT-0042*.

## On the asset card

The **History** block of the asset card shows the linked cards:

- **Current events** – open problems, open change activities and knowledge articles with the status *In use*.
- **Past events** – closed problems, completed activities and knowledge articles that are no longer in use.

Click a row to open the card. This way, when an asset has an outage, you see straight away whether a problem is already being handled, which maintenance is planned and which knowledge articles apply.

## Common problems

- **You don't see an Objects block** – the card hasn't been saved yet, or the Asset management feature is off.
- **You can't link** – you only have read permission on the card.
- **An archived knowledge article or problem doesn't appear on the asset card** – archived cards are not shown there.

## See also

- [Create, assign and link assets](/assets/create-and-link)
- [Set asset status automatically based on outages](/assets/automatic-status)
- [Create knowledge articles and publish them in the self-service portal](/knowledge-base/knowledge-articles)
