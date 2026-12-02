---
title: "Adding and inviting a new operator"
description: "Give a colleague access to the operator workspace: create an operator card, choose tasks and groups, and send the invitation that lets the colleague set their own password."
source: "KI 000034"
---

# Adding and inviting a new operator

An operator is someone who works in the operator workspace of TicketFox: picking up tickets, carrying out changes or managing knowledge articles. In TicketFox an operator is always linked to a **person**. The person card holds the details (name, email, department) and the login details; the operator card controls access, tasks and groups. What someone is allowed to do comes from the permission groups.

## Before you start

- You need the permission *Create* on **Operators** (section Administration in the permission group).
- The colleague must exist as a person, with an email address. If the person doesn't exist yet, create them first.
- Know which operator group(s) the colleague will join. Most permissions come from there.

## Step 1: create the operator card

1. Open the person card and choose **Create → Operator card** at the top right. Or go via main menu → **New ▸ Management → Operator** and choose the person under **Linked person**.
2. The operator logs in with the details from the person card. The login name is in the **Login** block there. If it is empty, the person's email address is the login name; the employee number works too.
3. Leave **Has access** on (on by default). Without this checkbox the operator can't log in.
4. Under **Tasks**, choose what the colleague does. By default *First-line ticket operator* and *Second-line ticket operator* are on. Other tasks include *Change operator*, *Knowledge base manager*, *Installer*, *External help desk party* and *Account manager*. Tasks determine in which choice lists the operator appears.
5. Click **Save**.

## Step 2: link groups

After saving, the tabs appear on the operator card. Use the **Link** button there:

- **Operator groups** – the teams the colleague belongs to. The permission groups of those teams also apply to the colleague.
- **Permission groups** – permissions you give directly to this person, separate from a team. Only use this for exceptions.
- **Permission groups via operator groups** – for checking only: which permission groups come along via the teams.
- **Permissions** – the sum of everything. This shows what the operator is ultimately allowed to do.

## Step 3: send the invitation

Straight after saving a new operator, the **Send invitation** tab opens. TicketFox never sends an invitation by itself; you decide when.

1. Check the recipient under **To** and, if you like, the subject.
2. Adjust the text if you want, for example with a personal welcome line. Leave `[Link]` in place: when sending, it becomes the *Set password* button.
3. Click **Send** (or Ctrl+Enter).

The colleague receives an email with the login name, the address of your environment and a personal link to set a password. The link is valid for **60 minutes**.

## Tips

- If your environment uses single sign-on with the setting *SSO only* for operators, an invitation is not needed. The colleague logs in with their own work account; TicketFox matches on email address.
- Has the link expired? On the operator card choose **More → Send email → Reset link**, or on the person card click the key button in the **Login** block and choose **Email reset link**. You need the permission *Set / reset operator passwords* for this. In that window you can also set a one-time password straight away; the colleague then chooses their own password the first time they log in.
- The password of a SaaS Admin can only be changed by another SaaS Admin.
- You can also change details such as name, phone and department on the operator card; they are saved on the person card.
- Colleague leaving? Archive the operator card or turn off **Has access**. You can't archive yourself, and there must always be at least one active SaaS Admin left.

## Common problems

- **"This person does not have an email address yet. …"** – first add an email address to the person card. The operator uses it to log in and receives the invitation there.
- **"This person's email address is already used by another operator."** – check whether the colleague already has an (archived) operator card.
- **"This login name is already in use."** (on the person card) – another person already has this login name. Choose a different one or leave the field empty.
- **The colleague sees almost nothing after logging in** – no operator group or permission group has been linked yet. Check the **Permissions** tab.
- **"This operator cannot sign in."** when sending an invitation – *Has access* is off or the card is archived.

## See also

- [Creating persons, organisations and sites](/people/people-organisations-sites)
- [Operator groups and automatic assignment](/people/operator-groups)
- [Permission groups: deciding who can do what](/people/permission-groups)
- [Setting up single sign-on (SSO) with Microsoft Entra ID](/security/sso-microsoft-entra)
- [Account blocked or password forgotten](/security/account-locked)
- [Setting a one-time password for an operator or person](/security/one-time-password)
