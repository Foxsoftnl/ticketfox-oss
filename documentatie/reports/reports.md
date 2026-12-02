---
title: "Creating and exporting reports"
description: "View standard reports, build your own report with source, measure, grouping, period and filters, click through to the cards, export to Excel, and save reports or share them with colleagues."
source: "KI 000046, aanvulling-ki-000046-herkomst-en-portaalgebruik, aanvulling-ki-000046-rapportages, aanvulling-ki-000046-rapportages-taken, rapportages-aanvulling-ki-000046-klanttevredenheid, rapportages-aanvulling-ki-000046-metingen-per-bron"
---

# Creating and exporting reports

With Reports you turn your data into overviews and charts: how many tickets come in, what share is resolved on time, where the workload is, or which knowledge articles are viewed most. You start with a standard report or build your own, and you can save, share and export the result.

## Before you start

- You need the permission **Reports** (the Reports part of the permission group): *Read* = view reports, *Create* = save your own reports, *Write* = manage shared reports, *Delete* = delete shared reports.
- You only see sources you have read permission for yourself. If you may only see first-line tickets, only first-line tickets count in reports too.

## Opening reports

Main menu (TicketFox logo) → **Overview ▸ Reports**. On the left you choose between **All reports**, **My reports**, **Shared reports** and **Standard reports**. Use *Search reports…* to quickly find a report by name.

## Standard reports

TicketFox has a range of ready-made reports, including:

- Tickets reported per month, tickets resolved per week, tickets per category, per type, per organisation, per object, per day of the week and per hour of the day.
- Open tickets per operator group and per operator (the current workload).
- Percentage resolved on time per month and per operator group, average duration per category and per priority, time spent per operator group, entry method and closure codes.
- Changes per month, per phase and the duration of changes, and reports on problems, assets and knowledge articles.

The reports on portal usage only show data once **Track use of the self-service portal** is on (*Settings → Functional settings → Responsible data use*); it is off by default.

## Customer satisfaction

If you ask requesters for a rating of 1 to 5 stars after resolving (see [Customer satisfaction: asking requesters for feedback with stars](/automations/satisfaction)), the standard reports for **Tickets** also include:

- **Customer satisfaction per month** – the average number of stars per month.
- **Customer satisfaction per operator** – the average number of stars per operator who received the rating.
- **Distribution of stars** – how often 1, 2, 3, 4 and 5 stars were given.
- **Percentage satisfied per month** – what share of the ratings was 4 or 5 stars.

These reports use the *Feedback date* as their date: the day the requester gave the rating. You can also build one yourself: under **Measure** choose *Average number of stars*, *Number of ratings* or *% satisfied (4 or 5 stars)*, and group or split by *Feedback (stars)* or *Operator (feedback)*. The rating counts for the operator who had the ticket at the time of rating.

## Reports on tasks

If the **Tasks** feature is on and you may read tasks, choose the source **Tasks** for a new report. You count tasks by **starting date** or **completion date** and group or split by operator, operator group, task type, category, status, **completion** (Done, Skipped, Deviation or not completed yet), **state** (to do, planned, past due, completed), completed by, series, completed on time, or a time unit such as the month. As the measure, choose the number of tasks, the percentage completed on time, or the time spent in hours.

Standard reports:

- **Completed tasks per operator** – tasks completed as done or with a deviation, per operator who completed them.
- **Tasks per completion** – per month, how many tasks were completed as done, skipped or with a deviation.
- **Overdue tasks per operator group** – tasks whose end date has passed and that have not been completed yet.

Click a bar or row to see the tasks themselves. Archived tasks are not counted.

## Time spent

If you use time registration, the standard reports also include **Time spent per organisation**, **Time spent per operator** and **Time spent per month**. They count each registration on the day it was made and for the operator who made it. Choose the period, for example **Last month**, and export the result for invoicing. Time on archived tickets is also counted.

You can build your own report with the source **Time spent (tickets)**. There you can also group by operator group, line, category, requester or reason. See [Registering time spent and asking for it](/tickets/time-spent).

## Where tickets come from

These standard reports show through which channel and from whom tickets come in:

- **Origin of tickets** – self-service portal, email, phone and the other entry types, plus tickets created automatically by a contract reminder.
- **Origin of tickets per month** – the same, as a trend per month.
- **Tickets per organisation, per month** – the trend for the organisations with the most tickets.
- **Tickets per site**, **Tickets per department** and **Top requesters** – where and from whom most tickets come.

In your own report on the Tickets source, you can also group or split by **Origin**, **Requester department** and **Portal form**.

## Use of the self-service portal

For anyone with the permission **Self-service portal: settings** (read), there are reports on portal usage:

- **Portal: unique visitors per day** and **per month** – how many different requesters used the portal.
- **Portal: most used sections** – home page, knowledge base and news, services and forms, my tickets, search, my objects, disruptions.
- **Portal: visitors per organisation**.
- **Portal: most used forms** – how many tickets were submitted via each form.
- **Portal: most viewed knowledge articles** – only views in the portal.
- **Portal: search terms without results** – what requesters found nothing for. Good topics for new knowledge articles or extra keywords.

