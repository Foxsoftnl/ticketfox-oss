---
title: "Post news items"
description: "Show an announcement, such as planned maintenance or a new way of working, as a news item on the operators' home page and in the self-service portal, optionally only for a set period."
source: "KI 000041, kennis-aanvulling-ki-000041-nieuws-doelgroep, kennis-aanvulling-ki-000041-nieuws-portaal"
---

# Post news items

A news item is a knowledge article with the *Show as news item* box ticked. Operators see it in the *Latest news* widget on their home page, and if you publish it, requesters see it in the self-service portal too. Use news items for announcements that should stay visible for a while, such as planned maintenance, a new way of working or changed opening hours.

## Before you start

- You need the *Knowledge articles* permission with Create and Write.
- The *Knowledge base (knowledge articles and news)* feature must be switched on.
- Like every knowledge article, a news item lives in a folder. If you like, create a separate folder, for example "News".

## Step by step

1. Create a news item via **Main menu → New ▸ Knowledge ▸ News item**. You can also use **+ News item** below the *Latest news* widget on your home page, or **Main menu → Modules → Knowledge base → News item**. The *Show as news item* box is then already ticked.
2. On the **General** tab, fill in the **Title** and the **Parent folder** (both required). Put a short summary in **Description** and the full text in **Content**. The description appears as a preview in the news lists.
3. On the **News** tab, optionally choose the period under **Show from** and **up to and including**. If you leave the dates empty, the item stays visible indefinitely.
4. If requesters should see the item too, choose *Available in the self-service portal* on the **Publish** tab.
5. On the **Information** tab, check that the **Status** is not *Draft*.
6. Click **Save** or press **Ctrl+S**.

To turn an existing knowledge article into a news item, tick **Show as news item** on the **News** tab. That tab then shows a dot after its name.

## Where the item appears

- **Operators' home page** – in the *Latest news* widget, newest items first. Items with the status *Draft* or *Obsolete* are not included, so you can prepare an item at your own pace. A click opens the item with just the title and the content. *Edit* takes you to the knowledge article.
- **Portal home page** – the *News* section with the three newest items and the *All news* link.
- **Portal news page** – via *All news*, with all current items.

Each item shows a date: the start date of the period, or otherwise the date the item was created. In the portal, news items are not listed among the knowledge articles in the folders, but requesters can find them via the search field.

## News in the portal menu and in the grid

- In the portal settings (Main menu (TicketFox logo) → **Settings** → **Module settings → Self-service portal → General**, block *What the requester sees*) you use **Show news in the menu** to decide whether News appears in the portal menu. This option only appears if *Show knowledge articles and news* is on.
- The *News* section with the three newest items is on the home page in the classic layout. If you use the **Grid** layout in the SSP designer, you put news on the home page with the **News** widget. There you choose the *Number of rows* (1 to 10).
- The portal news page shows at most the 30 most recently updated items.

## Conditions for the portal

A news item is only visible in the portal if:

- the period is running (or empty);
- it is set to *Available*, or the availability period on the Publish tab is running;
- the status is not *Draft* or *Obsolete*, and it is not archived;
- *Show knowledge articles and news* is on in the portal settings (*Settings → Module settings → Self-service portal → General*).

## News for a target group

A news item is a knowledge article. If you only want to show it to certain customers or departments in the self-service portal, choose **Specific** under **Available to** on the **Publish** tab, and then the organisations, sites and/or person groups.

Only those people see the item in the portal, on the home page and under **News**. On the workspace home page, operators always see the news.

## View all news items

Open **Main menu → Overview ▸ Knowledge ▸ News items**, or switch on the **News only** filter in the knowledge base. You then also see items whose period has ended. You can archive an item that is no longer needed via **More → Archive**.

## News item or major incident?

For an outage that is happening right now, a *major incident* is the better choice. It appears in the portal among the published outages, if *Show published outages* is switched on in the portal settings. Requesters then register with *This affects me*. A news item is meant for advance announcements or general notices.

## Tips

- Give planned maintenance a period that ends after the maintenance. The item then disappears by itself.
- Keep the description short. The news lists only show the beginning of it.

## Common problems

- **The item is not in the portal.** Cause: it is set to Not available, the status is Draft, or the period hasn't started yet or has already ended. Solution: check the Publish, News and Information tabs.
- **The item is not in the Latest news widget.** Cause: the status is Draft or Obsolete, the period isn't running, the item is archived, or the widget is not on your home page. Solution: check the dates on the News tab and add the widget to your home page if needed.

## See also

- [Create knowledge articles and publish them in the self-service portal](/knowledge-base/knowledge-articles)
- [Switch on and set up the self-service portal](/self-service-portal/set-up)
- [Lay out the portal home page (SSP designer)](/self-service-portal/portal-designer)
- [Updates and planned maintenance](/administration/updates-and-maintenance)
