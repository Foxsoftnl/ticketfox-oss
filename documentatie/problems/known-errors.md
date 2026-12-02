---
title: "Registering a workaround and known error"
description: "Registering a problem as a known error, recording the workaround so operators see and use it on linked tickets, and handling the known error."
source: "problemen-bekende-fout"
---

# Registering a workaround and known error

If the cause of a problem is known but not solved yet, you register it as a **known error**. With a **workaround** you record how users can carry on in the meantime. Operators see that workaround straight away on every linked ticket and can use it as an action with one click.

## Before you start

- You have *Write* on **Problems (problem operator)**.
- The problem has been saved.

## Registering a known error

1. Open the problem and choose **More → Register known error**, or click **Register known error** on the **Known error** tab.
2. The fields on the Known error tab become active. Brief description, category, subcategory, impact, operator group, operator and manager are taken over from the problem where they are still empty. The status becomes the first value in the *Known error status* list.
3. Add what is needed: under *Details* the **Cause**, under *Planning* **Impact**, **Manager**, **Duration** and **Target date**, and under *Handling* the **Operator group**, **Operator** and **Status**.
4. Write the **Workaround** on the right: what the requester or operator can do until the real solution is available.
5. Click **Save**.

The timeline shows *Known error registered*. The problem gets the label *Known error* at the top, and it appears in the **Known errors** overview and highlighted in the **Current problems** widget.

## The workaround on a ticket

- Every ticket linked to the known error shows the *Problem:* block at the top, with the **Workaround** below it.
- Click **Workaround as action** to put the text in the ticket's action field. Adjust it if needed and save the ticket.
- If the problem is not (yet) a known error, the ticket only shows the problem, without a workaround.

You edit the workaround on the **Known error** tab or on the **Additional information** tab; it is the same text.

## Handling the known error

- When the real solution is available, fill in the **Solution** on the Known error tab.
- Under *Handling*, tick **Resolved**, and **Closed** when the known error is completely done. If you choose a **Status** that *Means resolved* or *Means closed*, the boxes are ticked automatically.
- If there are still open linked tickets, TicketFox asks after saving whether you want to resolve or close them with the Closing wizard. The solution of the known error is then already filled in as the action text. See [Resolving and closing a problem with the Closing wizard](/problems/resolve-and-close).

## Withdrawing

If the registration was a mistake, choose **More → Withdraw known error** and save. The timeline shows *Known error withdrawn* and linked tickets no longer show the workaround.

## Settings

You manage the selection lists *Known error cause* and *Known error status* under Settings → Module settings → **Problem management → Lookup lists**. For a status you tick *Means resolved* or *Means closed*.

## Common problems

- **The fields on the Known error tab are greyed out** – the problem is not a known error yet. Click **Register known error** first.
- **The workaround is not shown on the ticket** – the ticket is not linked to this problem, the problem is not a known error, or the workaround is empty.

## See also

- [Creating a problem and linking tickets](/problems/create-and-link)
- [Resolving and closing a problem with the Closing wizard](/problems/resolve-and-close)
- [Creating and publishing knowledge articles in the self-service portal](/knowledge-base/knowledge-articles)
