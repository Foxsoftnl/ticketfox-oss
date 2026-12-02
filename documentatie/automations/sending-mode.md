---
title: "Set how an automatic email is sent: tab, ask first, immediately or not"
description: "For each email linked to a trigger you choose whether it is sent immediately, opens as a tab first, asks first or is not sent, and whether an extra condition applies."
source: "actiebeheer-versturen-per-koppeling"
---

# Set how an automatic email is sent: tab, ask first, immediately or not

Not every automatic email should just go out. You may want to read a resolution notice to the requester first, while an email to the operator can go straight away. That's why you set for each linked email how it is sent. You do this on the trigger, on the link, not on the email action itself. So the same email can go immediately for one trigger and open as a tab first for another.

## Before you start

- You need the **Automations (email actions and triggers)** permission in your permission group (part of Administration): *Read* to view, *Create* for new email actions and triggers, *Write* to change and link them, *Archive* to clean them up. Usually the application administrator has this.
- The email action is already linked to a trigger. See [Set up triggers and conditions in Automations](/automations/triggers-and-conditions).

## Step by step

1. Open the trigger in the **Trigger explorer**.
2. Under **Then send these emails**, click **Configure** next to the email.
3. Under **Send**, choose how the email is sent (see below).
4. Optionally set an extra condition under **Only if (IF condition)**.
5. Click **Save**.

The **Send** column then shows, for example, *Operator: Tab · Automatic: Immediately*, and the **Only if (IF)** column shows the extra condition, or *Always*.

## By an operator

This applies when an operator saves the ticket in TicketFox.

| Choice | What happens |
| --- | --- |
| Open tab to check and send | After saving, the email opens as a tab *Send email for* with the ticket number, with *Reason: Trigger: …* at the top. The operator can change the email and chooses **Send message** or **Discard email**. Discarding means: not sent. |
| First ask whether the email should be sent | After saving, a window appears, for example *Send Ticket confirmation?* **Compose** opens the email as a tab, **Do not send** means it is not sent. |
| Send immediately | The email goes straight away, without the operator seeing it. |
| Do not send | The email is not sent when an operator makes the change. |

## Automatic (portal, mail import, scheduler)

This applies when no operator is involved: a ticket or reply via the self-service portal, an email that comes in through the mail import, or a trigger on a card date. You choose **Send immediately** or **Do not send**. This lets you, for example, only send a ticket confirmation when someone logs a ticket themselves via the portal or by email, and not when the service desk takes the ticket.

For asset triggers there is one choice: **On this trigger**, send immediately or do not send.

## What is the default?

- An email to the requester (with \[E-mail\_aanmelder\] in To or CC): by an operator *Open tab to check and send*, automatic *Send immediately*.
- All other emails: by an operator *Send immediately*, automatic *Send immediately*.

If you resolve several linked tickets at once, the trigger emails are sent immediately. That way you don't get a pile of tabs.

## The IF condition: only this email if …

Sometimes you want different emails under different circumstances for one trigger. With the IF condition you give one linked email an extra condition, on top of the trigger's own conditions. Under **Send this email if**, choose whether all conditions must apply (AND) or one of them (OR), and add conditions as you would for a trigger.

Example: the trigger *Ticket has been resolved* has two emails:

- *Resolution notice → Requester* with the IF condition *Closed is equal to False*, so no resolution notice is sent if the ticket was closed straight away.
- An email to the team leader with the IF condition *Priority is equal to* the highest priority.

Without an IF condition the email always goes with the trigger.

## See also

- [Set up triggers and conditions in Automations](/automations/triggers-and-conditions)
- [Send an email from a ticket](/email/send-from-ticket)
- [Set up the ticket confirmation and resolution notice to the requester](/automations/confirmation-and-resolution-mail)
- [Automations: sending email automatically for tickets and assets](/automations/how-automations-work)
