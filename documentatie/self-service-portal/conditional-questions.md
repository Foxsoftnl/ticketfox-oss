---
title: "Show questions only for a certain answer, and urgency or impact per choice"
description: "Make a portal form smarter: show a question only when an earlier choice has a certain answer, and let a choice set the urgency or impact of the ticket."
source: "portaal-voorwaardelijke-vragen-en-urgentie-per-keuze"
---

# Show questions only for a certain answer, and urgency or impact per choice

A form in the self-service portal does not have to show the same questions to everyone. With **Only show if**, a question only appears when the requester picks a certain answer to an earlier choice question. With **Urgency of the card (per choice)** or **Impact of the card (per choice)**, the answer determines how serious the ticket is. That way "Can you still work? No" automatically gets a higher urgency.

## Before you start

- You need the **Self-service portal: services and forms** permission (write).
- For urgency or impact per choice, the urgencies and impacts must exist. How they determine the priority together is explained in [Priority matrix and durations (SLA)](/tickets/priority-matrix).

## Where to find it

Main menu (TicketFox logo) → **Modules → Self-service portal → Services and forms** → the service → the form. Click a question in the preview; its properties then appear on the right.

## Show a question only for a certain answer

1. Make sure there is a *Dropdown list* or *Radio buttons* question **above** the question, with the choices you need, for example "Is this about a new employee?" with Yes and No.
2. Click the question that should only appear sometimes.
3. Under **Only show if**, choose the choice question. By default this is set to *Always show*.
4. Below that, choose the choice, for example *is "Yes"*.
5. Click **Save**.

- You can only choose from choice questions that are higher up in the form.
- A hidden question is never required, even if *Required* is on. It only counts once it is visible.
- The answer to a hidden question is not added to the ticket.
- If you later change or delete the choice a question depends on, check that *Only show if* is still correct. A condition with a choice that no longer exists is removed when you save; the question is then always shown.

## Let urgency or impact depend on a choice

1. Click a *Dropdown list* or *Radio buttons* question, for example "Can you still work?".
2. Under **Use answer as**, choose *Urgency of the card (per choice)* or *Impact of the card (per choice)*.
3. Every choice is listed under **Urgency per choice** (or **Impact per choice**). Choose a value from the list for each choice, for example No = High, Partly = Medium.
4. Click **Save**.

A choice without a value uses the urgency or impact the form fills in itself (under *Fills in on the card*). TicketFox calculates the priority from urgency and impact, as for any ticket.

## Other ways to use an answer

| Use answer as | For which questions |
| --- | --- |
| Only in the request (question + answer) | All questions (default) |
| Short description of the card | Text line, Dropdown list, Radio buttons, My item, Colleague |
| Text at the top of the request | Text line, Open question |
| Object of the card | My item |
| Urgent (emergency change / highest urgency) | Tick box |
| Urgency or Impact of the card (per choice) | Dropdown list, Radio buttons |

All answers are always added to the request of the card as a list as well.

## Example

1. Radio buttons "Can you still work?" with Yes, Partly and No, used as *Urgency of the card (per choice)*.
2. Open question "What isn't working?", *Only show if* "Can you still work?" *is "Partly"*.

## Common problems

- **I don't see Only show if** – there is no choice question above this question, or the question is a Heading or Information text. Move the question below the choice question (**Alt+↓**).
- **Urgency per choice is not in the list** – this is only possible for a Dropdown list or Radio buttons.
- **The ticket still gets the normal urgency** – no value was chosen for that choice, or the requester ticked *Urgent*; urgent always gives the urgency with the highest priority.

## See also

- [Create services and forms in the self-service portal](/self-service-portal/services-and-forms)
- [Priority matrix and durations (SLA)](/tickets/priority-matrix)
- [Customise the portal's ticket form (Create ticket)](/self-service-portal/ticket-form)
