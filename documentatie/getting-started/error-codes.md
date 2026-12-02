---
title: "Error messages and error codes: what they mean and how to report an error"
description: "What the error page shows, how to read an error code and how to report an error."
source: "foutcodes"
---

# Error messages and error codes: what they mean and how to report an error

If something goes wrong in TicketFox, you see an error page in the tab you were working in. Your other tabs stay open.

## What the error page shows

- **What is going on**, in plain language.
- **The error code**, for example **TF-DB-7F3A9C**.
- **Details to report**: error code, error type, what went wrong, time, address, environment and version. Names and email addresses are not included.

## How to read an error code

An error code has three parts: **TF** (TicketFox), the **error type** and a **unique key** of six characters. With that key, whoever manages your installation can find exactly this error in the server log. Every time an error occurs, it gets a new key.

| Type | Meaning | Explanation |
| --- | --- | --- |
| **DB** | Database | A database command failed. |
| **MAIL** | Email | Sending or fetching mail via the mail server failed. Check the mail settings. |
| **EXT** | External connection | Another service (for example Microsoft or the SSO connection) gave no answer or a wrong one. |
| **FILE** | Files | An attachment or file could not be read or saved. |
| **AUTH** | Login or permissions | Not logged in, session expired, or no permission for this card or action. |
| **NF** | Not found | The card or page does not exist (any more), for example because it was deleted. |
| **VAL** | Input | The details you entered are not valid. |
| **RATE** | Too many requests | Wait a moment and try again. |
| **DOWN** | Unavailable | Maintenance, or the environment is paused. |
| **HTTP** | Request not possible | The action is not possible this way, for example via an expired link or an old tab. |
| **APP** | Application error | An unexpected error in TicketFox itself. Always report these. |

## What you can do

1. Click **Try again**. Often it was a temporary problem.
2. If that does not work, go back with **Go to Home** and try again later.
3. If it keeps happening, or it is an application error (500), click **Create bug report**. A form opens with the error details already filled in. Add what you were doing at that moment (which card or page, which button you clicked and what you had filled in) and send it. The error page shows where that form is located.
4. If that does not work, click **Copy all** and paste the error details into the *Error details* field of the form, or into an email.

Where you report an error depends on your installation. Contact whoever manages your TicketFox installation; if you use ticketfox.cloud, contact ticketfox.cloud support.

For an error about permissions (AUTH) or input (VAL), a bug report usually does not help: ask your administrator for the right permission group, or check what you filled in.
