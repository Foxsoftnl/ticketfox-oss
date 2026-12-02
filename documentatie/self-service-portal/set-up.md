---
title: "Switch on and set up the self-service portal"
description: "How to switch on the self-service portal and decide who can log in, how new tickets from the portal come in and what requesters get to see."
source: "KI 000023, aanvulling-ki-000023-selfserviceportal, portaal-aanvulling-ki-000023-instellingen"
---

# Switch on and set up the self-service portal

In the self-service portal, requesters report incidents and ask questions themselves, request services, follow their tickets and read the knowledge base. The portal belongs to the same environment as the operator section. On the login screen, people first choose **Self-service portal** or **Operator**. Below you read how to switch the portal on and choose the general settings. You set up services, forms and the home page separately afterwards.

## Before you start

- You need the **Self-service portal: settings (general, search terms)** permission in your permission group. To switch the feature on, you also need the **Features on/off** permission.
- Decide beforehand who can log in: only persons you give access yourself, or everyone with an email address.
- Make sure there is at least one operator group for first-line tickets. New tickets from the portal have to end up somewhere.

## Step 1: switch the portal on

1. Go to Main menu (TicketFox logo) → **Settings** → **Functional settings → Features (on/off)**.
2. Switch **Self-service portal** on and save.

If the feature is off, the login screen goes straight to the operator login and the portal fields disappear from the person card. Data is kept and comes back when you switch the feature on again.

## Step 2: the general settings

Go to Main menu (TicketFox logo) → **Settings** → **Module settings → Self-service portal → General**. The settings are grouped in five blocks.

### Self-service portal

- **Who can log in** – *Only persons with "Access to self-service portal"* (default) or *Every person with an email address or portal password*.
- **Welcome text** – the heading on the home page. By default "How can we help you?".
- **Log in with** – *Password and login link by email* (default), *Password only (login name or email address)* or *Login link by email only*. A password is useful for a shared account, such as a customer's outage account.

### New tickets from the portal

- **Operator group** – by default *According to category*. If the chosen category has a default operator group, the ticket goes there. If you choose a group here, tickets without such a category group get this group.
- **Ticket type** and **Entry type** – filled in on new tickets. Entry type is "Self-service portal" by default.
- **Form behind "Create ticket"** – which form the requester gets for the Create ticket tile and the buttons in the portal. By default the *Create ticket* form your environment started with. See [Customise the portal's ticket form (Create ticket)](/self-service-portal/ticket-form).
- **Add attachments when replying to a ticket** – on by default. This applies to replies to an existing ticket. Attachments on a new ticket are handled with the *Attachment* question in the form.

Which questions a requester gets for a new ticket (category, ticket type, object, phone number, attachments) and what is required, you set in the form itself, not here.

### What the requester sees

- **Show the operator's name on the ticket** and **Show the operator's name with messages (otherwise "Service desk")** – on by default.
- **Details on the ticket (besides number, status and date)** – choose from ticket type, categorisation, object, priority and target date.
- **Requester may change their phone and mobile number in their profile** – off by default.
- **Also show tickets of colleagues** – off by default.
- **Show published outages** and **Show knowledge articles and news** – on by default.
- **Show news in the menu** – on by default. This option only appears when *Show knowledge articles and news* is on.
- **Show my objects (assigned to the person or their site)** – with *Which object types (nothing ticked = all)* you limit this to certain types.
- **Requester may close their own ticket** – on by default.

### Replies, reopening and closing

Here you choose which status a ticket gets when the requester replies, reopens it with "Not solved after all" or closes it themselves.

- **Status when the requester replies** – when the requester replies to an open ticket, the ticket gets this status. If you use *Waiting for customer*, for example, choose a status such as *Being handled* here, so the ticket stands out again after a reply. Choose a status without "on hold" if you want on hold to end. By default *Do not change*.
- **Also set this status for a reply by email** – off by default: then only a reply in the portal sets the status. If you switch this on, the status also applies when the requester replies by email.
- **Requester may reopen a resolved ticket ("Not solved after all")** – on by default. If you switch this off, the Not solved after all button disappears.
- **Status when reopening** – by default the status *Being handled*.
- **Status when closed by the requester** – by default *Closed*.

A reply to a resolved ticket reopens the ticket. Closed and archived tickets get a new ticket when the requester replies.

### Managers

- **Requests from managers do not need extra approval** – on by default.
- **Managers see the requests of their people** – their own employees and their site, never another organisation. On by default.

## Step 3: set up the rest

1. Give requesters access and send them a login link.
2. Create services and forms for common requests.
3. Lay out the home page with the portal designer.
4. Under **Look & feel (branding)**, set the portal's logo and login screen photo.

## Search terms

Under **Module settings → Self-service portal → Search terms** you see what requesters searched for most in the last 90 days. The **Without results** block shows searches that found nothing. Those are opportunities for new knowledge articles or services, or for extra search keywords on an existing service.

## Tips

- Look at the portal yourself via Main menu → **Modules → Self-service portal → Open portal**. See [View the self-service portal with your operator account](/self-service-portal/view-as-operator).
- If you use single sign-on, you also set in the login settings whether requesters log in with SSO.

## See also

- [Give requesters access to the self-service portal](/self-service-portal/access-for-requesters)
- [Create services and forms in the self-service portal](/self-service-portal/services-and-forms)
- [Lay out the portal home page (portal designer)](/self-service-portal/portal-designer)
- [Set up categories and the default operator group](/tickets/categories)
- [Switch features (modules) on or off](/getting-started/modules)
- [Set up branding: logo, colour and login screen](/getting-started/branding)
- [Create and publish knowledge articles in the self-service portal](/knowledge-base/knowledge-articles)
