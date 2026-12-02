---
title: "Contract management: contracts, reminders and renewal"
description: "Register contracts with an end date and notice period, get a reminder ticket in time and renew a contract with one click."
source: "contractbeheer"
---

# Contract management: contracts, reminders and renewal

Contract management is off by default. Turn it on via **Settings → Functional settings → Features (on/off)** and then give your permission group the permissions for contracts.

With Contract management you register contracts, such as maintenance contracts, licences and hosting. TicketFox keeps track of the end date and notice period and creates a ticket in time, so you can renew or cancel. Renewing takes one button; the new end date is recorded in the history. Agreements for loaned assets are also part of Contract management; see [Agreements for loaned assets: signing, handing out and taking back](/assets/agreements).

## Before you start

- The **Contract management** feature must be on: **Settings → Functional settings → Features (on/off)**.
- For contracts you need the permission **Contracts**; for the default settings, the permission **Contract management settings** (the Contract management part of the permission group).

## Where to find it

Open the main menu and choose **Modules**. The **Contract management** block contains, among other things, **Contracts**, **Expiring soon**, **Contract** (new) and the settings.

In the overview, under **Status**, choose between **All contracts**, **Expiring soon** (by default within 90 days), **Expired** and **Active (not expired)**. Expired contracts are shown in red. You view archived contracts with the archive filter. With the **Type** filter you choose, for example, only purchase or sale. At the bottom of the overview you see the costs per type, converted to a year. Below the list you see the main details of the selected contract, the last reminder and the attachments. How many days *soon* is, you set under **Settings → Module settings → Contract management → General**, *"Expires soon": end date within (days)*.

## Registering a contract

1. Click **New contract**.
2. On the left, fill in: **Name**, **Number / reference** and **Type**. For a purchase contract, fill in the **Supplier**, the **Organisation** and your **Contact person** at the supplier. For a sales contract, the **Customer (organisation)** and the **Customer contact person**. Optionally an **Explanatory note**.
3. On the right, under **Term**, fill in the **Effective date** and **End date**, how many months the contract runs on when renewed (**Renew by (months)**) and the **Notice period** in months or days (under **Unit**).
4. Under **Costs**, fill in the amount and the period (per month, per quarter, per year or one-off).
5. Click **Save**. After that you can add **Attachments**, such as the signed contract or an invoice. Choose the type for each attachment. Under **Links** you link tickets, changes, problems, objects and persons.

Below the name of the contract you see the status, the end date, the **Cancel before** date and when the reminder will come. The notice date is the end date minus the notice period.

## Purchase and sale

With **Type** you indicate what kind of contract it is. There are two types by default:

- **Purchase** – you are the customer, for example a licence or hosting. The reminder asks you to renew or cancel.
- **Sale** – you supply to a customer, for example a maintenance contract. There is no supplier. The reminder asks you to offer the customer a renewal or adjust the price, with the customer's contact person as the requester. On tickets from that customer, the contract is shown as a suggestion.

You can add or rename types yourself under **Settings → Module settings → Contract management → Lookup lists → Contract type**. There, tick *Sale (we supply to a customer)* for types where you are the supplier. You set the attachment types (by default Contract, Invoice and Other) under *Attachment type (contracts)*.

## Reminder

Before the notice date, TicketFox creates a ticket, for example "Cancel or renew contract before 28-02-2027: Server maintenance". If the contract has no notice period, the reminder comes before the end date. The ticket contains the contract details with a link to it, and the target date is the notice or end date.

- **Days in advance** – how many days beforehand. Empty = the default from the settings.
- **Operator group** and **Operator** – who receives the ticket. Empty = the default group from the settings.
- There is one reminder per end date. After renewal there will be another one for the new end date.

You set the defaults under **Settings → Module settings → Contract management → General**: **Reminder (days in advance)** (default 60), the **Line of the reminder ticket** and the **Operator group**.

You see all tickets for a contract, including the reminders, under **Links → Tickets**.

## Renewing

1. Open the contract and click **Renew**.
2. The **Renew contract** window suggests a new end date: the current end date plus one term. Adjust the date if needed.
3. Click **Renew**.

The end date changes, and the **History** tab shows "Renewed from … to …", with who did it and when.

## Renewing automatically

Tick **Renew automatically** for contracts that run on tacitly. The day after the end date, TicketFox renews the contract by one term by itself. The history then shows "Renewed from … to … (automatic)".

For a contract that renews automatically, a reminder only comes if there is a notice period: before the notice date, the last moment to cancel. Without a notice period, nothing needs to happen and no ticket is created.

## Links

Under **Links** on the contract you find everything that belongs to it: tickets, changes, problems, objects and persons, such as the users of a licence. Click a row to open the card. Use **Link** to add something; you can also unlink again. Reminder tickets are added here automatically.

On a ticket, you link a contract in the **Object/location** block, under **Contract**. Search for the contract and click **Link**. At first you only see the contracts of the requester's organisation; with **Show other contracts** at the bottom of the list you see all contracts. On a change or problem, this is on the **Links → Contracts** tab.

## Contracts on other cards

- **Person card** and **organisation card** – under **Links → Contracts** you find the contracts of that person (as contact person or involved person) or organisation.
- **Asset card** – linked contracts are in the **History** block: current contracts under *Current events*, expired contracts under *Past events*.
- **Supplier card** – the **Contracts** tab shows the contracts with this supplier.

## Common problems

- **Contracts are not in the menu** – the Contract management feature is off, or you do not have the Contracts permission.
- **No reminder is created** – the contract has no end date, is set to renew automatically without a notice period, or is archived.
- **"Choose a date after the current end date"** – when renewing, the **New end date** must be later than the current one.

## See also

- [Turning features (modules) on or off](/getting-started/modules)
- [Creating, assigning and linking assets](/assets/create-and-link)
- [Permission groups: deciding who can do what](/people/permission-groups)
- [Agreements for loaned assets: signing, handing out and taking back](/assets/agreements)
