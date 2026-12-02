---
title: "Creating persons, organisations and sites"
description: "How to record persons (requesters), organisations and sites, the most convenient order to do it in and which fields there are. Also: the settings for new persons and automatic numbering."
source: "KI 000033, aanvulling-ki-000033-importeren, relaties-aanvulling-ki-000033-instellingen-personen, relaties-aanvulling-ki-000033-tabbladen-en-managers"
---

# Creating persons, organisations and sites

Persons, organisations and sites together form the basis of TicketFox. A **person** is someone who can report a ticket (requester), a manager, or a colleague who will later become an operator. An **organisation** is the company or department the person belongs to, and a **site** is an address or building of that organisation. If you record this information properly, TicketFox fills it in automatically on a ticket and you can later report per organisation or site.

## Before you start

- You need the permission *Create* on **Persons**, **Organisations** and/or **Sites** (permission group, section Relations).
- Look at the settings for persons first (see below). That is where you decide, among other things, which fields are required and whether persons get a number automatically.

## Where to find it

- Create: main menu (TicketFox logo) → **New ▸ Relations** → *Person*, *Organisation* or *Site*.
- Overviews: main menu → **Overview ▸ Relations**, or main menu → **Modules → Supporting files**.

## Step by step

Work from large to small. Then you can choose the right link straight away on each next card.

1. **Create the organisation.** Only **Name** is required. Fill in whatever else you need: the number field (called *Cost centre* or *Debtor number*, depending on the environment type), **Parent organisation** if the organisation falls under another one, contact details and address. **Country** is filled in with *Nederland* by default. Turn on **Own organisation** for your own company; it is shown with a star in the overview.
2. **Create the site.** Fill in **Name** (required) and choose the **Organisation**. Quicker: open the organisation card and choose **Create → Site at this organisation**; the organisation is then already filled in.
3. **Create the person.** From the organisation card you can do this via **Create → Person at this organisation**. Fill in at least the **Last name** and the number field (*Employee number*, *Customer number* or a name of your own). If automatic numbering is on, leave the number empty. Then choose **Organisation** and **Site**; the Site choice list only shows sites of the chosen organisation.
4. Save the card.

## Fields on the person card

- **General** – name, initials, name prefix, title, **Language** (Dutch, English, German or French) and **Type** (Employee, Customer or Contact person).
- **Contact details** – phone, mobile number, fax and email. The email address is needed for mail and for logging in to the self-service portal.
- **More details** – job title, department, cost centre, network login, **Manager**, **Attention** and two free fields. Under Manager you can only choose persons with the role *Is manager*.
- **Location** – **Organisation** and **Site**.
- **Login** – **Login name** for the operator workspace and the self-service portal (empty = email address; the employee number also works).
- **Self-service portal** – **Access** and what the person sees under *'My requests' shows* and *'My objects' shows*. Only visible when the self-service portal is turned on.
- **Roles** – **Is requester** (can be selected as requester on tickets) and **Is manager** (can be selected as manager, for example for approvals).
- Tabs **Private**, **Contract** and **Notes** – private address, employment and free notes. You can hide Private and Contract in the settings.

Under **Links** you see per card what is attached to it, such as tickets, persons, sites and assets.

## The Create button on a card

On a saved card there is a **Create** button at the top right. You use it to make a new card that is already linked to this card:

- **Organisation** – *Person at this organisation* and *Site at this organisation*.
- **Person** – *First-line ticket* or *Second-line ticket* with this person as requester, and *Operator card* if the person is not an operator yet.

Which options you see depends on your permissions.

## Tabs on the cards

| Card | Tabs |
| --- | --- |
| Person | General, Private, Contract, Notes, Operator, Person groups, Links and History. Under **Links**: Tickets (as requester), Changes (as requester), Appointments, Activities, Objects, Ticket approvals, Change approvals and Employees. |
| Organisation | General, Links and History. Under **Links**: Tickets, Persons, Sites and Assets (assets of the organisation and of its sites). |
| Site | General, Links and History. Under **Links**: Tickets (as site of the requester or of the ticket), Locations, Persons and Assets. |

You only see the tabs you have permissions for and whose feature is turned on. For example, Changes is only there if Change management is on, Objects only with Asset management, and Operator only if you are allowed to view operators. On **History** you see who changed what on the card and when, and which emails were sent from the card.

## Linking from a tab

On a number of tabs you can add cards directly. These are *Persons* and *Sites* on an organisation, *Locations* and *Persons* on a site, and *Person groups* and *Employees* on a person.

