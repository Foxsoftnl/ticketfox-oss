---
title: "Create email actions: email templates with fields"
description: "How to create an email action: an email template with recipient, subject and message, with fields such as [Naam_aanmelder] that are filled in automatically."
source: "actiebeheer-e-mailacties"
---

# Create email actions: email templates with fields

An email action is an email template. You define who the email goes to, what the subject is and what it says. Fields in square brackets, such as \[Naam\_aanmelder\] or \[Meldingnummer\], are filled in with the ticket's details when the email is sent. You use an email action automatically (linked to a trigger), manually (as a template under *Mail to requester*) or both.

## Before you start

- You need the **Automations (email actions and triggers)** permission in your permission group (part of Administration): *Read* to view, *Create* for new email actions and triggers, *Write* to change and link them, *Archive* to clean them up. Usually the application administrator has this.

## Creating an email action

1. In Automations, go to the **Action explorer** and click **New email action**.
2. Fill in a **Name**. A handy format is *What → To whom*, for example *Waiting for customer → Requester*.
3. Set up the **Available** block (see below).
4. On the right, fill in **To**, optionally **CC**, and the **Subject**.
5. Write the message. Add fields via **Insert fields** (see below).
6. Check the result with **Example**.
7. Click **Save**. Then link the email action to a trigger if it should be sent automatically.

## The Available block

- **Active** – only active email actions are sent and offered as templates.
- **Available in "Email to requester" on the ticket** – the email action is a manual template. Operators choose it in a ticket's email screen. Even without this checkbox, the email action can be linked to a trigger. In the Action explorer you find these templates with the *Manual (Email to)* filter.
- **First-line** and **Second-line** – which tickets the email action applies to.

Under **Triggers** you see how many triggers the email action is linked to. On the **Triggers** tab of the card you link it to triggers. If it isn't linked anywhere, it can only be used manually.

## From, To, CC and Subject

- **From** – empty means the sender from the email settings. Only enter a different address if your mail server is allowed to send from that address.
- **To** and **CC** – a field such as \[E-mail\_aanmelder\] or \[E-mail\_behandelaar\], a fixed address such as `servicedesk@yourorganisation.com`, or a combination. Separate multiple addresses with a comma or semicolon.
- **Subject** – for example *Ticket \[Meldingnummer\]: \[Korte\_omschrijving\]*.

An email action with \[E-mail\_aanmelder\] in To or CC counts as an email to the requester. All others are internal emails, for example to the operator or the service desk. An internal email is never sent to the operator who made the change themselves.

## Inserting fields

First click in the box where the field should go (To, CC, Subject or the message), then click a field under **Insert fields**. Hover over a field to see what it means. You can also just type a field, with the square brackets.

The field names are the same in every language, so you always type them as shown below.

