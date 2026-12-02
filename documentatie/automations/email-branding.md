---
title: "Customise the email house style"
description: "How to change the layout around all emails from TicketFox, or restore the default layout."
source: "actiebeheer-huisstijl-email"
---

# Customise the email house style

All emails with formatted text get the same layout: a header with the name of your environment, the message and the ticket number at the bottom. By default TicketFox uses its own clean layout in your environment's brand colour. If you want your own design, for example with a logo and a fixed footer, you create a custom layout in HTML.

## Before you start

- You need the **Automations (email actions and triggers)** permission in your permission group (part of Administration), with *Write* to change triggers and email actions. Usually the application administrator has this.
- For a custom layout you need basic knowledge of HTML. Email programs support less than a browser; use tables and simple formatting.

## What does the layout apply to?

- All email actions with **Use the default email template for this email** ticked.
- Emails an operator writes themselves from a ticket.
- Not email actions with their own HTML design: they use their own layout.

The brand colour in the default layout follows automatically when you change your environment's branding. See [Set up branding: logo, colour and login screen](/getting-started/branding).

## Creating a custom layout

1. In Automations, go to the **Email house style** tab.
2. Click **Create custom layout**. The default layout appears as HTML code, so you can use it as a starting point.
3. Edit the code. On the right you see a preview with a sample message straight away.
4. Put `[Inhoud]` where the message should go. This is required.
5. Click **Save**.

In the layout you can also use fields such as \[Omgeving\], \[Meldingnummer\] and \[Korte\_omschrijving\]. They are filled in for each email.

## Back to the default layout

Click **Restore default layout** and confirm with **Delete**. Your custom layout is dropped and all emails use the default TicketFox layout again.

## Emails in dark mode

Emails from TicketFox stay readable when the recipient's email program uses a dark theme. So also test a custom layout in an email program with a dark theme.

## Common problems

- **Put [Inhoud] in the layout where the message should go.** – your custom layout does not contain `[Inhoud]`. Without that spot, TicketFox cannot place the message.
- **An email does not follow the new layout** – that email action has its own HTML design. Tick *Use the default email template for this email* on the email action again.

## See also

- [Create email actions: email templates with fields](/automations/email-actions)
- [Set up branding: logo, colour and login screen](/getting-started/branding)
- [How does TicketFox send email?](/email/how-email-works)
