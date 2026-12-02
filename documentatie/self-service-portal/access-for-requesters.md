---
title: "Give requesters access to the self-service portal"
description: "How to give people access to the self-service portal, decide what they see, and send a login link or set a portal password."
source: "KI 000024, portaal-aanvulling-ki-000024-mijn-aanvragen-en-objecten"
---

# Give requesters access to the self-service portal

A requester logs in to the self-service portal with their person card in TicketFox. Whether someone can log in depends on the **Who can log in** setting and on the **Access** checkbox on the person card. After that, you choose per person what they see of other people's requests in the portal and how they log in for the first time.

## Before you start

- The self-service portal is switched on (**Settings → Functional settings → Features (on/off)**).
- You need the **Persons** permission (part of Relations) with *Write* to change person cards.
- The person has an email address if they are going to log in with a login link.

## Step by step

1. Open the **person card** (Main menu → Overview ▸ Relations → Persons) or create a new person.
2. Under **Contact details**, fill in **Email**.
3. In the **Self-service portal** block, tick **Access**.
4. In the **Login** block, leave **Login name** empty to use the email address as the login name, or enter a login name of your own.
5. Under **'My requests' shows** and **'My objects' shows**, choose what the person sees (see below).
6. Save the card.
7. Click the key icon next to **Login name**. Choose **Email login link**, or enter a **New password** and click **Set**.

## Login link or portal password

- **Email login link** – opens the *Send sign-in link* tab with a preview of the email. You can change the text before you send it. The link is only created when you send it, works for 20 minutes and works once.
- **Portal password** – the person logs in with their login name (or email address) and this password. Useful for a shared account, such as a customer's outage account. After you set it, the person is no longer automatically logged in on other devices.

You decide which login methods are available under **Log in with** in the portal settings. Requesters can also request a login link themselves on the login screen.

If the person is linked to an operator, there is one account. They then log in with the operator's login name and password.

## What the requester sees

**'My requests' shows** determines which tickets and requests the person sees in the portal:

- **Own requests only** – the default.
- **Department** or **Cost centre** – also those of colleagues with the same department or cost centre.
- **Organisation**, **Organisation + subsidiaries** or **All organisations**.

**'My objects' shows** has the options *Own objects only*, *Organisation* and *Organisation + subsidiaries*. You only see this field when Asset management is switched on.

## More about My requests

- If someone sees more than their own requests, My requests in the portal shows the **Only show my requests** switch. This lets them quickly filter on their own tickets. They can also filter on *Open*, *Closed* or *All*, and under **Request type** on *Tickets* or *Requests (changes)*.
- If **Also show tickets of colleagues** is switched on in the portal settings, it applies to everyone with *Own requests only*: they then see the requests of their whole organisation. If you want to choose per person, leave that setting off and use the field on the person card.
- A manager also sees the requests of their employees and their site, if *Managers see the requests of their people* is switched on in the portal settings. See [Manager approval for requests](/self-service-portal/manager-approval).

## More about My objects

- **Own objects only** shows the objects assigned to the person themselves or to their site.
- **Organisation** (or **Organisation + subsidiaries**) also shows everything assigned to the organisation, its sites or its people.
- In the portal settings, *Which object types (nothing ticked = all)* limits which types are shown, for everyone.
- You hide a whole asset type in the template designer with **Do not show this asset type in the self-service portal**. That is also where you set the **Description in the self-service portal**: the text below the bold asset ID in My objects.

## Setting a password yourself

A requester who comes in with a login link can set their own password in the portal under **My profile** (*Set password* or *Change password*). After that they can also log in directly with their login name or email address, if **Log in with** allows a password. If the person is linked to an operator, this is the same password as for the operator section. You set up single sign-on in the login settings; see [Set up single sign-on (SSO) with Microsoft Entra ID](/security/sso-microsoft-entra).

## Default for new persons

Go to Main menu (TicketFox logo) → **Settings** → **Module settings → Supporting files → Persons**. In the **New persons** block, switch *Self-service portal access* on by default and choose the defaults for 'My requests' and 'My objects'. This only applies to persons you create after that.

If **Who can log in** is set to *Every person with an email address or portal password*, the Access checkbox is not needed.

## Common problems

- **The requester does not receive a login link** – There is no email address on the card, or the wrong one, or the email ended up in spam. Check the address and ask the requester to look in their junk folder.
- **"This login link has expired or has already been used."** – The link is older than 20 minutes or has already been used once. Send a new link or let the requester request one themselves.
- **Logging in fails, even with the right details** – The Access checkbox is off, the person is archived, or the account is temporarily blocked after too many attempts. Use **Reset login attempts** on the person card.

## See also

- [Switch on and set up the self-service portal](/self-service-portal/set-up)
- [Create persons, organisations and sites](/people/people-organisations-sites)
- [Manager approval for requests](/self-service-portal/manager-approval)
- [Account locked or password forgotten](/security/account-locked)
