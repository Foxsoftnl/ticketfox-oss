---
title: "Agreements for loaned assets: have them signed, hand out and take back"
description: "Have an agreement signed for a loaned asset (for example a loan laptop), with rules per asset type, signing in the self-service portal and handing out and taking back on the asset card."
source: "overeenkomsten"
---

# Agreements for loaned assets: have them signed, hand out and take back

When you lend out a laptop or phone, you often want the person to sign an agreement first. TicketFox prepares that agreement as soon as you assign the asset to someone. The person signs in the self-service portal, and on the asset card you record when the asset was handed out and taken back.

## Before you start

- Agreements are part of Contract management, which is switched off by default. Switch it on via **Settings → Functional settings → Features (on/off)**.
- To work with agreements you need the permission *Agreements (draft, send, register on paper)*. For templates and rules you need *Contract management settings (including templates and rules for agreements)*.

## Set up

1. Create a template via Main menu → **Modules → Contract management → Agreement templates**. Under **Type** you choose *Text* (you write the text in TicketFox) or *PDF file* (see below).
2. Specify when an agreement is required via **Settings → Module settings → Contract management → Agreements**. For each rule you choose the **Asset type**, optionally an **Organisation**, the **Agreement on hand-out** (*None*, *Warn* or *Required*) and the **Template**. A rule for an organisation takes precedence over the rule for all organisations.
3. Under **Bundling** you set within how many minutes assets assigned to the same person are combined into one agreement.

Assigning to a person is always possible. The rule only applies when you click **Hand out** on the asset card: with *Warn* you get a message but you can still hand out, with *Required* you can only hand out once the agreement has been signed.

## Signing in the self-service portal

As soon as an agreement is ready, the person receives an email with a link. At the top of the self-service portal they see *An agreement is waiting for you* with **Sign agreement**. The person:

1. reads the text,
2. ticks **I have read the agreement and I agree**,
3. types their own name,
4. optionally draws a signature with a finger or mouse,
5. clicks **Sign**.

TicketFox records the date and time, the name and the account and creates a PDF. It is stored with the agreement and the person can view it in the portal under **Agreements**.

The email is a trigger in Automations: *Agreement ready to sign*, with the email action *Sign agreement → Person*. Change the text there or switch the email off. The field `[Link_overeenkomst]` puts the link to the agreement in the email.

## Signed on paper

1. Open the agreement and upload the scan under **PDF and scans**.
2. Click **Signed on paper**, enter the name of the person who signed and click **Record signature**.

To send the email again, click **Send agreement**.

## Hand out and take back on the asset card

In the **Assignments** block, each person shows whether the asset has been handed out yet and what the status of the agreement is. If it hasn't been signed yet, you see *Agreement not yet signed*.

- **Hand out** – records that the asset has been handed over, with the date and who did it. With *Required* and no signature this isn't possible yet.
- **Take back** – the asset comes back: the assignment to the person ends. Once all assets of an agreement have been taken back, the agreement becomes *Ended*. The history is kept.

## Overview

Under **Modules → Contract management → Agreements** you find all agreements, with a status filter: *To be signed*, *Signed* and *Ended*. An agreement that hasn't been signed for more than a week is shown in red. On the person card the agreements are under **Links → Agreements**. Once signed, the text is fixed; later changes to the template don't change a signed agreement.

## Your own PDF as the agreement

Already have the agreement as a document? Set **Type** to **PDF file** on the template, save and upload the PDF. In the self-service portal the person reads the PDF in a viewer and signs below it. TicketFox keeps the original unchanged with the agreement, together with a proof of signature (PDF) containing the name, date and time, the signature and a fingerprint (SHA-256) of the document. This way you can always prove which document was signed.

On their profile in the portal, everyone sees their own agreements and the contracts for which they are a contact person or involved party. If something needs to be signed, **Sign** appears at the top of the menu.

## See also

- [Contract management: contracts, reminders and renewals](/contracts/contracts)
- [Create, assign and link assets](/assets/create-and-link)
- [Automations: send emails automatically for tickets and assets](/automations/how-automations-work)
