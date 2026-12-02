---
title: "Send email from a ticket"
description: "How to email the requester, an operator or someone else from a ticket, using a template or your own text, and how to find the sent email again."
source: "mail-versturen-vanuit-melding"
---

# Send email from a ticket

From a ticket you can send email directly from TicketFox, for example a question to the requester or a resolution message. The email opens in its own tab, already filled in for this ticket and in your environment's branding. After sending, the email is stored with the ticket, so everyone can see what was emailed and whether it arrived.

## Before you start

- Your permission group needs the permission **Send email from a ticket** (part of Ticket management), and **Write** on *First-line tickets* or *Second-line tickets*.
- The templates come from Automations. You see every email action that is **Active**, has **Available in "Email to requester" on the ticket** turned on and applies to the ticket's line. See [Create email actions: email templates with fields](/automations/email-actions).
- You can't email about an archived ticket. Unarchive the ticket first.

## Opening the email screen

| Where | What you get |
| --- | --- |
| **More → Mail to requester** (at the top of the ticket) | An email to the requester with the first template in the list. You can choose a different template in the email screen. |
| The dots next to **Status** | A list of all available templates. Choose one and the email opens with that template. |
| The **More** button next to the requester | **Mail to customer** and, if a ticket confirmation has been set up, **Mail ticket confirmation**. |
| The dots next to **Operator** → **Email operator** | An email to the selected operator, with the template addressed to the operator (the field `[E-mail_behandelaar]` in To). |
| After saving the ticket | If a trigger in Automations is set to *Open tab to check and send* or *Ask first*, the email opens automatically. See [Set how an automatic email is sent: tab, ask first, immediately or not at all](/automations/sending-mode). |

The tab is called **Send email for** followed by the ticket number. If the email comes from a trigger, the top shows *Reason: Trigger: …*.

## Addresses and template

- **Sender** – fixed; the address from your environment's email settings.
- **To** – filled in according to the template, usually the requester's email address. Separate multiple addresses with a comma or semicolon.
- **CC** – click **Add CC** if the field isn't visible yet.
- **Subject** – filled in according to the template.
- **Template** – only visible if there is more than one template. If you choose a different template, To, CC, Subject and the message are replaced by that template. Ticked attachments stay ticked.

Fields from the template, such as the requester's name and the ticket number, are already filled in with this ticket's details.

## Editing the message

- Template with formatted text – you see the email as the recipient will receive it, with the branding around it. Only the message itself can be edited.
- Template with its own HTML design – click directly in the preview and type. The design is preserved. To edit the HTML code yourself, click **Edit HTML**. Use **Edit in the email** to go back to the preview.

## Including attachments

- Under **Attachments** you'll find the ticket's files. Tick what should be included.
- Use **Choose files** to add a new file. It is also added to the ticket's Attachments and is ticked straight away.

## Sending or discarding

- **Send** – the email is sent and the tab closes. If sending takes longer than a few seconds, the tab closes anyway. If it then fails after all, the tab comes back with your text and a window explaining why.
- **Discard email** – closes the tab without sending. There's no confirmation: you can always compose the email again.

## Where can you find the email again?

- The **Attachments → Email messages** tab of the ticket lists all sent emails with **Date / time**, **To**, **Subject**, **Status** and **By**. Click a row to see the whole email and any error message. The status is *Sent*, *Blocked* or *Failed*.
- A short line appears in the timeline, for example *'Ticket confirmation → Requester' sent to requester*. This is a system action: only operators see it, and only if system actions are shown in the timeline.
- Email you send from a person card or operator card is listed on the **History** tab of that card.

## Common problems

- **Invalid email address** – an address in To is wrong. Check the address and send again.
- **The email to … was blocked by the email restrictions of this environment.** – the environment may only send email to certain addresses or domains. See [Restrict email in a test or acceptance environment](/email/restrict-mail).
- **Email not sent** with a reason – check the address and the mail settings. See [Email not working: common error messages](/email/troubleshooting). The email is listed under Email messages as not sent.
- **A template isn't in the list** – check in Automations whether the email action is Active, whether *Available in "Email to requester" on the ticket* is turned on and whether the ticket's line is ticked.
- **Mail to requester is greyed out** – you don't have the permission *Send email from a ticket*, or the ticket is archived.

## See also

- [Create email actions: email templates with fields](/automations/email-actions)
- [Set how an automatic email is sent: tab, ask first, immediately or not at all](/automations/sending-mode)
- [Customise the branding of emails](/automations/email-branding)
- [Show or hide system actions in the timeline](/tickets/system-actions-in-timeline)
- [Create persons, organisations and sites](/people/people-organisations-sites)
- [Email not working: common error messages](/email/troubleshooting)