- **Link** – opens a window in which you search, tick one or more cards and click **Link**. If, for example, you link persons on the Persons tab of an organisation, those persons get this organisation.
- **New** – creates a new card with this card already filled in. Not for Person groups.
- **Unlink** – the icon at the end of a row removes the link, for example a person from a person group or the organisation of a person. The card itself remains. A location always belongs to a site; you move it by changing the site on the location card.

For this you need the permission *Write* on the cards you link. Tabs without these buttons, such as Tickets, are only an overview. Click the first column or double-click a row to open the card.

## Managers and employees

1. On the manager's card, tick **Is manager** under **Roles** and save.
2. On an employee's card, choose this person under **More details** → **Manager**. A person can't be their own manager.

Quicker for a whole team: open the manager's card, go to **Links** → **Employees**, click **Link** and tick all employees at once. With **New** on that tab you create a new person with this manager already filled in.

On a manager's card you also see the tabs **Ticket approvals** and **Change approvals**: the requests this person had to or has to approve. See [Manager approval for requests](/self-service-portal/manager-approval).

## Settings for persons

Main menu → **Settings** → **Module settings → Supporting files → Persons**:

- **Name display** – how names are shown everywhere (for example first name first or last name first).
- **New persons** – default type, default language, *Is requester* (on by default), access to the self-service portal (off by default) and what 'My requests' and 'My objects' show (own only by default).
- **Checks and tabs** – *Email address must be unique*, show or hide the Private and Contract tabs, and your own names for the two free fields.
- **Fields on the person card** – *Visible* and *Required* per field. Last name and number are always on the card. A hidden field is never required.
- **Automatic numbering** – new persons get a number if the field is left empty. You choose the number of digits, a format with a prefix or suffix (for example `K{#####}`) and the next number.

## More about the settings for persons

- **Permission** – for this page you need the permission *Person settings* (permission group, section Administration).
- **Name of the number field** – in the **Display** block you give the number field a name of your own, for example *Relation number*. Empty = default according to the environment type (*Employee number* or *Customer number*). The name applies everywhere: on the person card, in the overview and when importing.
- **Default type** – the first option, *According to the environment type*, chooses Employee or Customer to suit your environment.
- **Hidden fields** – a field you set to not *Visible* disappears from the card and is not saved. A required field gets a red asterisk on the card.
- **Turning on automatic numbering** – as soon as you save, existing persons without a number get one as well, oldest first. After that, every new person gets a number, including when importing. Under **Example** you see which two numbers will be issued first. A number that already exists is skipped.
- **Error message for Format** – *"Use exactly one sequence number, e.g. {#######} (7 digits), optionally with a prefix such as K{#####}."* Put exactly one block of hash signs between curly brackets in the format.

## Many cards at once: importing

Do you have many persons, organisations or sites to record, for example when moving from another system? Then import them all at once from Excel or CSV via main menu (TicketFox logo) → **Modules → Supporting files** → block **Import**. You first see per row what will happen, and you can undo the import later. Here too, import from large to small: first organisations, then sites, then persons. See [Importing persons, organisations, sites, suppliers and assets from Excel or CSV](/administration/import-from-excel).

## Tips

- A **site** is not the same as a **location**. A site is an address of an organisation; a location is a room within a site, such as an office or server room.
- Is a colleague becoming an operator? Open the person card and choose **Create → Operator card**.
- Archive persons who are no longer active instead of deleting them. Old tickets then stay correct, and with the GDPR settings you can have archived persons anonymised after a set period.

## Common problems

- **"This email address is already in use by …"** – *Email address must be unique* is on and another person already has this address. Look up that person and change one of the two.
- **The manager you want is not in the list** – that person doesn't have the role *Is manager*. Turn it on on their card.
- **The site can't be chosen** – the site belongs to a different organisation than the one you chose. Check the organisation on the site card.

## Sending email from the card

On a person card and an operator card, choose **More → Send email**. The email opens as a tab in TicketFox, in your house style. You choose from:

- **New email** – an empty email with a greeting and your signature.
- **Self-service portal login link** (person) or **Reset link** (operator).
- A **mail template**: every active, manual email action from Automations. Fields of the recipient, such as the first name, are filled in; ticket fields stay empty.

Every email sent appears on the card's **History** tab. An email address on the card doesn't open a mail program; that way all mail goes through TicketFox. You need the permission *Send email from a ticket* for this, and the person must have an email address.

## See also

- [Adding and inviting a new operator](/people/add-operator)
- [Giving requesters access to the self-service portal](/self-service-portal/access-for-requesters)
- [GDPR: anonymising and setting retention periods](/administration/gdpr)
- [Permission groups: deciding who can do what](/people/permission-groups)
