---
title: "Create services and forms in the self-service portal"
description: "Services are the tiles in the self-service portal. For each service you create one or more forms that create a ticket or simple change when submitted, or link to another website."
source: "KI 000025, portaal-aanvulling-ki-000025-formulieren, relaties-aanvulling-ki-000025-zichtbaar-voor"
---

# Create services and forms in the self-service portal

Services and forms make common requests easy for requesters, such as "Request hardware" or "New employee". A **service** is the tile in the portal. Each service has one or more **forms** with their own questions. When a form is submitted, TicketFox creates a ticket or simple change, with the answers neatly in the request and the right category and operator group already filled in.

## Before you start

- You need the **Self-service portal: services and forms** permission.
- Make sure the categories, operator groups and any change templates already exist. You choose them in the form.

## Creating a service

1. Go to Main menu → **Modules → Self-service portal → Services and forms** and click **New service**, or open an existing service.
2. Fill in the fields:
    - **Name** (required) – for example "Request hardware".
    - **Description** – shown on the tile and at the top of the service.
    - **Icon** – the image on the tile.
    - **Search keywords** – extra words requesters can use to find the service, for example "laptop, mouse, headset, webcam".
    - **Show in portal** – tick *Active* to show the service.
    - **Visible to** – *Everyone* or *Specific* (see below).
3. Save. A new service appears straight away as a tile on the portal home page. In the portal designer you move it or remove it.

In the services overview, drag the tiles to change the order. A service you no longer use, you archive. You can find it again under *Archived services*.

## Who sees the service or form

In the **Visible to** block of a service, under **Who**, you choose:

- **Everyone** – every requester who can log in to the portal.
- **Specific** – fill in **Organisations** and/or **Person groups**. If you fill in both, the person must belong to one of the organisations *and* be in one of the person groups. An empty field does not limit anything.

A form has the same choice under **Available to**, with *Everyone who sees the service* or *Specific*. People who may not see the service or form can't find it through the portal search field either. You create person groups via Main menu → **New ▸ Relations** → *Person group*. See [Create and use person groups](/people/person-groups).

## Creating a form

1. On the service card, under **Forms**, click **New form**.
2. On the right, under **Form and result**, fill in the name and optionally an **Introduction**. Leave **Active (visible in the portal)** on.
3. Under **On submit, create**, choose what should happen:
    - **First-line ticket** or **Second-line ticket** – for incidents, questions and requests.
    - **Simple change** – for authorisations and real IT changes. Only available when Change management is switched on.
    - **Link to a website** – redirects; nothing is created.
4. Under **Fills in on the card**, choose the default values: type, category, subcategory, operator group and, for tickets, impact and urgency. For a change you also choose a change template and coordinator.
5. Add questions from the palette and save.

## Question types

- **Questions** – Text line, Open question, Dropdown list, Radio buttons, Tick box and Date.
- **Smart** – *My item* (choose from your own objects or all objects of the organisation, optionally limited to certain templates), *Colleague* (choose a colleague from the organisation or site) and *Attachment*. Attachments only work on forms that create a ticket.
- **Formatting** – Heading and Information text, to structure the form.

A form has at most 60 fields. Click a question in the preview to change it. For each question you set the text, **Explanation below the question** and **Required**. For dropdown lists and radio buttons, give at least one choice.

## Fields that go straight onto the ticket

The palette also has the **Ticket** group, with fields that go directly onto the ticket:

- **Category** – the requester chooses a category and optionally a subcategory. Their choice takes precedence over the category the form fills in.
- **Ticket type** – the requester chooses the ticket type. This also takes precedence over the form's fixed type.
- **Phone number** – the number to call back on. The number from the person card is already filled in; a new number goes onto the ticket and is also updated on the person card.

## Setting up My item and Colleague

- **My item** – under *Which objects can the requester choose from?* choose between *My objects (own and of the site)* and *All objects of the own organisation*. With *Only these templates* you limit the choice to certain types; nothing ticked means all. Objects of an asset type that is not shown in the portal are never included.
- **Colleague** – choose who the requester can pick: *Colleagues of the own organisation* (default), *Colleagues of the own site* or *Everyone*. The requester searches by name or employee number. If the chosen colleague has an employee number, the requester must type it in to confirm. That way the wrong person with the same name is not picked by accident.

## Duplicating a question

**Duplicate** (on the selected question) makes a copy, for example for a second dropdown list with almost the same choices. How to show a question only for a certain answer, or let the urgency depend on a choice, is explained in [Show questions only for a certain answer, and urgency or impact per choice](/self-service-portal/conditional-questions).

## What the operator gets

For a form that creates a ticket, the original request is also attached as a PDF at the bottom of the request, with all questions and answers and the names of the attachments.

## Archiving, restoring and deleting

An archived service disappears from the portal. In the overview you find it under *Archived services*. On the card you bring it back with **Unarchive**. You can also delete it from the card. The service and its forms are then gone for good; tickets and changes created with them remain.

## Use answer as

All answers are added to the request of the card as a list. With **Use answer as** you also put an answer in a fixed place:

- **Short description of the card** – with *Put the name of the form in front for a choice* this becomes, for example, "Request webcam: Logitech C920".
- **Text at the top of the request** – for a text line or open question.
- **Object of the card** – for My item.
- **Urgent (emergency change / highest urgency)** – for a tick box. When ticked, a ticket gets the highest urgency.

## Knowledge articles and approval

- **Knowledge articles ("maybe this already helps")** – link up to 10 knowledge articles that are public in the portal. The requester sees them with the form and may solve the problem themselves.
- **Manager approval first** – the card stays on "Awaiting approval" until the manager decides in the portal.

## Tips

- Keyboard shortcuts in the form builder: **Alt+↑** and **Alt+↓** move the selected question, **Delete** removes it.
- If you delete a service or form, the tickets and changes created with it remain.
- Check **Settings → Module settings → Self-service portal → Search terms** to see what requesters search for without results. Add those words as search keywords to the right service.

## See also

- [Manager approval for requests](/self-service-portal/manager-approval)
- [Lay out the portal home page (portal designer)](/self-service-portal/portal-designer)
- [Set up categories and the default operator group](/tickets/categories)
- [Create and publish knowledge articles in the self-service portal](/knowledge-base/knowledge-articles)
- [Switch on and set up the self-service portal](/self-service-portal/set-up)
