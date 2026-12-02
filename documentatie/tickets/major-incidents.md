---
title: "Major incidents: one outage, many requesters"
description: "Creating a major incident for an outage affecting many users, linking tickets to it, publishing it in the self-service portal and closing all linked tickets in one go with the close wizard."
source: "meldingen-major-meldingen"
---

# Major incidents: one outage, many requesters

When something fails that affects many people, such as email or the network, many tickets about the same thing come in within a short time. With a **major incident** you handle the outage in one place. You link the tickets of the individual requesters to the major incident. Once the outage is fixed, you close all linked tickets in one go.

## Before you start

- Major incidents must be turned on: **Settings → Module settings → Ticket management → General**, under **Functionality** the **Use major incidents** tick box.
- You need write permission on the tickets you link or close. To close, you also need the *Closing tickets* permission.

## Creating a major incident

**From an existing ticket:**

1. Open the first ticket about the outage and choose **Create → Major incident…**.
2. Tick what should be copied: **Copy request**, **Copy data from the action field** and/or **Copy other details**. The requester is not copied.
3. Optionally choose whether the outage is published in the self-service portal (see below) and click **OK**.
4. Complete the major incident and click **Save**. The ticket you started from is linked to the major incident straight away.

**Making an existing ticket a major incident:** on the **Information** tab, block **Major incident**, tick **Major incident** and save.

You recognise a major incident by *(Major incident)* after the title. A linked ticket shows *(Linked to major incident)*.

## Linking tickets

On the major incident, the **Links** tab has a **Tickets** sub-tab with all linked tickets and how many are still open.

- **Link wizard** – search open tickets by number, brief description or requester, tick them and click **Link**. You also see whether a ticket is already linked to another major incident.
- **From a ticket** – on the **Information** tab, choose the major incident under **Belongs to major incident** and save.
- **More → New first-line ticket** or **New second-line ticket** – creates a new ticket that is linked to the major incident straight away, with the request and other details of the major incident.
- **More → Unlink** – detaches the ticked tickets from the major incident.

A ticket is either a major incident itself, or linked to one. If you want to make a major incident a normal ticket again, unlink all linked tickets first.

## Publishing in the self-service portal

In the **Major incident** block, turn on **Publish in self-service portal** and under **Visible to** choose *Everyone* or *Specific organisations*. The outage then appears in the portal, if showing published outages is turned on in the portal settings. Requesters can click *This affects me* there. TicketFox then creates a ticket for them that is linked to the major incident straight away. Anyone who reported it earlier sees their existing ticket number.

## Finishing with the close wizard

Linked tickets are not closed automatically when you finish the major incident. If you resolve the major incident while there are still open linked tickets, TicketFox asks *Close linked tickets?*. Choose **Yes** to open the close wizard. You can also start it yourself with **More → Close wizard…** on the Tickets sub-tab.

1. **Tickets** – choose all linked tickets or only the ticked ones.
2. **Status** – choose a status that means resolved or closed.
3. **Action** – a text that is added as an action to every linked ticket. The latest action of the major incident is already filled in.
4. **Finish** – choose what the requesters receive: *Compose one resolution notice for everyone* (opens afterwards so you can adjust it), *Send the standard emails from automations immediately* or *No email*.
5. **Result** – how many tickets were updated and how many were skipped, for example because they were already closed.

## Finding major incidents

In the ticket overview, use the **Type** filter: *Major incidents* or *Linked to a major incident*. With the **Major incident** column you see it straight away in the list.

## Common problems

- **Unlink the linked tickets before this is no longer a major incident.** – Unlink them via Links → Tickets → More → Unlink.
- **Choose a status that resolves or closes the ticket.** – In the close wizard a status was chosen that doesn't mean resolved or closed.
- **I don't see Create → Major incident.** – Major incidents are turned off, or the ticket is already a major incident itself.

## See also

- [Publishing news items](/knowledge-base/news)
- [Turning on and setting up the self-service portal](/self-service-portal/set-up)
- [Resolving, closing or reopening a ticket](/tickets/resolve-and-close)
- [Sub-tickets: splitting up a ticket](/tickets/sub-tickets)
