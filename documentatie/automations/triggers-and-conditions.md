---
title: "Set up triggers and conditions in Automations"
description: "How to set when TicketFox sends email automatically: the trigger type, the conditions and triggers on a card date such as 7 days after resolved."
source: "actiebeheer-gebeurtenissen"
---

# Set up triggers and conditions in Automations

A trigger decides when an email is sent. You choose the moment (for example when a ticket is created or changed), and conditions make it precise. When the trigger fires, the linked email actions are sent.

## Before you start

- You need the **Automations (email actions and triggers)** permission in your permission group (part of Administration): *Read* to view, *Create* for new email actions and triggers, *Write* to change and link them, *Archive* to clean them up. Usually the application administrator has this.
- First create the email action you want to send. See [Create email actions: email templates with fields](/automations/email-actions).

## Creating a trigger

1. In Automations, go to the **Trigger explorer** and click **New trigger**.
2. Under **Details**, fill in a **Name** and leave **Active** on.
3. Under **Applies to**, choose *Ticket* or *Asset card*.
4. Choose the **Type** (see below).
5. Under **Tickets**, tick whether the trigger applies to *First-line*, *Second-line* or both.
6. Set the **Conditions**. Without conditions, the trigger always fires.
7. Click **Save**. Then link the emails under **Then send these emails** with **Link**.

## Trigger types for tickets

| Type | Fires when |
| --- | --- |
| Ticket created | A ticket is created: by an operator, via the self-service portal or via the mail import. |
| Ticket changed | An existing ticket is saved. A reply from the requester via the self-service portal or by email also counts. |
| Escalated to second line | A first-line ticket becomes second-line. |
| Resolving a ticket | A ticket is resolved. Also a new ticket that is resolved straight away, for example a question solved by phone. |
| Closing a ticket | A ticket is closed, also when it is created as closed straight away. |
| Reopening a ticket | Resolved or Closed is switched off again. |
| Card date | A number of days after (or before) a date on the ticket. See below. |

## Conditions

At the top, under **Trigger occurs if**, choose *All conditions apply (AND)* or *One of the conditions applies (OR)*. Click **Add condition** and choose an attribute, a comparison and, if needed, a value for each row.

Attributes for tickets: Status, Priority, Urgency, Impact, Ticket type, Entry type, Category, Operator group, Operator, Resolved, Closed, Major incident, Linked to major incident and Line. For Resolved, Closed and the major incident attributes you choose *True* or *False*. For Category you choose a main category. For Operator you use *has changed*, *is filled in* or *is empty*.

| Comparison | Meaning |
| --- | --- |
| is equal to | The field has this value after saving, regardless of whether it has just changed. |
| is not equal to | The field has a different value after saving. |
| has changed | The field changed in this change. Does not apply when a ticket is created. |
| has changed to | The field changed to this value in this change. When creating: the new ticket has this value. Example: *Status has changed to Waiting for customer* sends an email once, at the moment the status becomes that, and not on every later change. |
| has not changed to | The counterpart: always applies, except when the field is now changing to this value. Useful to prevent duplicate emails: a general *Ticket updated* email with *Status has not changed to Resolved* is not sent when a resolution notice already goes out. |
| is filled in | The field has a value. |
| is empty | The field has no value. |

A reply from the requester via the self-service portal or by email counts as *Ticket changed* in which no fields change. Conditions with *has changed* or *has changed to* then don't fire; conditions with *is equal to* do.

## Card date: a number of days after a date

If you choose *Card date* as the **Type**, you enter a number of days and choose the date: **Registration date**, **Target date**, **Resolved** or **Closed**. Examples:

- *7 days after Resolved* – a feedback request or a reminder.
- *-1 days after Target date* – a negative number means before: one day before the target date.

Good to know:

- TicketFox checks every five minutes which tickets are due. A card date trigger fires only once per ticket.
- It does not work retroactively. Tickets that were already due before you created or saved the trigger are skipped.
- If the date is empty, for example because the ticket was reopened and Resolved is empty again, the trigger does not fire. If the ticket is resolved again later and the trigger has not yet fired for that ticket, the new date counts.
- Nothing changes on the ticket at that moment. So use conditions such as *is equal to*, *is not equal to*, *is filled in* or *is empty*.
- No operator is involved. The email is sent as set on the link under *Automatic*.

## Triggers for assets

Under **Applies to**, choose *Asset card* to send email on **Asset created**, **Asset changed**, **Asset assigned (to person, site or organisation)**, **Asset assignment removed** or **Agreement ready to sign (Contract management)**. As conditions you can use *Kind of asset*, *Operational* and *Assigned to (type)*. In the email action you then use asset fields such as \[Asset\_ID\] and \[E-mail\_persoon\]. A sent email is shown on the asset card under **History**.

## Linking emails

- Under **Then send these emails**, click **Link** and choose one or more email actions.
- Drag the rows to set the order in which the emails are sent.
- With **Configure** you choose for each email how it is sent and whether an extra condition applies. See *Set how an automatic email is sent: tab, ask first, immediately or not*.
- With **Unlink** (the icon at the end of the row) you remove an email from the trigger. The email action and the trigger themselves remain.

You can also link from the card of an email action, on the **Triggers** tab.

## See also

- [Automations: sending email automatically for tickets and assets](/automations/how-automations-work)
- [Create email actions: email templates with fields](/automations/email-actions)
- [Set how an automatic email is sent: tab, ask first, immediately or not](/automations/sending-mode)
- [Set up the ticket confirmation and resolution notice to the requester](/automations/confirmation-and-resolution-mail)
- [Customer satisfaction: ask requesters for feedback with stars](/automations/satisfaction)
