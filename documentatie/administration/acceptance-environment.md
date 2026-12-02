---
title: "Acceptance environment: testing without affecting production"
description: "The acceptance environment is a copy of production where you can safely test settings, forms and new versions. This page explains how to request one, what happens when it is refreshed and what to check afterwards."
source: "KI 000044, beheer-aanvulling-ki-000044-acceptatie"
---

# Acceptance environment: testing without affecting production

Next to your production environment (`name.ticketfox.cloud`) you can have an acceptance environment: `name-acc.ticketfox.cloud`. It is a complete copy of production, with the same data, files and settings. There you can try out new settings, forms, permission groups or ways of working without bothering colleagues or requesters. New TicketFox versions arrive there first.

## Requesting, refreshing and deleting

On ticketfox.cloud, creating, refreshing and deleting the acceptance environment is arranged on request. Contact ticketfox.cloud support and say whether you want it created, refreshed or deleted.

- **Create** – the acceptance environment is set up as a copy of production at that moment.
- **Refresh** – the acceptance environment is **completely replaced** by a new copy of production (data and files). Anything you changed in acceptance is gone afterwards. Acceptance is unavailable during the refresh, and for a large environment this can take a while.
- **Delete** – the acceptance environment and all data in it are removed.

If you host TicketFox yourself, the server administrator creates, refreshes and deletes the acceptance environment on the management page of the installation. See [Management page](/self-hosting/management-page).

## How to recognise the acceptance environment

- The address ends in `-acc`, for example `name-acc.ticketfox.cloud`.
- There is a grey bar at the top: *Acceptance environment · production data from \[date and time\]*. This also tells you how up to date the data is.
- The name, brand colour, licence and IP restriction are the same as in production.

## After a refresh

- **Everyone has to log in again.** You log in with the same login name and password you had in production at the time of copying.
- **Mail import is off.** All mailboxes under *Mail import (mailboxes)* are set to inactive. Otherwise acceptance would fetch mail from the real mailbox and tickets would disappear from production. To test mail import, use a separate test mailbox.
- **Outgoing mail works as normal.** Actions and tickets in acceptance can therefore email real requesters. So set the **Restrictions** straight after every refresh: main menu → **Settings** → **Functional settings → Email settings**. Under *Send mail to*, choose for example *Only the domains below* with your own domain, or *Nobody*. With *Redirect disallowed mail to* you send all other mail to a test address.

## Moving settings from acceptance to production

You don't have to retype categories with subcategories, lookup lists and the priority matrix that you set up in acceptance. Export them in acceptance via main menu (TicketFox logo) → **Settings** → **Functional settings → Export / import configuration** and import the file on the same page in production. Asset types are transferred via the template designer. Other settings, such as fields, permissions and email, you set up in production yourself. See [Transferring configuration to another environment (export and import)](/administration/transfer-configuration).

## Own colour and more than one acceptance environment

- The acceptance environment can get its **own brand colour**, for example green next to your orange production. That way you can see at a glance where you are working. The grey bar at the top then disappears, and the colour stays after a refresh.
- For a large project there can be a **second acceptance environment**, with the address `name-acc2.ticketfox.cloud`. It works the same as the first one.

On ticketfox.cloud both are arranged on request. A self-hosted installation has one acceptance environment, on port 8443 (built-in HTTPS) or 8081 (own proxy).

## Tips

- A refresh also copies the email settings from production. Restrictions you had set in acceptance are therefore gone after a refresh. Check them every time.
- Keep a note of what you try out in acceptance. Anything that works well and is not in the export file has to be set up in production yourself.
- Request a refresh before you do a larger test. Then you test with current data.
- If you use single sign-on, check that the acceptance address is also registered as a redirect URI with your identity provider. Otherwise SSO login won't work there. The correct address is shown in acceptance under **Login settings**, section Single sign-on.

## Common problems

- **I can't log in after the refresh** – your password is now the production one again. Use your production password, or ask a colleague with administrator permissions for a reset link.
- **No tickets come in by email** – mail import is off after a refresh. That is intentional.
- **A requester received mail from acceptance** – the Restrictions were not set. Set them straight away and check them after every refresh.

## See also

- [Restricting mail in a test or acceptance environment](/email/restrict-mail)
- [Mail import: creating tickets from incoming email automatically](/email/mail-import)
- [Updates and scheduled maintenance](/administration/updates-and-maintenance)
- [Setting up single sign-on (SSO) with Microsoft Entra ID](/security/sso-microsoft-entra)
