---
title: "Attachments to a ticket"
description: "Adding files and links to a ticket, viewing them, making them invisible to the requester and deleting them, and where to find the original email."
source: "meldingen-bijlagen"
---

# Attachments to a ticket

You can store files with a ticket: a screenshot of an error message, a log file or a quote. Attachments the requester sends by email or through the self-service portal also end up with the ticket. Everything is on the **Attachments** tab.

## Before you start

- To add, change and delete attachments you need write permission on *First-line tickets* or *Second-line tickets*. With read permission only, you can view attachments.
- By default a file may be at most 25 MB. You can add up to 20 files at once.
- Executable files, such as `.exe`, `.bat`, `.msi` and `.ps1`, are refused by default.
- The administrator sets the maximum size and the blocked file types under **Settings → Functional settings → Responsible data use**, block **Attachments**.

## Adding attachments

Go to the **Attachments** tab, sub-tab **Documents**, and:

- click **Upload** and choose one or more files, or
- drag files onto the tab, or
- paste a screenshot while the tab is open.

You add a link to a document elsewhere with **Link URL**: fill in the address and optionally a name, and click **Link**.

You can also add a file from the action field with the paperclip. The file is then added to the attachments and your action contains a link to it. If the action is invisible to the requester, so is the file.

For a new ticket that has not been saved yet, you choose the files on the Attachments tab in advance. They are added when you first save.

## Viewing

Click the name of a file. TicketFox opens images, PDFs and emails in a window on the screen. A linked URL opens in a new browser tab. Click a row to add a **Description** to the document at the bottom.

## Visible to the requester

In the **Visible to requester** column you decide per attachment whether the requester sees it, for example in the self-service portal. Clear the tick for internal documents.

## The original email and the original request

- **Original email** – when a ticket or reply comes in through mail import, TicketFox keeps the complete email. You find it at the bottom of the timeline (for a reply, below that action) and with the attachments. Click it to view the email, with sender, recipients and its own attachments.
- **Original request** – for a ticket submitted through a form in the self-service portal, TicketFox keeps the completed form as a PDF.

Both are invisible to the requester by default. If you have system actions turned off, you don't see the original email in the timeline, but you do see it on the Attachments tab.

## Attachments in the timeline

Attachments sent along with the request are also shown at the bottom of the timeline. Hover over such a line for the buttons:

- **Flag** – highlight as important.
- **Pencil** – view the details (file, type, size, who added it) and turn **Make invisible to requester** on or off.
- **Quotation mark** – put a link to the attachment in the action field.
- **Bin** – delete the attachment.

## Deleting

In the Documents list, click the bin after the attachment and confirm with **Delete**. The **History** tab keeps a record of which attachment was deleted and by whom.

## Email messages

The **Email messages** sub-tab shows all emails sent from the ticket, with date, recipient, subject, status (*Sent*, *Blocked* or *Failed*) and who sent the email. Click a row to read the email.

## Common problems

- **A file may be at most 25 MB.** – The file is larger than the configured maximum size. Make the file smaller or put it in a shared location and use **Link URL**.
- **Files of type .exe are not allowed.** – Executable files are refused for security reasons. Zip the file if you really need it.
- **I don't see the Upload button.** – You don't have write permission, or the ticket is archived.

## See also

- [Actions and the timeline of a ticket](/tickets/actions-and-timeline)
- [Mail import: creating tickets automatically from incoming email](/email/mail-import)
- [Showing or hiding system actions in the timeline](/tickets/system-actions-in-timeline)
- [GDPR: anonymising and setting retention periods](/administration/gdpr)
