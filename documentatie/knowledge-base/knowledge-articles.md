---
title: "Create knowledge articles and publish them in the self-service portal"
description: "Write knowledge articles, organise them in folders and make them visible to requesters in the self-service portal. Covers the fields, the status, availability in the portal and the knowledge base settings."
source: "KI 000040, kennis-aanvulling-ki-000040-beschikbaar-voor, kennis-aanvulling-ki-000040-bijlagen-en-koppelingen"
---

# Create knowledge articles and publish them in the self-service portal

A knowledge article is a short explanation or solution for a question that comes up regularly. Operators get knowledge articles as suggestions in a ticket, and requesters can find them themselves in the knowledge base of the self-service portal. Good knowledge articles save tickets and time.

Every knowledge article automatically gets a number, for example `KI 0012`. You can search by that number, both in TicketFox and in the portal.

## Before you start

- For knowledge articles you need the *Knowledge articles* permission (Create and Write; there are separate actions for archiving and deleting).
- To create, rename and archive folders and for the settings you need the *Folders and knowledge base settings* permission.
- The *Knowledge base (knowledge articles and news)* feature must be switched on. If you want to show knowledge articles in the portal, the *Self-service portal* feature must be switched on too.

## Create folders

Knowledge articles always live in a folder. Think in advance about a structure requesters will understand, for example by topic or by application.

1. Open **Main menu → Overview ▸ Knowledge ▸ Knowledge**, or the *Knowledge* button in your sidebar.
2. In the **Folders** panel, click **+** (*New folder*) for a top-level folder. For a subfolder, use the plus next to an existing folder (*Subfolder*).
3. Type the name and press **Enter**. Press **Esc** to cancel.

- Folders go at most three levels deep: folder → subfolder → subfolder.
- Use *Rename* to change the name.
- You can only archive an empty folder (*Archive empty folder*). Move the knowledge articles and subfolders first. If you switch on the *Archived* filter, you can bring back an archived folder with *Restore folder*.

## Create a knowledge article

1. In the overview, click **New knowledge article**, or choose **Main menu → New ▸ Knowledge ▸ Knowledge article**. If you are in a folder, that folder is filled in already.
2. On the **General** tab, fill in the fields (see below).
3. On the **Publish** tab, set whether the knowledge article appears in the portal.
4. On the **Information** tab, choose the **Maintainer** and the **Status**.
5. Click **Save** or press **Ctrl+S**.

## The fields on the General tab

- **Title** (required) – short and specific, preferably in the requester's own words. For example "Printer shows a paper jam" instead of "HP faults".
- **Parent folder** (required) – the folder the knowledge article is in. Type to autocomplete.
- **Description** – the problem or question, as a requester would describe it. This is also the summary in search results.
- **Content** – the solution or answer. Use headings, numbered steps and, where it helps, a table. The **Insert table** button in the toolbar adds a table; with the cursor in it, you change it with **+ row**, **+ column**, **− row**, **− column** and **Remove table**. Tables are also visible in the self-service portal.
- **Note for operators** – extra information that only operators see, for example what to check before giving the solution. This field is never visible in the portal.
- **Keywords** – extra search terms, separated by commas. Think of synonyms, brand names and common misspellings. Keywords carry a lot of weight in the suggestions in tickets.

## Publish in the self-service portal

On the **Publish** tab you choose one of three options. A new knowledge article is set to *Not available* by default.

- **Not available in the self-service portal** – only operators see it.
- **Available in the self-service portal** – requesters can find it.
- **Available in the self-service portal for a set period** – fill in the dates *From* and *up to and including*. Outside that period the knowledge article is not visible in the portal.

Below the title of the knowledge article you always see which option is active. In the overview this is shown in the *SSP* column.

A knowledge article is only visible in the portal if it meets all of these conditions:

- It is set to *Available*, or the period is running.
- The status is not *Draft* and not *Obsolete*. Drafts are never visible in the portal, even if they are already set to Available.
- It is not archived.
- *Show knowledge articles and news* is switched on in the portal settings (*Settings → Module settings → Self-service portal → General*).

## Available to

If a knowledge article is in the self-service portal, you choose on the **Publish** tab under **Available to** who sees it:

- **Everyone** – everyone with access to the self-service portal. This is the default.
- **Specific** – choose one or more **organisations**, **sites** and/or **person groups**.

A person sees the knowledge article if they belong to one of the chosen organisations or sites. If you also chose a person group, they must also be in one of those person groups. If you only choose person groups, only the person group counts.

Anyone outside the target group doesn't see the knowledge article anywhere in the portal: not in the knowledge base, not in search, not on the home page and not on a form. A direct link shows a message that the page doesn't exist. Operators always see the knowledge article in the workspace; in the knowledge overview, the *SSP* column then shows *Only: …* with the target group.

The target group applies per knowledge article, not per folder. If you also want to show tiles per group on the portal home page, use *Visible to* in the SSP designer (see [Lay out the portal home page (SSP designer)](/self-service-portal/portal-designer)).

## Status

