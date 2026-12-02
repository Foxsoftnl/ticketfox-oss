---
title: "Automations: sending email automatically for tickets and assets"
description: "How Automations works: a trigger decides when an email is sent, an email action decides what is sent."
source: "actiebeheer-werking"
---

# Automations: sending email automatically for tickets and assets

With Automations you decide which emails TicketFox sends and when. Think of a confirmation when someone logs a ticket, a resolution notice, an email to the operator when a ticket is assigned to them, or a feedback request a week after resolving. You set it up once; after that it runs by itself.

## Two building blocks

- **Trigger** – *when* an email is sent. For example when a ticket is created, when the status changes, or 7 days after a ticket is resolved. Conditions make it precise: only for priority P1, only second-line, only when the status changes to *Waiting for customer*.
- **Email action** – *what* is sent: to whom, the subject and the message. It is a template with fields such as \[Naam\_aanmelder\] and \[Meldingnummer\], which are filled in when the email is sent.

You link one or more email actions to a trigger. For each link you set how the email goes (immediately, first as a tab, ask first, or not) and optionally an extra condition for that email only. An email action can be linked to several triggers, and can also exist only for manual use: it is then a template for *Mail to requester* on the ticket.

## Before you start

- You need the **Automations (email actions and triggers)** permission in your permission group (part of Administration): *Read* to view, *Create* for new email actions and triggers, *Write* to change and link them, *Archive* to clean them up. Usually the application administrator has this.
- First check that email for your environment is set up correctly. See [How does TicketFox send email?](/email/how-email-works).

## Where to find it

Open the main menu and choose **Modules**. The **Automations** block contains **Action explorer (email actions)** and **Trigger explorer**, and under new, **Email action** and **Trigger**. You can also add *Automations* as a button to your sidebar.

Automations has three tabs:

- **Action explorer** – all email actions. On the left is a quick list to filter on *Status*, *Recipient* (requester, operator, fixed address), *Trigger* and *Other* (manual, not linked). That way you quickly find which emails belong to the Resolved status, for example.
- **Trigger explorer** – all triggers with their **Line**, **Active**, **Name**, **Trigger type** and **Linked actions**.
- **Email house style** – the layout around all emails. See *Customise the email house style*.

## What is already there?

A new environment has a few examples. The triggers are off, so nothing is sent until you want it to be.

| Trigger | When | Email |
| --- | --- | --- |
| Ticket registration | Ticket created, if the ticket is not resolved straight away | Ticket confirmation → Requester |
| Ticket has been resolved | Ticket changed, if Resolved has changed to True | Resolution notice → Requester (not if the ticket was closed straight away) |
| Assigned to operator | Ticket changed, if the operator has changed and is filled in | Assigned to operator → Operator |

There are also the manual templates **Mail → Requester** and **Mail → Operator** for emailing from a ticket.

## Step by step: your first automatic email

1. Go to the **Action explorer** and open an email action, or create one with **New email action**. Check To, Subject and the message, and look at the result with **Example**.
2. Go to the **Trigger explorer** and open a trigger, or create one with **New trigger**. Choose the **Type** and set the **Conditions**.
3. Under **Then send these emails**, link the email action with **Link**.
4. Click **Configure** next to the linked email and choose how it is sent.
5. Switch **Active** on and click **Save**.
6. Test it on a test ticket. The sent email is shown on the ticket under **Attachments → Email messages**.

## When is an email not sent?

- The trigger or the email action is not *Active*, or is archived.
- The ticket's line is not ticked on the trigger or on the email action.
- The conditions of the trigger or the extra condition of the link are not met.
- The link is set to *Do not send*, or to *Ask first* and the operator chose *Do not send*.
- An internal email (a template without \[E-mail\_aanmelder\]) is not sent to the operator who made the change themselves. So if you assign a ticket to yourself, you won't get an email about it.
- The ticket is archived. No email is sent about archived tickets.
- The ticket came from an automatically sent email, such as an out-of-office reply. Then no email goes to the requester, so no mail loops occur.

## Archiving

An email action or trigger you no longer need, you archive with **Archive** on the card. You see archived cards with the **Archived** button in Automations. Open one and click **Unarchive** to bring it back.

## See also

- [Set up triggers and conditions in Automations](/automations/triggers-and-conditions)
- [Create email actions: email templates with fields](/automations/email-actions)
- [Set how an automatic email is sent: tab, ask first, immediately or not](/automations/sending-mode)
- [Set up the ticket confirmation and resolution notice to the requester](/automations/confirmation-and-resolution-mail)
- [Customer satisfaction: ask requesters for feedback with stars](/automations/satisfaction)
- [Customise the email house style](/automations/email-branding)
