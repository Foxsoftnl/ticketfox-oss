---
title: "Set a one-time password for an operator or person"
description: "Set a temporary password that an operator or requester uses to sign in once, after which they choose their own password. With an explanation of the password requirements that are ticked off while typing."
source: "KI 000071"
---

# Set a one-time password for an operator or person

Sometimes you want to give someone a password straight away, for example a new colleague on their first day or a customer on the phone. With a one-time password, that person signs in once with the password you set and then immediately chooses their own. That way nobody else knows the password that is used from then on.

## Before you start

- For an operator: the permission **Set / reset operator passwords**. Only another SaaS Admin can set the password of a SaaS Admin.
- For a person (self-service portal): write access to **Persons**.

## Step by step

1. Open the person card. An operator signs in with the details of their person card, so you start here for an operator too.
2. In the **Login** block, click the key button next to **Login name**. For an operator the **Password** window opens; for a person without an operator card, the **Portal password** window.
3. Enter a password, or click *Generate strong password*.
4. Tick **One-time password: let them choose their own password when logging in for the first time**. For an operator this is ticked by default; for a person it's unticked by default.
5. Click **Set** and pass the password on securely, for example by phone.

## What does the user see?

1. The user signs in with their login name and the one-time password.
2. Straight after that, the **Choose a new password** screen appears: *You signed in with a one-time password. Choose your own password to continue.*
3. The user fills in **New password** and **Confirm password** and clicks **Save password**.
4. Only then can they continue working. The new password must be different from the one-time password.

This works the same for operators in TicketFox and for requesters in the self-service portal.

## Password requirements on screen

Wherever someone chooses a password, the requirements from the password policy are shown below the field. TicketFox ticks them off while typing, so it's immediately clear what's still missing. The requirements are shown in these places:

- the *Choose a new password* screen after a one-time password;
- the page after a reset link or login link;
- your own account under **Settings → Security**;
- the profile in the self-service portal;
- the Password or Portal password window on the person card.

You set which requirements apply under **Settings → Functional settings → Login settings**, block **Password policy**:

| Requirement | Default |
| --- | --- |
| At least … characters | 12 |
| An uppercase and a lowercase letter | On |
| A digit | On |
| A special character (e.g. ! ? # @) | Off |

## Prefer a link?

If you don't need to pass on the password yourself, use **Email reset link** (operator) or **Email login link** (person) in the same window. The user then receives an email and chooses a password themselves.

## Common problems

- **Choose a password other than the one-time password.** – the user entered the one-time password again. Choose a different password.
- **The two passwords do not match.** – New password and Confirm password are different.
- **The password is rejected** – a requirement hasn't been ticked off yet, or the password appears in a known data breach.
- **You don't see a key button** – you don't have the permission to set this password.

## See also

- [Login settings: password policy, two-step verification and automatic logout](/security/login-settings)
- [Account locked or password forgotten](/security/account-locked)
- [Add and invite a new operator](/people/add-operator)
- [Give requesters access to the self-service portal](/self-service-portal/access-for-requesters)