- **Draft** – still being worked on. Never visible in the portal.
- **In use** – ready and usable. Set a knowledge article to this status as soon as it is finished.
- **Marked for review** – still usable, but stands out in the overview so the maintainer checks it. The *Marked for review* filter shows only these knowledge articles.
- **Obsolete** – no longer valid. No longer appears as a suggestion or in the portal.

## What the requester sees

In the portal, the requester browses the knowledge base by folder: first the top-level folders, then the subfolders and knowledge articles, with a breadcrumb trail at the top. Folders without visible knowledge articles are not shown. Each knowledge article shows its number. In the search field *Search the knowledge base or by knowledge article number…* the requester can search by words or by number, such as `KI 0012`, `ki12` or just `12`.

## Use knowledge articles in tickets and forms

- In a ticket, the *Knowledge articles* panel with *Suggestions for this ticket* is at the bottom right. It fills itself based on the description, the request and the actions. **Apply** puts the solution in the action field and links the knowledge article to the ticket. Use *Useful* and *Not useful* to give feedback.
- You can link knowledge articles to a form in the portal ("maybe this already helps"). The requester sees them before logging a ticket.
- In the **Objects** block you link the knowledge article to assets. The asset card then shows the knowledge article among the events.
- On the **Information** tab you see how often operators have viewed the knowledge article, the feedback and the tickets it is linked to.

## Add attachments

You can attach files to a saved knowledge article, for example a PDF manual or a form. The **Attachments** block is on the **General** tab, below the keywords.

1. Save a new knowledge article first; the Attachments block then appears.
2. Click **Add attachment** and choose one or more files (at most 20 at a time, each at most 25 MB).
3. Use the bin (*Delete attachment*) to remove an attachment.

A PDF or image opens in the browser, other files are downloaded. If the knowledge article is in the self-service portal, the requester can download the attachments there too. You can't add attachments to an archived knowledge article.

## Link to problems, changes and activities

- On a problem or change you link knowledge articles on the **Links → Knowledge articles** tab, for example the workaround for a known error or the manual for a new feature. Click a linked knowledge article to open it.
- If the knowledge article is linked to a change activity, the General tab shows the **Activities** block with those activities.
- On a ticket you see the linked knowledge articles on the **Links** tab. The **Information** tab of the knowledge article lists the *Linked tickets*.

## A knowledge article on your home page

With the **Knowledge article** widget you put a whole knowledge article on the operators' home page, for example a work instruction or outage procedure. The widget doesn't show a knowledge article with the status *Obsolete* or one that is archived.

## Feedback and popularity

- Operators give *Useful* and *Not useful* in the *Knowledge articles* panel of a ticket. Requesters don't give feedback in the portal. On the Information tab you see the totals under **Feedback**.
- The **Viewed in the operator section** block counts this week, last week, the last 30 days and the total.
- Reading in the portal is counted too. The *Popular knowledge articles* widget in the portal shows the most viewed knowledge articles of the last 90 days.

## Knowledge base settings

Go to **Main menu → Settings → Module settings → Knowledge management → General**.

- **Prefix** – default `KI`.
- **Space between prefix and number** – on by default (`KI 0001`).
- **Number of digits** – default 4.
- **Start number** – default 1. Existing numbers stay as they are; new knowledge articles count on from the highest number with this prefix, or from the start number if that is higher.
- **Status of a new knowledge article** – Draft, In use (default) or Marked for review. Choose Draft if new knowledge articles need to be checked first.
- **Automatically mark knowledge articles for review if they have not been updated for this long** – after how many months without changes a knowledge article is set to Marked for review. 0 means never (default).

## Archive and delete

Via **More** on the knowledge article you choose **Archive** (undo with *More → Unarchive*) or **Delete**. Deleting is permanent: the links with tickets and problems disappear too. Archiving is usually the better choice.

## Tips

- Check *Settings → Module settings → Self-service portal → Search terms* regularly. There you see what requesters searched for in the last 90 days and what they didn't find. Those are good topics for new knowledge articles or extra keywords.
- Write one topic per knowledge article. A short article is found more easily than a long one covering five topics.
- Use the note for operators for internal details, so the content stays suitable for requesters.

## Common problems

- **A requester can't find a knowledge article.** Cause: it is still a Draft, it is set to Not available, the period has ended, the requester is outside the target group under *Available to*, or it is Obsolete or archived. Solution: check the status on the Information tab and the options on the Publish tab.
- **There is no knowledge base in the portal.** Cause: *Show knowledge articles and news* is off in the portal settings, or the Knowledge base feature is off. Solution: switch both on.
- **The Publish tab is missing.** Cause: the Self-service portal feature is off. Solution: switch the feature on via *Features (on/off)*.
- **A folder can't be archived.** Cause: it still contains knowledge articles or subfolders. Solution: move them to another folder first.

## See also

- [Post news items](/knowledge-base/news)
- [Link objects to problems, change activities and knowledge articles](/assets/link-to-problems-changes-knowledge)
- [Create services and forms in the self-service portal](/self-service-portal/services-and-forms)
- [Switch on and set up the self-service portal](/self-service-portal/set-up)
- [Switch features (modules) on or off](/getting-started/modules)
