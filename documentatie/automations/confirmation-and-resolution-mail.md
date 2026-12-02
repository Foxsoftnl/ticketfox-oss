---
title: "Set up the ticket confirmation and resolution notice to the requester"
description: "How to automatically send the requester a confirmation for a new ticket and a message when the ticket is resolved."
source: "actiebeheer-meldingsbevestiging-gereedmelding"
---

# Set up the ticket confirmation and resolution notice to the requester

The two best-known emails to the requester are the ticket confirmation (we have received your ticket) and the resolution notice (your ticket has been resolved). You set up both in Automations. In a new environment they are already there, but the triggers are still off. You check the text, choose how the email is sent and switch the trigger on.

## Before you start

- You need the **Automations (email actions and triggers)** permission in your permission group (part of Administration), with *Write* to change triggers and email actions. Usually the application administrator has this.
- Check that email for your environment is set up correctly, and that the sender is an address the requester can reply to. See [How does TicketFox send email?](/email/how-email-works).

## The ticket confirmation

1. Open the email action **Ticket confirmation → Requester** in the **Action explorer**. Change the subject and message and check it with **Example**. The default message contains the ticket number, the short description and the requester's request (\[Verzoek\]). Click **Save**.
2. Open the trigger **Ticket registration** in the **Trigger explorer**. The type is *Ticket created* with the condition *Resolved is equal to False*: a ticket that is created as resolved straight away gets no confirmation.
3. Click **Configure** next to the email and choose how it is sent. By default TicketFox first asks the operator whether the confirmation should be sent, and sends it immediately for tickets from the self-service portal or the mail import.
4. Switch **Active** on and click **Save**.

If you only want a confirmation when requesters log a ticket themselves (portal or email), set *By an operator* to **Do not send**. An operator can then still send the confirmation themselves via the **More** button next to the requester → **Mail ticket confirmation**. That menu item appears as soon as an active email action to the requester is linked to a *Ticket created* trigger, even if that trigger itself is off.

## The resolution notice

1. Open the email action **Resolution notice → Requester** and change the text. The default message contains the last action the requester may see (\[Laatste\_actie\]). So write the solution in an action that is visible to the requester.
2. Open the trigger **Ticket has been resolved**. The type is *Ticket changed* with the condition *Resolved has changed to True*. The email has the IF condition *Closed is equal to False*, so nothing is sent if the ticket is closed straight away.
3. Under **Configure**, choose how the email is sent. By default it opens as a tab, so the operator can read it before it goes out.
4. Switch **Active** on and click **Save**.

The *Ticket has been resolved* trigger only fires when an existing ticket is changed. If you also want a resolution notice for a ticket that is created as resolved straight away, for example a question solved by phone, use a trigger of the type **Resolving a ticket**. That also fires for a new ticket that is resolved immediately.

The resolution notice is also a manual template. An operator can therefore also send it themselves via **More → Mail to requester**.

## How do you check that it works?

1. Create a test ticket with yourself as the requester.
2. On the ticket, look under **Attachments → Email messages**: the confirmation is listed there with the status *Sent*.
3. Resolve the ticket and check the resolution notice in the same place.

## Common problems

- **No confirmation is sent** – check that the trigger and the email action are *Active*, that the ticket's line is ticked and that the requester has an email address.
- **No confirmation for a ticket from the mail import** – if the email came from an automatic message, such as an out-of-office reply, TicketFox deliberately does not reply.
- **The resolution notice contains no solution** – the last action was only visible to operators. \[Laatste\_actie\] only shows actions the requester may see.
- **The requester gets two emails** – another trigger fires on the same change, for example a general email on every change. Use the condition *Resolved has not changed to True* there.

## See also

- [Automations: sending email automatically for tickets and assets](/automations/how-automations-work)
- [Set how an automatic email is sent: tab, ask first, immediately or not](/automations/sending-mode)
- [Create email actions: email templates with fields](/automations/email-actions)
- [Send an email from a ticket](/email/send-from-ticket)
- [Customer satisfaction: ask requesters for feedback with stars](/automations/satisfaction)
