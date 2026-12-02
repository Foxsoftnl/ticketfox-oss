---
title: "Change activities and authorisations"
description: "Split the work within a change into activities, ask for approval with authorisation activities, complete or skip activities and link them to objects and other cards."
source: "wijzigingen-activiteiten"
---

# Change activities and authorisations

A change often consists of several tasks for different people: preparing a server, informing users, testing. Those tasks are **activities**. If someone has to give permission beforehand, you use an **authorisation activity**. Each activity belongs to a phase of the change and can only be completed once that phase is running.

## Before you start

- Under **Change management** you have the permission **Change activities**: *Create* to add activities, *Write* to update them and *Delete* to delete them.
- The change has been saved.

## Create an activity

1. Open the change and choose **Create → Activity**, or click **New activity** on the **Activities** tab.
2. Fill in the **Brief description** (required) and describe on the right what needs to be done.
3. Under **Planned for phase**, choose the phase the activity belongs to. You only see the phases this change goes through. In a simple change, ordinary activities fall in *Execution*.
4. If the activity has to wait for another one, choose that one under **After activity**.
5. Fill in the **Planned start date** and **Planned end date**, or tick **ASAP**.
6. Under *Handling*, choose the **Operator group** and, if needed, the **Operator**.
7. Click **Save**. The operator, or otherwise the group, gets a notification.

On the **Activity overview** tab of an activity you see all activities of the same change. Use **More → Open change** to go back to the change.

## An authorisation activity: asking for approval

1. On the change, choose **Create → Authorisation activity** or **New authorisation activity**. If the request phase is still running, the authorisation is planned in that phase by default, so the approval is in before execution.
2. Under **Approval needed from**, choose:
    - **One person** – an operator, or a person who decides through the self-service portal (*Person (SSP)*).
    - **Multiple persons** – click **Choose…** and add operators, the operators of an operator group or persons. Then choose **Everyone must approve** or **One approval is enough**.
3. Click **Save**.

As soon as the activity's phase starts, TicketFox asks for approval: an operator gets a notification *Your approval is needed*, a person gets an approval request in the self-service portal. The approvers list shows how many approvals are already in, with each person's decision and explanation.

## Deciding as an approver

1. Open the activity from the notification.
2. Under **Your decision**, fill in an explanation if you like. It is required when you reject.
3. Click **Approved** or **Rejected**.

If one approver rejects, the authorisation is rejected. Otherwise it is approved when everyone has approved, or with *One approval is enough* after the first approval. Open requests in the portal then lapse. The operator and the coordinator of the change get a notification.

If no approvers have been chosen, you record the decision yourself on the activity: under **Decision**, click **Approved** or **Rejected** and save. An explanation you put in the action field is added to the decision.

## Complete or skip an activity

- Tick **Started** when you begin and **Completed** when you are done, and save. If you choose a **Status** that *Means completed*, the activity is completed as well.
- If an activity is no longer needed, tick **Skipped** and fill in the **Reason for skipping**.
- If time registration is on, fill in the **Time spent** (hours:minutes).

Completing, skipping and deciding are only possible once the activity's phase is running. When the activity is done, the operator and the coordinator of the change get a notification. By default you can only approve a phase once all of its activities are done.

## The Activities tab and the Gantt chart

- On the change, the **Activities** tab lists all activities with number, operator, status and planned end date. In an extended change they are grouped by phase, with *← current phase* next to the running phase. An authorisation shows *Awaiting approval*, *Approved* or *Not approved*.
- On the **Gantt chart** tab (extended changes only) you drag a bar to move the activity, or drag its right edge to change the duration. The change is recorded in the timeline of the activity and of the change.

## Linking objects and other cards

- In the **Objects** block on the activity, use **Link object** to link the assets the activity is about. See [Linking objects to problems, change activities and knowledge articles](/assets/link-to-problems-changes-knowledge).
- On the **Links** tab of the activity, use the **Link wizard** to link tickets, problems, changes, knowledge articles and persons. Appointments are shown here too; you link those on the appointment itself.

## Finding activities

- Main menu → **Overview ▸ Changes ▸ Change activities**. Filter by **Operator** (*Assigned to me*, *Me and my groups*, *All activities*) and **Status** (*To do (phase started)*, *Not completed*, *Completed*, *All*).
- The **My tasks** widget on the home page counts, per operator group with the group task Change operator, the activities assigned to you and those not yet assigned to anyone.

## Deleting

Use **More → Delete** to delete an activity. You cannot delete a completed activity. The timeline of the change keeps a record that the activity was deleted.

## Common problems

- **"This activity is planned for the phase "…", which has not started yet."** – approve the current phase of the change first, or plan the activity in the current phase.
- **"Waiting for …"** – the activity under *After activity* is not done yet.
- **"The end date is earlier than the start date."** – adjust the planned dates.
- **"Indicate why you are rejecting."** – an explanation is required when you reject.
- **"A completed activity cannot be deleted."** – set the activity to Skipped instead of deleting it, if that suits.
- **The Approved and Rejected buttons are missing** – you are not an outstanding approver of this activity, or the phase has not started yet (*will be requested as soon as the phase starts*).

## See also

- [Approving, rejecting or reopening the phases of a change](/changes/phases-and-approval)
- [Creating change templates](/changes/templates)
- [Linking objects to problems, change activities and knowledge articles](/assets/link-to-problems-changes-knowledge)
- [Notifications: the bell and browser notifications](/tickets/notifications)
