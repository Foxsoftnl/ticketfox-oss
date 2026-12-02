---
title: "Customising names and labels in TicketFox"
description: "Overview of the names, texts and field names you can change yourself, so that TicketFox uses your organisation's own words."
source: "beheer-namen-en-labels-aanpassen"
---

# Customising names and labels in TicketFox

Every organisation has its own words: one talks about an employee number, another about a customer number. That is why you can change the names and texts in TicketFox yourself in a number of places. This page gives an overview of what you can change and where.

## Before you start

For each setting you need the matching permission (permission group, section Administration). The permission is listed per item below.

## What you can change

| What | Where (main menu → Settings → …) | Permission |
| --- | --- | --- |
| Company name in the main menu, login screen, portal and reports | Functional settings → General → *Company name* | General settings |
| Name display of persons and operators | Functional settings → General → *Name display* | General settings |
| Title on the operators' home page | Functional settings → Look & feel (branding) → *Home title* | Branding |
| Welcome text on the login screen and text above the SSO button | Functional settings → Look & feel (branding) → block *Login screen* | Branding |
| Name of the number field of persons (such as Employee number or Customer number) | Module settings → Supporting files → Persons → block *Display* → *Name of the number field* | Person settings |
| Names of the two free fields on the person card | Module settings → Supporting files → Persons → *Name of free field 1* and *Name of free field 2* | Person settings |
| The values in choice lists (ticket type, status, closure code, archive reason, …) | The lookup lists under Functional settings and under each module | General settings or the module's settings permission |
| Categories and subcategories | Module settings → Ticket management → Categories and subcategories | Ticket management settings |
| Names of asset types and their fields | Template designer (Asset management) | Template designer and asset management settings |

## Names that depend on the environment type

When your environment was created, it was recorded whether you mainly help your own employees (internal service desk), mainly customers (service provider), or both. A few default names depend on this:

| Field | Internal service desk | Service provider | Both |
| --- | --- | --- | --- |
| Number of a person | Employee number | Customer number | Employee/customer number |
| Number of an organisation | Cost centre | Debtor number | Debtor number |
| Default type of a new person | Employee | Customer | Customer |

- You can change the name of the number field of persons yourself with *Name of the number field* (up to 40 characters). If you leave it empty, the default name from the table applies again. The new name appears on the person card, in the requester block of tickets and in the self-service portal.
- You choose the default type of new persons under *Default type* in the block *New persons* on the same page.
- Does the environment type no longer suit you, for example because you have started helping customers as well? Contact whoever manages your TicketFox installation; if you use ticketfox.cloud, contact ticketfox.cloud support.

## What you can't change

The names of menus, buttons, screens and fixed fields (such as *Short description* and *Request* on a ticket) are fixed. You see them in the language that is set for you. See [Languages](/administration/languages).

## See also

- [General settings: company name, own organisation and name display](/administration/general-settings)
- [Setting up branding: logo, colour and login screen](/getting-started/branding)
- [Managing lookup lists: adding values, ordering, choosing a default and archiving](/administration/lookup-lists)
- [Creating persons, organisations and sites](/people/people-organisations-sites)
- [Setting up asset types (templates) in the template designer](/assets/asset-types)
