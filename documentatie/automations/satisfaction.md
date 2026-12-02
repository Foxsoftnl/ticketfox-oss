---
title: "Customer satisfaction: ask requesters for feedback with stars"
description: "How to ask requesters for 1 to 5 stars and a comment after a ticket is resolved, and where to see the ratings."
source: "actiebeheer-feedback"
---

# Customer satisfaction: ask requesters for feedback with stars

How satisfied are requesters with how their ticket was handled? With feedback, the requester gets an email with five stars some time after the ticket is resolved. One click opens a page where they give their rating without logging in, with a comment. Operators see the feedback on the ticket and in the Star parade.

## Before you start

- To switch feedback on you need the **Ticket management settings** permission, with *Write*.
- To change the text or the timing you need the **Automations (email actions and triggers)** permission, with *Write*.

## Switching feedback on

1. Open the main menu and choose **Settings**.
2. Go to **Module settings → Ticket management → General**.
3. In the **Feedback** block, switch on **Ask requesters for feedback (1 to 5 stars)**.
4. Under **Explanation required at (stars or fewer)**, enter from which number of stars the requester has to explain why. With 3, they must give a comment for 1 to 3 stars. With 0, the comment is always optional.
5. Save.

When you switch it on, TicketFox creates the email action **Feedback request** and the trigger **Ask for feedback** in Automations, or switches them back on if they already existed. The trigger is a card date trigger: *7 days after Resolved*, for first-line and second-line tickets. If you switch feedback off, the trigger is switched off. The email action stays.

## Changing the text, timing and conditions

- **Text** – open the email action *Feedback request* in the Action explorer. The field \[Feedback\_sterren\] puts the five clickable stars in the email, \[Feedback\_link\] a plain link to the feedback page.
- **Timing** – open the trigger *Ask for feedback* in the Trigger explorer and change the number of days.
- **Conditions** – add conditions to the trigger, for example only for a certain ticket type or operator group.
- **Directly in the resolution notice** – you can also put \[Feedback\_sterren\] in another email action, such as the resolution notice. Then switch the *Ask for feedback* trigger off, otherwise the requester gets two requests.

## What does the requester see?

1. They get the email and click the number of stars.
2. The feedback page opens without logging in, with the question *How satisfied are you?* and the chosen number of stars. They can still change the stars.
3. They fill in **Your comment** (required for a low score, as configured) and click **Send feedback**.

Feedback can only be given once per ticket. If the requester opens the link again, they see the rating they already gave. The link works until 7 days after the email; after that they see *This link has expired*.

## Where do you see the feedback?

- **On the ticket** – a **Feedback** block with the stars, the comment, the date and which operator the feedback is for. A line such as *Feedback received: 4 of 5 stars (with comment)* is added to the timeline, visible to operators only.
- **In the Star parade** – an overview of all tickets with feedback, with the filters **Feedback for** (*Me* or *All operators*) and **Stars** (for example *1 to 3 stars*). Add *Star parade* to your sidebar to open it.
- **On the operator card** – the **Rating** field with the average and the number of ratings, for example *4.3 ★ (12 ratings)*.

The feedback counts for the operator who had the ticket at the moment the feedback request was sent.

## Common problems

- **No feedback emails are sent** – the trigger does not work retroactively. Tickets that had already been resolved for more than 7 days when you switched it on don't get a request. Also check that the *Ask for feedback* trigger and the *Feedback request* email action are active.
- **A ticket was reopened** – as long as the ticket is not resolved, no request is sent. When it is resolved again, the new date counts.
- **The requester sees This link does not work** – the link was not opened in full, or a newer request was sent later for the same ticket. Only the link from the latest email works.

## See also

- [Set up triggers and conditions in Automations](/automations/triggers-and-conditions)
- [Create email actions: email templates with fields](/automations/email-actions)
- [Set up the ticket confirmation and resolution notice to the requester](/automations/confirmation-and-resolution-mail)
- [Finding your way in TicketFox: main menu, sidebar and tabs](/getting-started/navigating)
