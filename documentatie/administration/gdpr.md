---
title: "GDPR: anonymising and setting retention periods"
description: "Automatically anonymise personal data after a set period and have attachments, emails and the audit log cleaned up after a retention period. Also: maximum attachment size and blocked file types."
source: "KI 000042, beheer-aanvulling-ki-000042-portaalgebruik"
---

# GDPR: anonymising and setting retention periods

The GDPR requires that you don't keep personal data longer than necessary. In TicketFox you set this up once under **Responsible data use**. TicketFox then applies the settings automatically **every night**: data older than the period is anonymised or deleted. By default everything is off, except the clean-up of the audit log.

## Before you start

- You need the permission *Write* on **Privacy and data** (section Administration).
- Agree the periods with your privacy officer or DPO and record them in your record of processing activities.
- Look at the **Data storage dashboard** first. It shows how much data falls under the new periods.

## Step by step

1. Go to main menu (TicketFox logo) → **Settings** → **Functional settings → Responsible data use**.
2. Enter the number of months for each row. **0 means never.** The maximum is 240 months.
3. Click **Save**. The periods are applied the following night.

## Protection of personal data (GDPR)

- **Anonymise archived persons after (months)** – counts from the moment of archiving. Name, contact details, login names, private details, date of birth, free fields and notes are erased. The last name becomes *Geanonimiseerd* (Dutch for anonymised) followed by a number. The name and the content of the changes also disappear from the audit log. Active persons are never anonymised. Default 0.
- **Anonymise requester details in closed tickets after (months)** – counts from closing. The link to the requester, the email address and the phone number are erased; the requester name becomes *Geanonimiseerd*. The ticket itself remains, so your reports stay correct. Default 0.

## Retention periods

- **Delete attachments and screenshots of closed tickets after (months)** – counts from closing the ticket. Default 0.
- **Delete sent and received emails of closed tickets after (months)** – counts from closing. Default 0.
- **Delete files of archived persons, organisations and sites after (months)** – counts from archiving. Default 0.
- **Delete audit log entries after (months)** – default **24**.

Tracking portal usage is **off by default**. Turn it on with **Track use of the self-service portal** under Settings → Responsible data use.

- **Delete self-service portal usage (visits per day) after (months)** – TicketFox records per requester per day which parts of the self-service portal were viewed, for the portal usage reports. No IP addresses or browser details are stored. Data older than this period is deleted every night. Default **12**; 0 means never delete. See [Creating and exporting reports](/reports/reports), section Self-service portal usage.

## Attachments

- **Maximum size per attachment (MB)** – default 25 MB, can be set between 1 and 200 MB.
- **Blocked file types** – a list of extensions separated by commas. Default: `exe, bat, cmd, com, js, vbs, ps1, msi, scr`. Files like these can't be added as attachments.

## Tips

- Anonymising and deleting **cannot be undone**. Start with a generous period and shorten it later.
- Anonymising persons only works for archived persons. So archive persons who have left or are no longer customers.
- If you use an acceptance environment, test the periods there first and look at the result the next day.
- After the first night, check on the **Data storage dashboard** whether the numbers have gone down.

## Common problems

- **Nothing has changed after saving** – the task runs at night. Check again the next day.
- **A person has not been anonymised** – the person is not archived, or the period since archiving has not yet passed.
- **An attachment can't be added** – the file is larger than the maximum size or the extension is in the list of blocked file types.

## See also

- [Viewing your environment's data storage](/administration/data-storage)
- [Creating persons, organisations and sites](/people/people-organisations-sites)
- [Acceptance environment: testing without affecting production](/administration/acceptance-environment)
