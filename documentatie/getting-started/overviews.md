---
title: "Configuring overviews: columns, preview and saved views"
description: "Choose which columns an overview shows and in which order, what you see as a preview at the bottom, and set a default configuration or saved view for everyone."
source: "dashboard-overzichten-inrichten"
---

# Configuring overviews: columns, preview and saved views

You can configure overviews in TicketFox yourself, such as tickets, changes, problems, persons, organisations, operators and suppliers. You choose which columns you see, in which order and how wide. At the bottom of the overview there is a **preview** of the selected row; you also choose what it contains. An administrator can also set a **default configuration** for everyone and save **views** that you apply with a single choice.

## Before you start

- Anyone can change their own configuration (tab *Personal*). It only applies to you.
- For the default configuration for everyone and for saved views, your permission group needs the permission **General settings** with *Write* (part of Administration).

## Where to find it

Open an overview, for example via the main menu (TicketFox logo) → **Overview ▸ Persons**. At the top right, next to *Auto refresh*, is the button **Configure overview** (the icon with the sliders).

## Choosing columns

1. Click **Configure overview**. The window *Configure overview* opens.
2. Under **Columns** there are two lists: *Not visible* and *Visible*. Double-click a column to move it to the other list, or select it and use the arrows *Show* and *Hide*.
3. Put the visible columns in the right order: select a column and click *Move up* or *Move down*. The top column is shown on the left of the overview.
4. Click **Save**.

At least one column must be visible.

## Column width and sorting

- **Width** – drag the right edge of a column header. The new width is saved for you straight away.
- **Sorting** – click a column header to sort by it. Click again to reverse the order. Some columns cannot be sorted.

## The preview at the bottom

Select a row in the overview and you see a preview at the bottom with the most important details of that card, without opening it. Without a selection it says *Select a row to see a preview.*

- In *Configure overview*, under **Preview at the bottom**, choose which parts you want to see in the preview and in which order, in the same way as the columns. The preview shows them side by side, at most four per row.
- Drag the edge above the preview to make it larger or smaller. Your browser remembers this height.

## Default configuration for everyone

If you have permission to change general settings, the window has two tabs: **Personal** and **Default settings**.

1. Click the **Default settings** tab.
2. Choose the columns and the preview the way everyone should see them.
3. Click **Save**.

The default configuration applies to everyone who has not configured this overview themselves. Anyone who already has a personal configuration keeps it.

## Back to the default

Click **Restore default setting** at the bottom left.

- On the *Personal* tab, this removes your own configuration. You then see the default configuration of your environment.
- On the *Default settings* tab, this removes the default configuration for everyone. The overview then falls back to the configuration that TicketFox ships with.

## Saved views

A view is a configuration (columns and preview) with a name, for example *Workplace management* or *Only the essentials*. You can choose it in any overview of the same kind. That is especially useful for tickets: there, every overview per line and per operator group has its own configuration.

**Saving a view** (with the permission General settings, Write):

1. Configure the columns and preview in the window.
2. At the top, under **View**, click **Save as view**.
3. Fill in the *View name* (at most 60 characters) and click **Save view**. If a view with that name already exists, it is updated.

**Applying a view** (everyone):

1. Under **View**, choose a view from the list *Choose a saved view*. The columns and preview are filled in.
2. Adjust anything else if needed and click **Save**. On the *Personal* tab it applies to you, on *Default settings* to everyone.

**Deleting a view**: choose it in the list and click **Delete**. Overviews that already use it keep their configuration.

## Tickets per line and per operator group

The overviews of first-line tickets, second-line tickets and the overview of an operator group (for example from the home page) each have their own configuration. If you have not configured an operator group's overview separately, you get the configuration of the line. That way each team can have its own columns, while the rest simply use the general configuration.

## Filtering and refreshing

- **FILTER** – next to the title of the overview. Here you choose, among other things, whether you want to see archived cards: *Active only*, *Archived only* or *Active and archived*. *Clear filters* resets everything.
- **Search** – the search field above the overview. For persons you search by name, email address, phone number, employee or customer number and organisation, among others; an exact number appears at the top.
- **Auto refresh** – the overview refreshes itself when something changes. Click the button to pause this.

## Common problems

- **I do not see the Personal and Default settings tabs, nor Save as view.** You do not have the permission General settings with Write. You can then only configure your own overview.
- **The default configuration does not change anything for a colleague.** That colleague has already configured the overview personally. Ask them to click *Restore default setting* on the *Personal* tab.
- **Save is greyed out.** There is not a single column under *Visible*.
- **A column from a view is missing.** That column does not exist in this overview and is skipped.

## See also

- [Finding your way in TicketFox: main menu, sidebar and tabs](/getting-started/navigating)
- [Permission groups: deciding who can do what](/people/permission-groups)
- [Searching in TicketFox: search modes and searching by number](/getting-started/search)
