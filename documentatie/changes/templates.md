---
title: "Creating change templates"
description: "With a change template you fill in fixed details on a new change and create a fixed set of activities and authorisations in one go."
source: "wijzigingen-sjablonen"
---

# Creating change templates

Recurring changes, such as a new employee or a monthly patch round, almost always follow the same steps. In a **change template** you record that fixed way of working once: which details the change gets and which activities belong to it. When you choose the template on a new change, everything is ready straight away.

## Before you start

- Under **Change management** you have the permission **Change templates and change management settings**: *Create* for a new template, *Write* to edit it and *Archive* to archive it.
- Make sure categories, operator groups and the *Change type* lookup list have already been set up.

## Where to find it

Main menu → **Overview ▸ Changes ▸ Change templates**, or Main menu → **Modules** → **Change management** → *Settings* → **Change templates**.

## Step by step

1. Click **Simple template** or **Extended template**.
2. Under *Template*, fill in the **Name** (required). Choose the **Change type** (*Simple* or *Extended*) and, for an extended template, **With acceptance phase** and **With evaluation phase**. Under **Description** you explain what the template is for.
3. Under *Fills in on the change*, fill in what a new change should get: **Brief description**, **Type**, **Category**, **Subcategory**, **Operator group** and **Coordinator**. Put a fixed text or questionnaire in **Request (prefilled)**.
4. Below the activities table, add rows with **Activity** or **Authorisation**. For each row, fill in the brief description and, for an extended template, the **Phase**. Choose the **Operator group**, after how many days the activity starts (**Start after (days)**) and how long it takes (**Duration (days)**). Tick **After previous** if the activity has to wait for the previous activity in the same phase.
5. Put the rows in the right order with the arrows.
6. Click **Save**.

## What happens with a new change

- If you choose this template under **Template** on a new change, the template's details are filled in. A template takes precedence over the defaults from the change management settings.
- When the change is saved, the activities are created, planned from the creation date with the given start day and duration.
- In a simple change, or if the change does not go through a phase, the activities are placed in *Execution*.
- An authorisation from the template has no approvers yet. Choose them on the activity under **Approval needed from**.
- A form in the self-service portal can also use a change template.

## Archiving

You archive a template you no longer use on the template card. It then no longer appears in the selection list on new changes. Existing changes do not change.

## Common problems

- **"Give the template a name."** – fill in the name.
- **"Every activity needs a brief description."** – fill in a description on each row of the activities table, or delete the empty row.
- **The template cannot be chosen on the change** – the template belongs to the other kind of change, or it has been archived.

## See also

- [Creating a change: simple or extended](/changes/create)
- [Change activities and authorisations](/changes/activities)
- [Creating services and forms in the self-service portal](/self-service-portal/services-and-forms)
