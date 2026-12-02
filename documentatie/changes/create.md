---
title: "Creating a change: simple or extended"
description: "When to use a simple or an extended change, how to create one (also from a ticket, a problem or the portal) and what is on the change card."
source: "wijzigingen-aanmaken"
---

# Creating a change: simple or extended

With change management you record what changes in your IT environment, who approves it and when it is carried out. TicketFox has two kinds of change. A **simple change** is meant for small, predictable adjustments, such as extra permissions or a standard installation. You use an **extended change** for larger projects with several phases, activities and approvals, such as replacing a server or introducing a new application.

## Before you start

- The *Change management* feature is on (Settings → Functional settings → Features (on/off)). See [Turning features (modules) on or off](/getting-started/modules).
- In your permission group, under **Change management**, you have the permission *Create* on **Changes (change operator)**. To edit an existing change you need *Write*.
- If you often work with the same kind of change, create a change template first. See [Creating change templates](/changes/templates).

## Simple or extended?

| Kind | Phases | Suitable for |
| --- | --- | --- |
| Simple change | Request phase → Execution → Concluded | Small, fixed adjustments. You finish them with the **Started**, **Implemented** and **Concluded** tick boxes. |
| Extended change | Request phase → (Acceptance → Acceptance evaluation) → Execution → (Evaluation) → Concluded | Larger projects. Each phase is approved before the next one starts. You turn the phases in brackets on or off per change. |

A change that does not go ahead is **Rejected**. How the phases work is explained in [Approving, rejecting or reopening the phases of a change](/changes/phases-and-approval).

## Step by step

1. Choose Main menu (TicketFox logo) → **New ▸ Change** for a simple change. Through Main menu → **Modules** → **Change management** you choose under *New* between **Simple change** and **Extended change**.
2. At the top of the card you can still switch the kind as long as the change has not been saved.
3. Choose a **Template** if you like. The card is then filled again with the template's details. You only see templates of the chosen kind.
4. Fill in the **Applicant** and the **Brief description** (required) and describe in the **Requested change** field what needs to be done.
5. Under *Change details*, fill in the **Type**, **Category** and **Subcategory**. In an extended change you also set **With acceptance phase** and **With evaluation phase** here.
6. Under *Object/location*, choose the **Object** or the **Site** the change is about.
7. Under *Planning*, fill in **Impact** and **Urgency**. The **Priority** then follows from the priority matrix. Turn on **Emergency change** for an urgent change; it gets a red label and is shown in red in the change calendar. Choose the **Coordinator**.
8. In a simple change you also fill in the **Planned start date** and **Planned implementation date**, or tick **ASAP** if there is no fixed date. In an extended change the planning dates are on the **Management** tab.
9. Click **Save**. The change gets a number and is in the *Request phase*.

## The tabs of the change card

- **General** – applicant, details, planning, handling, the request and the timeline with actions.
- **Activities** – the change activities, grouped by phase in an extended change. See [Change activities and authorisations](/changes/activities).
- **Gantt chart** – extended changes only: the activities as bars over time. Drag a bar to move it, or drag its right edge to change the duration.
- **Management** – dates of request, authorisation, implementation and evaluation, **Authorisation by** (the operator group or operator who may approve), time spent and costs, and **Remarks**.
- **Phase history** – every phase transition, with who approved, rejected or reopened it, in which role and when.
- **Links** – tickets, problems and known errors, knowledge articles, activities and appointments.
- **Impact/Risk/Communication** – internal and external stakeholders, **New application**, risks, communication and the fallback scenario.
- **Test and acceptance** – the test method followed, who tested, how and by whom it was accepted, and whether there are known errors.

An administrator decides which fields are visible or required. See [Setting up change management: general, fields and lookup lists](/changes/settings).

## A change from a ticket

If a ticket turns out to require a change, create the change from the ticket:

1. Open the ticket and choose **Create** → **Simple change** or **Extended change**. You can also do this on the **Links → Changes** tab of the ticket with **New simple change** or **New extended change**.
2. The new change takes over the brief description, requester, category, subcategory, impact, urgency, priority and object of the ticket. The ticket's request goes into the request, with the line *Copied from ticket …*.
3. Save the change. The ticket is linked with the relation *Solved*; the ticket's timeline shows *Being resolved by change …*.

## A change from a problem

On a problem, choose **Create** → **Simple change** or **Extended change**. The change takes over the brief description, category, subcategory, impact, urgency, priority, object and problem description, with the line *Created from problem …*. After saving, the problem is linked as *Solved by this change*.

## A change from the self-service portal

A form in the self-service portal can create a **simple change** when it is submitted, for example for extra permissions. On the form you choose the type, category, operator group, coordinator and change template the change gets. If the manager has to approve first, TicketFox creates an authorisation activity *Approval by line manager* in the request phase. After approval the change moves on to *Execution*; after rejection the change is rejected.

The applicant sees the change in the portal under **My requests**, with the status, phase, type and planned date.

## Archiving

Use **More → Archive** to remove a change from the overviews. You need the *Archive* permission for this. An archived change is read-only. Use **More → Unarchive** to bring it back.

## Common problems

- **"Enter a brief description."** – the brief description is always required.
- **A field has a red asterisk or gives a message such as "Fill in …"** – that field has been made required in the settings.
- **The Create menu on the ticket does not show a change** – you do not have the *Create* permission on Changes, or the Change management feature is off.
- **The template is not in the list** – the template belongs to the other kind of change or has been archived.

## See also

- [Approving, rejecting or reopening the phases of a change](/changes/phases-and-approval)
- [Change activities and authorisations](/changes/activities)
- [Linking tickets, problems and knowledge articles to a change](/changes/links)
- [Creating change templates](/changes/templates)
- [Creating services and forms in the self-service portal](/self-service-portal/services-and-forms)
- [Manager approval for requests](/self-service-portal/manager-approval)
