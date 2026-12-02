---
title: "Escalating or de-escalating a ticket"
description: "Passing a first-line ticket on to the second line or moving it back to the first line, optionally with a reason, and what happens to the operator group and target date."
source: "meldingen-escaleren"
---

# Escalating or de-escalating a ticket

If the service desk cannot solve a ticket itself, you escalate it: the first-line ticket becomes a second-line ticket for an operator group with more expertise. If a second-line ticket belongs with the first line after all, you de-escalate it. The ticket number, the timeline and the attachments simply stay with the ticket.

## Before you start

- To escalate you need the *Escalate / de-escalate tickets* permission (write), plus *Second-line tickets* (create).
- To de-escalate, *Escalate / de-escalate tickets* (write) is enough.
- Without these permissions you don't see the button. A sub-ticket is always second-line and doesn't have the button either.

## Step by step

1. Open the ticket and click **Escalate** at the top (or **De-escalate** for a second-line ticket).
2. The **Handling** block expands. If the current operator group doesn't fit the new line, the operator group and operator are cleared.
3. Choose an **Operator group** for the new line and optionally an **Operator**.
4. If your environment asks for a reason, choose a reason from the list under **Escalation reason** (or **De-escalation reason**).
5. Optionally type an action explaining what has already been done.
6. Click **Save**. Only then is the ticket actually moved to the other line; until then nothing has changed.

After saving, the timeline shows a line such as *Escalated to second line (Network management): Specialist knowledge needed*. On the **Information** tab, under **Escalation**, you see whether the ticket was escalated, the reason, who did it and when.

## Having a reason chosen

1. Go to **Settings → Module settings → Ticket management → General**.
2. Under **Functionality** turn on **Ask for reason for escalation** and/or **Ask for reason for de-escalation**.
3. Fill in the reasons under **Ticket management → Lookup lists → Reasons for escalation** and **Reasons for de-escalation**.

If the question is turned on, the reason is mandatory. You cannot save without a reason.

## What happens to the target date?

You decide that under **Ticket management → General**, block **Planning**, with **Duration when (de-)escalating**:

- **Leave as is** – the duration and target date stay as they are.
- **Clear** – the duration and target date are cleared.
- **Default value** – the ticket gets the duration you choose next to it.
- **Again via priority (duration of the new line)** – the duration that belongs to the priority, for the new line.

If you change the target date yourself while escalating, your target date is kept.

If time registration is on with the question *When escalating and de-escalating*, TicketFox also asks for the time spent when you save. See [Registering time spent and asking for it](/tickets/time-spent).

## Common problems

- **Enter a reason for the escalation.** (or de-escalation) – Choose a reason in the Handling block.
- **Choose an operator group.** – The group was cleared when (de-)escalating. Choose a group for the new line.
- **This operator group does not handle second-line tickets.** – The group doesn't have the task for this line. Choose another group.
- **You are not allowed to escalate or de-escalate tickets.** – Ask your administrator for the *Escalate / de-escalate tickets* permission.

## See also

- [The ticket card: requester, details, planning and handling](/tickets/ticket-card)
- [Operator groups and automatic assignment](/people/operator-groups)
- [Priority matrix and durations (SLA)](/tickets/priority-matrix)
- [Permission groups: deciding who can do what](/people/permission-groups)
