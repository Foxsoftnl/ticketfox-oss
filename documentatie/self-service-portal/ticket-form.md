---
title: "Customise the portal's ticket form (Create ticket)"
description: "Decide which questions a requester gets with Create ticket: you set category, ticket type, object, call-back number and attachments in the form itself."
source: "portaal-meldingsformulier-melding-maken"
---

# Customise the portal's ticket form (Create ticket)

When a requester clicks **Create a ticket** in the self-service portal (the tile or the buttons in the portal), a form opens. There is no fixed ticket form: it is an ordinary form in the form builder, which you change just like any other form. That way you decide which questions it has, what is required and which operator group gets the ticket.

## Before you start

- For the form you need the **Self-service portal: services and forms** permission (write).
- To put a different form behind Create ticket, you need the **Self-service portal: settings (general, search terms)** permission.

## Where to find it

Every environment starts with the service **Create ticket** with the form **Create ticket** under it. Open it via Main menu (TicketFox logo) → **Modules → Self-service portal → Services and forms** → service *Create ticket* → under **Forms** the form *Create ticket*.

The default form contains *Brief description* (required), *Description*, *Category*, *Which object is it about?* (if Asset management is switched on) and *Attachments*.

## Step by step: changing the questions

1. Open the *Create ticket* form.
2. Add questions from the palette on the left. The **Ticket** group has the fields that go directly onto the ticket (see below).
3. Click a question in the preview to set the text, **Explanation below the question** and **Required**. **Delete** removes a question.
4. On the right, under **Fills in on the card**, optionally choose a fixed type, category or operator group.
5. Click **Save**. Requesters see the new form straight away.

## Fields in the Ticket group

| Field | What it does |
| --- | --- |
| Category | The requester chooses a category and optionally a subcategory. The choice goes onto the ticket and takes precedence over the category the form fills in itself. If the category has a default operator group, the ticket goes there. |
| Ticket type | The requester chooses the ticket type, for example Incident or Question. Takes precedence over the form's fixed type. |
| Phone number | The number to call the requester back on. The phone number from their person card is already filled in. If they enter a different number, it goes onto the ticket and is also updated on their person card. |

The object is chosen with the **My item** question (group *Smart*) with *Use answer as: Object of the card*. Attachments are added with the **Attachment** question. To make something required, tick **Required** on that question.

## A different form behind Create ticket

If you want to use a different form, for example a separate form per customer or a form that creates a second-line ticket directly:

1. Create the form in a service of your choice. It must create a first-line or second-line ticket and be active.
2. Go to Main menu (TicketFox logo) → **Settings** → **Module settings → Self-service portal → General**, block **New tickets from the portal**.
3. Under **Form behind "Create ticket"**, choose the form and save.

If you leave this field on *— Default: form "Create ticket" —*, the portal uses the form your environment started with. If there is no active form (any more), or the requester may not see the form because of *Available to*, they end up on the services overview.

## Which operator group gets the ticket?

1. The operator group the form fills in (*Fills in on the card*).
2. Otherwise the default operator group of the chosen category.
3. Otherwise the **Operator group** from the portal settings.
4. Otherwise the first operator group with the first-line (or second-line) tickets task.

The **Entry type** comes from the portal settings, *Self-service portal* by default. The original request is also attached as a PDF at the bottom of the request.

## Common problems

- **Create ticket opens the services overview** – the form behind Create ticket is not active, has been deleted, or is not available to this requester. Check the form and the *Form behind "Create ticket"* setting.
- **The form is not in the dropdown list in the settings** – only active forms that create a ticket are listed. A form that creates a change or links to a website can't be used.
- **I can't find a setting "Requester chooses a category"** – you don't set that in the portal settings but in the form. Add the *Category*, *Ticket type* or *Phone number* field to the form.

## See also

- [Create services and forms in the self-service portal](/self-service-portal/services-and-forms)
- [Switch on and set up the self-service portal](/self-service-portal/set-up)
- [Set up categories and the default operator group](/tickets/categories)
