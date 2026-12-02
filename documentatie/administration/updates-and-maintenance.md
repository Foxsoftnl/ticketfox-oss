---
title: "Updates and scheduled maintenance"
description: "How TicketFox announces an update in advance (a notice on the dashboard and a banner), what you see during the update, and where to read what's new and which version you have."
source: "KI 000045"
---

# Updates and scheduled maintenance

TicketFox is updated regularly with new features and improvements. During an update, TicketFox is usually unavailable for a short time. Operators are told well in advance, so nobody is caught out halfway through a ticket.

On ticketfox.cloud, updates are scheduled by the hosting and announced as described below. If you host TicketFox yourself, the server administrator decides when to update: on the management page of the installation, or by hand. See [Updating](/self-hosting/updating).

## In advance: notice on the dashboard

As soon as maintenance has been scheduled, a fixed notice **Scheduled maintenance** appears at the top of the dashboard. You can't dismiss it. You see:

- the title of the update and the version number;
- the day and time the maintenance starts;
- roughly how long TicketFox will be unavailable and until what time;
- a short explanation, if there is one;
- a link to [ticketfox.cloud/updates](https://ticketfox.cloud/updates) to read what's new.

## 30 minutes in advance: banner at the top

From 30 minutes before the maintenance, a yellow banner appears at the top of every screen: *"Note: at HH:MM TicketFox is being updated and will be unavailable for about X. Save your work before HH:MM."*

- You can dismiss the banner with the cross. As soon as the maintenance starts, it comes back with the text *Maintenance in progress*.
- If the maintenance is moved, you see the banner again with the new time.
- TicketFox checks every minute whether anything has changed, without refreshing the page. Half-completed cards therefore stay as they are.
- The banner and the dashboard notice are only visible to operators. Requesters in the self-service portal don't see them.

## During the update: maintenance page

Anyone who opens TicketFox while the update is running sees a maintenance page: *We are carrying out some maintenance*. It shows when TicketFox is expected to be back online. The page refreshes itself every 30 seconds. As soon as everything works again, you can carry on where you left off. Your data is kept.

## What's new?

- All changes per version are listed on [ticketfox.cloud/updates](https://ticketfox.cloud/updates). For each change you see whether it is *New*, *Improved* or *Fixed*, and you can filter by module.
- You can see which version your environment has via main menu (TicketFox logo) → **Help → About TicketFox**, under **TicketFox version**. The link *What is new in this version?* takes you straight to that version on the updates page.

## Tips

- Save open cards as soon as the banner appears. Anything not saved when the maintenance starts may be lost.
- Let colleagues who mainly work in the self-service portal know yourself when there is maintenance; they don't see the announcement.
- If your organisation has an acceptance environment, you can look at a new version there first.
- Is TicketFox still not working after the expected end time? Contact whoever manages your TicketFox installation; if you use ticketfox.cloud, contact ticketfox.cloud support.

## See also

- [Acceptance environment: testing without affecting production](/administration/acceptance-environment)
- [Finding your way in TicketFox: main menu, sidebar and tabs](/getting-started/navigating)
- [Updating](/self-hosting/updating)
