---
title: "Approving, rejecting or reopening the phases of a change"
description: "How a change moves through its phases, who may approve or reject a phase (the change coordinator), how to close a change without implementation or reopen it, and how to edit an explanation afterwards."
source: "wijzigingen-fasen-goedkeuren"
---

# Approving, rejecting or reopening the phases of a change

A change moves step by step through a number of phases. The next phase only starts once the current one has been approved. This way you know for sure that nothing is carried out without approval, and afterwards you can see exactly who decided what.

## Before you start

- You have at least the *Read* permission on **Changes (change operator)**.
- To approve or reject phases you must be designated (see *Who may approve*) or have the permission **Change coordinator (approve/reject phases, even when not assigned)**.

## The phases

| Phase | What happens |
| --- | --- |
| Request phase (Change request) | The change is assessed. Approving this phase is the authorisation: the **Authorisation date** is set. |
| Acceptance | Only in an extended change with **With acceptance phase**: the change is first installed and tested on acceptance. |
| Acceptance evaluation | The outcome of the acceptance test is assessed. |
| Execution | The change is implemented. |
| Evaluation | Only in an extended change with **With evaluation phase**: looking back after implementation. When this phase starts, the **Implementation date** is set. |
| Concluded | The change is done. |
| Rejected | The change does not go ahead. |

A simple change only has Request phase, Execution and Concluded. You turn the acceptance and evaluation phases on or off on the **General** tab under *Change details*. Once the change is in that phase or past it, you can no longer untick the box.

The bar at the top of the card shows the phases: green is completed, the current phase is highlighted.

## Who may approve

- Operators with the **Change coordinator** permission can always approve and reject.
- In addition, if this is turned on in the settings: the **Coordinator** of the change, the operator under **Authorisation by** and the members of the operator group under **Authorisation by**. You fill in *Authorisation by* on the **Management** tab.

You set exactly who may do this under Settings → Module settings → Change management → General, block **Approving phases**.

## Approving a phase

1. First save any changes on the card.
2. Click **Approve phase** (or **More → Approve / reject phase…**).
3. The window shows which phase the change moves to. If activities in the current phase are still open, you see them under *Still open in this phase*; click one to open the activity.
4. Fill in an explanation if you like and click **Approve**.

The change moves to the next phase and gets the status that belongs to that phase. Authorisation activities of the new phase now ask their approvers for approval. The timeline gets a line such as *Extended change: Change request approved → Execution*, with your explanation as an action below it.

When you approve the last phase, the change is concluded. Fields that are *Required when closing / completing* must then be filled in.

## Finishing a simple change

In a simple change, tick **Started** and **Implemented** on the **General** tab under *Handling*. You can then tick **Concluded** and save; the change then moves through the remaining phases to Concluded. If you untick Concluded again, the change is reopened.

## Rejecting a phase

1. Click **Approve phase**.
2. Fill in the reason under **Explanation**. By default it is required when rejecting.
3. Click **Reject**.

The change gets the phase *Rejected* and the status that *Means closed*. The reason is shown as an action in the timeline and on the **Phase history** tab.

## Closing without implementation

If a change does not go ahead, for example because it is redundant or was requested twice, choose **More → Close without implementation**. In a simple change that has not been implemented yet, there is also a **Do not carry out…** link next to **Concluded**.

1. Choose a reason: *Redundant*, *No approval*, *Duplicate request*, *Withdrawn by the requester* or *Other reason*.
2. Fill in an explanation if you like. With *Other reason*, the explanation is the reason.
3. Click **Close change**. The change is rejected with the text *Closed without implementation: …*.

You need *Write* on Changes for this.

## Reopening

You can reopen a concluded or rejected change, for example if the implementation causes incidents. You must be allowed to approve.

1. Click **Reopen**.
2. Choose which phase the change goes back to, such as *Execution · Roll back and reimplement* or, in an extended change, *Change request · Reassess and approve*. If a fallback scenario has been filled in, you see it in the window.
3. Fill in the reason (required) and click **Reopen**.

## The phase history and the status per phase

The **Phase history** tab lists every phase transition: from which phase, *Approved by*, *Rejected by* or *Reopened by*, the role (for example *Coordinator*, *Operator group* or *Change coordinator*) and when.

When a phase starts, the change automatically gets a status, also when reopening. You set which status belongs to which phase under Settings → Module settings → Change management → General, block **Status per phase**. In between you can change the status yourself.

## Editing an explanation afterwards

- An **Approved** or **Rejected** decision on an authorisation activity is shown with a green or red icon in the timeline of the activity and of the change. Hover over the explanation and click the pencil (*Edit explanation* or *Add explanation*). Change the text and click **Save**.
- The decision itself always stays; only the text changes. *(edited)* is added after the explanation.
- You can only edit your own explanation. A SaaS Admin can edit any operator's explanation. Nobody can edit a decision made through the self-service portal.
- The explanation given when approving or rejecting a phase is an ordinary action in the timeline. You edit or delete it like your other own actions.

## Common problems

- **The Approve phase button is missing** – you are not the coordinator, not designated under *Authorisation by* and do not have the Change coordinator permission. Or the change is concluded.
- **"Not all activities of this phase are finished yet: …"** – complete or skip the activities listed, or have the authorisation approved. An administrator can turn this check off with *Only approve a phase when all activities of that phase are done*.
- **"First fill in the required fields: …"** – when closing, fields that are *Required when closing / completing* must be filled in.
- **"Give a reason for rejecting."** – fill in the explanation before you click Reject.
- **"You may not approve this phase."** – you do not have (or no longer have) the role to approve.

## See also

- [Change activities and authorisations](/changes/activities)
- [Setting up change management: general, fields and lookup lists](/changes/settings)
- [Creating a change: simple or extended](/changes/create)
- [Permission groups: deciding who can do what](/people/permission-groups)
