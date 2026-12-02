---
title: "General settings: company name, own organisation and name display"
description: "Set which company name TicketFox shows everywhere, which organisation is your own organisation, and whether names are shown as 'Last name, First name' or 'First name Last name'."
source: "beheer-algemene-instellingen"
---

# General settings: company name, own organisation and name display

On the **General** page you record a few basic details of your environment: the name of your organisation as everyone sees it, which organisation card is your own organisation, and how the names of persons and operators are displayed. Preferably set this up straight after starting a new environment.

## Before you start

- You need the permission *General settings* with Write (permission group, section Administration).
- If you want to choose your own organisation, create the organisation card of your own organisation first.

## Where to find it

Main menu (TicketFox logo) → **Settings** → **Functional settings → General**.

## Step by step

1. Open the General page.
2. Fill in the fields (see below).
3. Click **Save** at the top right or press **Ctrl+S**.

## The fields

- **Company name (main menu, portal, login screen and reports)** – the name of your organisation. It appears at the top of the main menu, on the login screens, in the self-service portal, on the home page (if you haven't set your own title), in reports and in the mobile app. Required, up to 150 characters. By default this is the name under which your environment was created.
- **Own organisation** – the organisation card of your own organisation, for example for internal tickets. This organisation gets a ★ after its name in lists. On the organisation card itself you see this in the checkbox *Own organisation*.
- **Name display** – how names are shown everywhere: for persons, operators, requesters and mentions. Choose *Last name, First name* (default) or *First name Last name*. A name prefix goes with the last name.
- **Concurrent editing** – *Show a warning when several operators have the same card open*. When this is on (default), a card shows a bar with the names of colleagues who have the same card open at that moment. That way you avoid working on the same ticket at the same time. If you turn it off, nobody sees who has a card open any more. TicketFox always tells you when someone else has saved a card in the meantime.

## Changing the name display

The name display applies to the whole environment straight away. When you save, the names of all operators are converted immediately as well, so they look the same everywhere in overviews, assignments and mentions. You find the same setting under **Module settings → Supporting files → Persons**, block *Name display*; it doesn't matter where you change it.

## Common problems

- **The old company name is still shown** – refresh the page. On a login screen that was already open, you only see the new name after refreshing.
- **The organisation is not in the list for Own organisation** – the organisation doesn't exist yet or is archived. Create it or unarchive it.
- **The Company name field is red** – it can't be empty.

## See also

- [Customising names and labels in TicketFox](/administration/names-and-labels)
- [Setting up branding: logo, colour and login screen](/getting-started/branding)
- [Creating persons, organisations and sites](/people/people-organisations-sites)
- [Checklist: setting up a new TicketFox environment](/getting-started/new-environment-checklist)