| Field | What it shows |
| --- | --- |
| \[Meldingnummer\] | Ticket number |
| \[Korte\_omschrijving\] | Short description of the ticket |
| \[Naam\_aanmelder\] | Name of the requester as on the ticket |
| \[Voornaam\_aanmelder\] | First name of the requester |
| \[Volledige\_naam\_aanmelder\] | Name of the requester in normal order, for example Jos Alblas. Handy for the salutation. |
| \[E-mail\_aanmelder\] | Email address of the requester |
| \[Telefoon\_aanmelder\] | Phone number of the requester |
| \[Organisatie\_aanmelder\] | Organisation of the requester |
| \[Vestiging\_aanmelder\] | Site of the requester |
| \[Status\] | Status |
| \[Prioriteit\] | Priority |
| \[Urgentie\] | Urgency |
| \[Impact\] | Impact |
| \[Soort\_melding\] | Ticket type |
| \[Soort\_binnenkomst\] | Entry type, such as portal, email or phone |
| \[Categorie\] | Category |
| \[Subcategorie\] | Subcategory |
| \[Streefdatum\] | Target date with time |
| \[Aanmelddatum\] | Date and time the ticket was logged |
| \[Datum\_gereed\] | Date the ticket was resolved |
| \[Behandelaarsgroep\] | Operator group |
| \[Behandelaar\] | Name of the operator |
| \[Voornaam\_behandelaar\] | First name of the operator; without an operator, the first name of whoever sends the email |
| \[E-mail\_behandelaar\] | Email address of the operator |
| \[Object\] | The asset on the ticket: ID and name |
| \[Aangemaakt\_door\] | Who created the ticket: the operator, or the requester themselves via portal or email |
| \[Gewijzigd\_door\] | Who last changed the ticket |
| \[Verzoek\] | The requester's request, with formatting |
| \[Laatste\_actie\] | The last action visible to the requester |
| \[Laatste\_actie\_intern\] | The last action, even if it is only visible to operators. Only use this in emails to operators. |
| \[Link\_melding\] | Link to the ticket in TicketFox (for operators) |
| \[Link\_portaal\] | Link to the ticket in the self-service portal (for requesters) |
| \[Omgeving\] | Name of your environment |
| \[Feedback\_sterren\] | Five clickable stars for customer satisfaction |
| \[Feedback\_link\] | Link to the feedback page |

For emails on asset triggers there are also asset fields:

| Field | What it shows |
| --- | --- |
| \[Asset\_ID\] | ID of the asset |
| \[Middelsoort\] | Asset type of the asset |
| \[Samenvatting\] | Summary of the asset |
| \[Toegewezen\_aan\] | Person, site or organisation the asset is assigned to |
| \[Naam\_persoon\] | Name of the assigned person |
| \[E-mail\_persoon\] | Email address of the assigned person |
| \[Organisatie\_asset\] | Organisation of the asset |
| \[Link\_asset\] | Link to the asset card (for operators) |
| \[Gewijzigd\_door\] | The operator who made the change |
| \[Link\_overeenkomst\] | Link to sign an agreement in the self-service portal (for the agreements trigger from Contract management) |

Good to know:

- If a field is empty on the ticket, that spot in the email stays empty. A salutation like *Dear \[Voornaam\_aanmelder\],* then neatly becomes *Dear,*.
- A field with a typo, for example \[Naam aanmelder\] with a space, is not filled in and stays in the email literally. Check it with Example.
- In \[Verzoek\] and \[Laatste\_actie\], a mention of an operator (with @) only shows their first name.
- \[Feedback\_sterren\] and \[Feedback\_link\] create a feedback link for the ticket when the email is sent. See [Customer satisfaction: ask requesters for feedback with stars](/automations/satisfaction).

## Formatted text or your own HTML

- With **Use the default email template for this email** ticked, you write the message as formatted text. It automatically gets the house style of your emails. If the house style changes, all emails follow. This is the recommended choice.
- If you untick it, you get your own HTML design. You start with the house style of your emails with your message in it and edit the HTML code. On the right you see the result straight away. This email no longer follows the house style.
- If you tick it again, TicketFox asks *Use the default email template?* Your own design is dropped; the message itself stays.

## Example

Below the message, enter a ticket number and click **Example**. If you leave it empty, TicketFox uses the newest ticket. You see To, Subject and the email as the recipient gets it, with the fields filled in. The example doesn't send anything. Save first if you want to keep the result.

## Common problems

- **The message cannot be empty.** – write a message before you save.
- **The example shows (empty) under To** – the field in To is empty on this ticket, for example because the requester has no email address. Such an email is recorded as not sent when it is sent.
- **The template is not offered under Mail to requester** – switch on *Active* and *Available in "Email to requester" on the ticket* and check the line.

## See also

- [Automations: sending email automatically for tickets and assets](/automations/how-automations-work)
- [Set up triggers and conditions in Automations](/automations/triggers-and-conditions)
- [Send an email from a ticket](/email/send-from-ticket)
- [Customise the email house style](/automations/email-branding)
