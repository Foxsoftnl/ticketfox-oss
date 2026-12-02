---
title: "Manager approval for requests"
description: "Only handle a request from the self-service portal after the requester's manager has approved it. The manager decides in the portal under Approvals."
source: "KI 000026, portaal-aanvulling-ki-000026-akkoord-wijzigingen"
---

# Manager approval for requests

Some requests you only want to pick up once a line manager agrees, for example extra permissions or buying hardware. If you switch on manager approval on a form, TicketFox does create the ticket or change straight away when the form is submitted, but it waits until the manager has decided in the portal.

## Before you start

- You need the **Self-service portal: services and forms** permission to change the form, and the **Persons** permission for the person cards.
- The manager has a person card with an email address and access to the self-service portal.

## Step by step

1. Open the form via Main menu → **Modules → Self-service portal → Services and forms** → the service → the form.
2. Tick **Manager approval first** and save.
3. Open the manager's person card. In the **Roles** block, tick **Is manager**, and make sure they have access under **Self-service portal**.
4. Open the employees' person cards. In the **More details** block, choose the right manager under **Manager**. In this field you can only choose persons with the *Is manager* role.

## Who approves

1. The requester's own **Manager**, if that person belongs to the same organisation and has an email address.
2. Otherwise a person with *Is manager* at the same site and in the same organisation, with an email address.
3. If no manager can be found, the request goes ahead directly. The card then says "No manager found to give approval; the request goes ahead directly."

A manager never gets an approval request from someone in another organisation.

## What happens after submitting

1. The card gets the status **Awaiting approval**. For tickets this status counts as on hold, so the duration does not run.
2. The manager receives an email "Approval requested: …" with the *View and decide* button.
3. In the portal, the manager opens **Approvals**. This lists the requests waiting for their approval. They choose **Approve** or **Reject**. A comment is required when rejecting.
4. After approval, a ticket continues with a normal status and the operator group sees it as work. A change moves on to the next phase.
5. After rejection, a ticket is closed and a change is rejected.

The decision and the comment are added to the card as an action, visible to the requester.

## Approval for a form that creates a change

If the form creates a simple change, the approval becomes an authorisation activity **Approval by line manager** in the request phase of the change, with the manager as the decision maker. The manager decides the same way in the portal under **Approvals**. After approval, the change continues as soon as nothing else is open; after rejection, the change is rejected.

## Other authorisations in Approvals

**Approvals** also lists authorisations of change activities where an operator has chosen a person as the decision maker. That way, for example, a budget holder without an operator account can give approval. How to create such an authorisation is part of Change management.

## Settings for managers

Under Main menu (TicketFox logo) → **Settings** → **Module settings → Self-service portal → General**, block **Managers**:

- **Requests from managers do not need extra approval** – on by default. The card then says "Requested by a manager: no additional approval needed."
- **Managers see the requests of their people** – on by default. A manager then also sees the requests of their employees and their site.

## Common problems

- **The request goes ahead without approval** – The requester has no manager, the manager belongs to another organisation or has no email address, or the requester is a manager themselves. Check the person cards.
- **The manager does not see Approvals** – They cannot log in to the portal. Tick Access on their person card and send a login link.
- **I can't choose the manager** – *Is manager* is still off on their card.

## See also

- [Create services and forms in the self-service portal](/self-service-portal/services-and-forms)
- [Give requesters access to the self-service portal](/self-service-portal/access-for-requesters)
- [Create persons, organisations and sites](/people/people-organisations-sites)
- [Switch on and set up the self-service portal](/self-service-portal/set-up)