These reports only show totals. You cannot click through to persons. TicketFox counts, per requester per day, which parts of the portal were viewed, without IP address or browser details. If an operator views the portal, that does not count. This data is deleted after 12 months; you set this under **Settings → Functional settings → Responsible data use**, *Delete self-service portal usage (visits per day) after (months)*.

## Building a report

1. Open a standard report and adjust it, or click **New report** and choose the source.
2. Configure the report on the left. The result is updated straight away.
3. Click a bar, point or table cell to see the cards behind it. They open in their own tab.

### The settings

- **Source** – Tickets, Time spent (tickets), Self-service portal (visits), Self-service portal (search terms), Changes, Problems, Asset register, Tasks or Knowledge articles (views).
- **Measure** – what you count or calculate. For tickets: *Number of tickets*, *Average duration (hours)*, *% resolved on time* or *Time spent (hours)*. The duration does not include on-hold time.
- **Group by** – for example category, operator group, operator, organisation, object, or a time division (day, week, month, quarter, year, day of the week, hour of the day).
- **Split by** – a second division that appears as colours in the chart, for example line or priority. At most 8 colours; the rest goes under *Other*.
- **Date** – which date determines whether something falls within the period, for example report date, resolved date or closed date.
- **Period** – from *Today* to *Last year*, *All time* or a *Custom period* with a start and end date.
- **Filters** – with *Add filter* you limit the report to certain values, for example only open tickets or one operator group.
- **View** – *Bar chart*, *Stacked bars*, *Line chart*, *Pie chart* or *Table only*. Below that you choose the sorting (*By value* or *By order*), a maximum (*All* or *Top 5* to *Top 100*) and *Hide empty values*.

## Measures and dates per source

Which measures, dates and divisions you can choose depends on the source. You only see the sources you have permissions for yourself: tickets with read permission for first-line or second-line tickets; changes, problems, assets, tasks and knowledge articles with read permission for that module; and the portal sources with the permission *Self-service portal: settings*.

| Source | Measures | Date |
| --- | --- | --- |
| Tickets | Number of tickets, Average duration (hours), % resolved on time, Time spent (hours), Average number of stars, Number of ratings, % satisfied (4 or 5 stars) | Report date, Resolved date, Closed date, Feedback date |
| Changes | Number of changes, Average duration (days), Time spent (hours), Costs | Request date, Implementation date, Closing date |
| Problems | Number of problems, Number of linked tickets, Average duration (days), Time spent (hours) | Creation date, Resolved date, Closed date |
| Asset register | Number of assets, Number of tickets on the object | Creation date |
| Knowledge articles (views) | Number of views, Number of different knowledge articles | Viewed on |
| Tasks | Number of tasks, % completed on time, Time spent (hours) | Starting date, Completion date |
| Time spent (tickets) | Time spent (hours), Number of registrations | Date registered |
| Self-service portal (visits) | Unique visitors, Page views | Date |
| Self-service portal (search terms) | Number of searches | Searched on |

- For **tickets** you can also group, split or filter by *Status (open/resolved)*, *Resolved on time*, *Past target date (open)*, *Is a major incident*, *Sub-ticket*, *Impact*, *Urgency*, *Subcategory* and *Requester site*, among others.
- For **changes** by *Phase*, *Kind (simple/extended)*, *Change type*, *Coordinator*, *Template* and *Urgent change*, among others.
- For **problems** by *Known error*, *Problem type*, *Problem owner* and *Object*, among others.
- For **assets** by *Asset type*, *Status* (operational or not), *Determine status* (automatic or manual) and *Archive status*. Archived assets only count if you choose *Archive status* as a filter, grouping or split.
- For **knowledge articles** by *Knowledge article*, *Folder* and *Viewed by* (operator or self-service portal).

A measure that is an average or a percentage (such as duration or % resolved on time) is not added up in the total row but calculated across all cards together.

## Saving and sharing

- **Save as…** – saves the report under a name of your own in *My reports*. You also save an adjusted standard report this way.
- **Save** – updates your own report after you have changed something.
- **Shared with colleagues** – puts a saved report in *Shared reports*, so colleagues with read permission also see it. You need *Write* for this.
- Use the bin to delete a report.

## Exporting and printing

- **Export** – downloads the report's table as a CSV file that you can open directly in Excel. The file is named after the report with today's date and contains the groups, the splits and a total row.
- **Print** – prints the report or saves it as a PDF via your browser.

## Tips

- Archived tickets do not count in reports.
- The export contains the figures from the table, not the individual tickets. If you want to see the cards themselves, click through in the chart or table.
- For duration or *% resolved on time*, choose the resolved date as the date. You then measure the tickets that were completed in the period.

## See also

- [Permission groups: deciding who can do what](/people/permission-groups)
- [Priority matrix and durations (SLA)](/tickets/priority-matrix)
- [Setting up categories and the default operator group](/tickets/categories)
- [Registering time spent and asking for it](/tickets/time-spent)
