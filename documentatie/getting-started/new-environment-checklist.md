---
title: "Checklist: setting up a new TicketFox environment"
description: "The recommended order for setting up a new TicketFox environment, from features and branding to email, the portal and the GDPR. For each step you see where to set it up and which page helps you further."
source: "KI 000013, aanvulling-ki-000013-importeren"
---

# Checklist: setting up a new TicketFox environment

A new environment is easiest to set up in a fixed order. Some steps build on each other: categories refer to operator groups, and target dates depend on working hours and the priority matrix. If you follow this order, you rarely need to go back.

You do not have to do everything at once. You need the steps under *Basics* and *People and permissions* and the first step under *Tickets* to be able to handle tickets. You can set up the rest afterwards.

## Before you start

- You need an operator account with the permissions for the settings you are setting up, such as *General settings*, *Branding*, *Login and security* and *Email settings* (read and write). A SaaS Admin always has these. For the ticket settings you also need *Ticket management settings*.
- Almost everything is under **Main menu (TicketFox logo) → Settings**. Use the search field *Search for a setting…* if you cannot find a page. You can also use **Main menu → Modules**: there, the overviews and settings are grouped per module.
- If you work with an acceptance environment, you can try things there first. On ticketfox.cloud, the hosting arranges an acceptance environment on request. See [Acceptance environment: testing without affecting production](/administration/acceptance-environment).

## Basics

1. **Features on or off** – decide which parts you use, such as Change management, Problem management, Knowledge base, Asset management, Contract management, Tasks, Mobile app and Self-service portal. What is off does not need to be set up. *Settings → Functional settings → Features (on/off)*. See [Turning features (modules) on or off](/getting-started/modules).
2. **General** – the name of your organisation and how names are displayed. *Settings → Functional settings → General*.
3. **Branding** – brand colour, logo, photo and texts on the login screen. *Settings → Functional settings → Look & feel (branding)*. See [Setting up branding: logo, colour and login screen](/getting-started/branding).
4. **Country and language** – time zone, working days, start and end of the working day, public holidays and your own closing days. These determine how target dates are calculated. *Settings → Functional settings → Country and language*. See [Working hours, public holidays and service windows](/tickets/working-hours).

## People and permissions

1. **Persons, organisations and sites** – the requesters and the organisations and sites they belong to. See [Creating persons, organisations and sites](/people/people-organisations-sites).
2. **Operators, operator groups and permission groups** – first create the permission groups (who can do what) and operator groups (who picks up which work). Then create the operators, link them and send the invitations. See [Permission groups: deciding who can do what](/people/permission-groups), [Operator groups and automatic assignment](/people/operator-groups) and [Adding and inviting a new operator](/people/add-operator).

**Transferring existing data** – if you come from another system, export the organisations, sites, persons, suppliers and assets there to Excel or CSV and import them via Main menu → **Modules** → block **Import** (under Supporting files and Asset management), in that order. See [Importing persons, organisations, sites, suppliers and assets from Excel or CSV](/administration/import-from-excel).

## Tickets

1. **Categories, priorities and numbering** – categories and subcategories with a default operator group, the priority matrix with durations and, if you like, your own ticket number format. *Settings → Module settings → Ticket management*. See [Setting up categories and the default operator group](/tickets/categories), [Priority matrix and durations (SLA)](/tickets/priority-matrix) and [Changing ticket numbering](/tickets/numbering).
2. **Email** – choose whether TicketFox sends mail via *Foxsoft mail server (default)*, the default mail server of environments hosted on ticketfox.cloud, or via your own mail server, and set up mail import so that incoming mail automatically becomes a ticket. *Settings → Functional settings → Email settings*. See [How does TicketFox send email?](/email/how-email-works) and [Mail import: automatically creating a ticket from incoming mail](/email/mail-import).
3. **Notifications** – whether operators use the bell and browser notifications, and what is on by default. See [Notifications: the bell and browser notifications](/tickets/notifications).

## Security

1. **Logging in** – password policy, whether two-factor authentication is required, automatic logout and possibly single sign-on. *Settings → Functional settings → Login settings*. See [Login settings: password policy, two-factor authentication and automatic logout](/security/login-settings) and [Setting up single sign-on (SSO) with Microsoft Entra ID](/security/sso-microsoft-entra).

## Self-service portal, knowledge and assets

1. **Self-service portal** – who can log in, how new tickets come in, services and forms, and the home page. See [Turning on and setting up the self-service portal](/self-service-portal/set-up), [Giving requesters access to the self-service portal](/self-service-portal/access-for-requesters) and [Creating services and forms in the self-service portal](/self-service-portal/services-and-forms).
2. **Knowledge base** – create folders and write the first knowledge articles. See [Creating knowledge articles and publishing them in the self-service portal](/knowledge-base/knowledge-articles).
3. **Assets** – set up asset types in the template designer and then register the assets. See [Setting up asset types (templates) in the template designer](/assets/asset-types) and [Creating, assigning and linking assets](/assets/create-and-link).

## Finishing up

1. **Responsible data use** – retention periods and anonymisation under the GDPR. *Settings → Functional settings → Responsible data use*. See [GDPR: setting up anonymisation and retention periods](/administration/gdpr).
2. **Trial run** – create a few test tickets, both by email and via the portal. Check that they reach the right operator group, that the target date is correct and that the emails arrive properly.

## Help with setting up

If you get stuck, contact whoever manages your TicketFox installation; if you use ticketfox.cloud, contact ticketfox.cloud support.

## See also

- [Finding your way in TicketFox: main menu, sidebar and tabs](/getting-started/navigating)
- [Turning features (modules) on or off](/getting-started/modules)
- [Acceptance environment: testing without affecting production](/administration/acceptance-environment)
