---
title: "Setting up change management: general, fields and lookup lists"
description: "The change management settings: registration of time and costs, default values for new changes, the status per phase, who may approve phases, visible and required fields, and the lookup lists."
source: "wijzigingen-instellingen"
---

# Setting up change management: general, fields and lookup lists

Every organisation works with changes in its own way. In the change management settings you decide what is on the change and activity card, which values a new change gets and who may approve phases.

## Before you start

- Under **Change management** you have the permission **Change templates and change management settings** (*Read* to view, *Write* to edit).
- The *Change management* feature is on.

## Where to find it

Main menu → **Settings** → **Module settings → Change management**. There you find **General**, **Fields**, **Change numbering**, **Activity numbering** and **Lookup lists**. Through Main menu → **Modules** → **Change management** you find the same settings under *Settings*.

## General

Settings → Module settings → Change management → **General**:

| Block | Setting | What it does |
| --- | --- | --- |
| Registration | Register time spent on changes (time registration) | Shows the Time spent field on the change. On by default. |
| Registration | Register costs on changes | Shows the Costs field. On by default. |
| Registration | Register budget (budgeted time and costs) | Shows Budgeted time and Budgeted costs. On by default. |
| Registration | Activities: register time spent | Shows Time spent on activities. On by default. |
| New changes | Evaluation phase on by default for extensive changes | Whether *With evaluation phase* is on for a new extended change. On by default. |
| New changes | Default coordinator | *The operator who creates the change* (default), a fixed operator, or none. |
| New changes | Default operator group | The group a new change gets. |
| Status per phase | Change request, Acceptance, Acceptance evaluation, Execution, Evaluation | The status a change gets when it enters that phase, also when reopening. By default *New*, *Being handled* and, for Evaluation, *Carried out*. With *— Do not change —* the status stays as it is. |
| Approving phases | The coordinator of the change can approve | On by default. |
| Approving phases | The operator under "Authorisation by" can approve | On by default. |
| Approving phases | Members of the operator group under "Authorisation by" can approve | On by default. |
| Approving phases | Only approve a phase when all activities of that phase are done | On by default. |
| Approving phases | Reason required when rejecting | On by default. |

Operators with the **Change coordinator** permission can always approve and reject, regardless of these settings. A change template takes precedence over the defaults under *New changes*.

## Fields

Settings → Module settings → Change management → **Fields**. For each kind (*Simple change*, *Extended change*, *Activities*) you set per field:

- **Visible** – a hidden field is not on the card, is not saved and is never required.
- **Required** – *Not required*, *Always required* or *Required when closing / completing*. The last option applies when closing the change (or approving the last phase) and when completing or approving an activity.

Fields that are turned off under *General*, such as Costs, cannot be turned on here. With *ASAP*, planned dates are never required.

## Lookup lists

Under **Lookup lists** you manage the selection lists:

- **Change type** – for example Standard, Normal or Emergency.
- **Change status** – with the tick box *Means closed (set when closing)* for the status a concluded or rejected change gets.
- **Activity status** – with the tick box *Means completed*: if you choose that status on an activity, the activity is completed.

Impact, urgency and priority come from the same lists as for tickets. The priority follows from the priority matrix of ticket management.

## Numbering

You set how changes and activities are numbered under **Change numbering** and **Activity numbering**. This works the same as for tickets; see [Changing ticket numbering](/tickets/numbering).

## Common problems

- **A field cannot be ticked under Fields** – it is turned off under Change management → General. Turn it on there first.
- **A status under Status per phase shows "(not in the list)"** – that status does not exist in the Change status lookup list. Add it or choose another one; as long as it is missing, the status does not change.

## See also

- [Approving, rejecting or reopening the phases of a change](/changes/phases-and-approval)
- [Time spent and costs for changes and problems](/changes/time-and-costs)
- [Creating change templates](/changes/templates)
- [Permission groups: deciding who can do what](/people/permission-groups)
- [Priority matrix and durations (SLA)](/tickets/priority-matrix)
