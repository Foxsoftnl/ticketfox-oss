---
title: "Account locked or password forgotten"
description: "What to do when an operator or requester can no longer sign in: lift a temporary lock, send a new password or a login link, and fix common causes."
source: "KI 000020"
---

# Account locked or password forgotten

If someone can't sign in, there's usually one of these causes: the account is temporarily locked after too many failed attempts, the password has been forgotten, access is turned off, or with single sign-on the email address doesn't match. Below you'll find what you can do in each situation.

## Before you start

- Resetting login attempts on an operator card: permission *Operators* (write). On a person card: permission *Persons* (write).
- Setting an operator's password or sending a reset link: permission *Set / reset operator passwords*.
- A person's portal password or login link: permission *Persons* (write).

## Account temporarily locked

After too many failed attempts (default 5), an account is locked for a few minutes (default 3). The user sees: *"Too many failed login attempts. Try again in … minutes, or ask the service desk to reset your login attempts."* The lock applies to both the operator side and the portal, and to all login names of the account (email address, employee number, portal login name).

1. Waiting solves it automatically.
2. To unlock straight away: open the operator or person card and choose **More → Reset login attempts**. If the account is locked, it shows how long is left, for example *(blocked, 2 min left)*.

You set the number of attempts and the duration in the [login settings](/security/login-settings).

## Operator has forgotten their password

- Themselves: on the operator login screen via **Forgot password?**. This link is only shown if *"Forgot password" for operators* is on and the operator doesn't sign in via SSO only.
- By an administrator: an operator signs in with the details of their person card. So open the person card and, in the **Login** block, click the key button next to **Login name**. In the **Password** window you can:
    - enter a **New password** or **Generate strong password** and click **Set**. With the *One-time password* tick box, the operator chooses a new password themselves the first time they sign in. Pass the password on securely. The operator is then no longer automatically signed in on other devices.
    - click **Email reset link**. The email first opens as a tab so you can adjust it. The operator then chooses a new password themselves.
- The password policy from the login settings also applies to passwords set by an administrator.

## Operator can't enter a two-step code

If the phone with the authenticator app is lost, the operator can choose to sign in with a recovery code on the two-step code screen. Each recovery code works once. Afterwards, they set up two-step verification again in their own account.

If they have no recovery codes left either, an administrator can reset two-step verification:

1. Open the operator card and click **More**.
2. Choose **Reset two-step verification**. This option is only shown if the operator has two-step verification turned on.
3. The operator then signs in with just their password. If two-step verification is required, they are asked to set it up again straight away.

You need the permission **Set / reset operator passwords** for this. Only another SaaS Admin can reset the two-step verification of a SaaS Admin. Every reset is recorded in the audit log.

## Requester can't get into the portal

1. Open the person card and check in the **Self-service portal** block whether **Access** is on. With the setting *Every person with an email address or portal password* this isn't needed, but there must then be an email address or portal password.
2. Check that the email address is correct. Archived persons can never sign in.
3. In the **Login** block, click the key button next to **Login name**. You can set a **Portal password** (optionally as a one-time password), remove it, or send a login link with **Email login link**. A login link works for 20 minutes and only once.
4. The requester can also choose *No password or forgotten it? Send me a login link* on the portal login screen (if signing in with a login link is enabled).

If a person is linked to an operator, it's one account. The key button then opens the operator's **Password** window: that password also applies to the portal.

## Single sign-on fails

- **"There is no operator with email address … who is allowed to sign in."** – The email address at Microsoft (or another provider) differs from the address in TicketFox, the operator is archived, or *Has access* is off. Correct the email address or turn on access.
- **"You do not (yet) have access to the self-service portal with …"** – There's no active person with this email address, or the person has no portal access.
- **"Sign-in is via …"** – Operators can only sign in via SSO. Only administrators can then still sign in with a password via *Emergency access for administrators*, if it's turned on.

## See also

- [Login settings: password policy, two-step verification and automatic logout](/security/login-settings)
- [Your own account: password, two-step verification, passkey and display](/getting-started/your-account)
- [Set a one-time password for an operator or person](/security/one-time-password)
- [Give requesters access to the self-service portal](/self-service-portal/access-for-requesters)
- [Add and invite a new operator](/people/add-operator)
- [Set up single sign-on (SSO) with Microsoft Entra ID](/security/sso-microsoft-entra)
