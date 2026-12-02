---
title: "Login settings: password policy, two-step verification and automatic logout"
description: "An explanation of all security settings for signing in: required two-step verification, automatic logout, locking after failed attempts, &#34;Forgot password&#34; and the password policy."
source: "KI 000019"
---

# Login settings: password policy, two-step verification and automatic logout

In the login settings you decide how strict TicketFox is when people sign in. You set whether operators must use two-step verification, after how much inactivity they are logged out, when an account is temporarily locked and which requirements passwords must meet. You set up single sign-on (SSO) on the same page; that is described on separate pages.

## Before you start

- You need the permission *Login and security (login settings, password policy, SSO)* (write), under *Administration*.
- Go to the main menu (TicketFox logo) → **Settings** → **Functional settings → Login settings**. You can also type in the *Search for a setting…* field, for example "password" or "2fa".
- Changes take effect immediately after **Save** (Ctrl+S).

## Operators block

- **Require two-factor authentication** – off by default. If this is on, every operator without two-step verification must set it up first. Until then, after signing in they only get to the page where they turn on two-step verification. People who sign in via SSO are exempt: the identity provider handles the second factor there. Recommended: on.
- **Log out automatically after (minutes inactive)** – default 480 minutes (8 hours), adjustable from 15 to 10,080 minutes (7 days). After this time without activity, the operator has to sign in again.
- **Login attempts before the account is temporarily locked** – default 5, adjustable from 3 to 20.
- **Account locked after too many attempts (minutes)** – default 3 minutes, adjustable from 1 to 120. Applies to operators and the self-service portal, because it's the same account.
- **"Forgot password" for operators** – on by default. If you turn this off, the *Forgot password?* link no longer appears on the operator login screen. Useful if everyone signs in via SSO.
- **Hide whether user details exist** – on by default. With "Forgot password", everyone gets the same message, whether the email address is known or not. That way nobody can find out which email addresses have an account.

## Password policy block

The policy applies to every new or changed password: when an operator changes their own password, with a reset link, when an administrator sets a password, and for portal passwords. Existing passwords stay valid until they are changed.

The requirements are shown wherever someone chooses a password and are ticked off while typing. See [Set a one-time password for an operator or person](/security/one-time-password).

- **Minimum length** – default 12 characters, adjustable from 8 to 64.
- **Upper and lower case letters required** – on by default.
- **Digit required** – on by default.
- **Special character required** – off by default.
- **Reject leaked passwords (checked anonymously via Have I Been Pwned)** – on by default. TicketFox checks whether the password appears in a known data breach. The password itself is not sent, only the start of an irreversible fingerprint (hash) of it. Leave this on.

## How locking works

- TicketFox counts failed attempts per account. All login names of an account count together: email address, employee number and the portal login name.
- When the maximum is reached, the user sees: *"Too many failed login attempts. Try again in … minutes, or ask the service desk to reset your login attempts."*
- After the set time, they can try again. An administrator can lift the lock straight away via **More → Reset login attempts** on the operator or person card.

## Tips

- Length makes a password stronger than special characters. A minimum of 12 or more, combined with the leaked-password check, is a good basis.
- Only turn on **Require two-factor authentication** after you've told operators they need an authenticator app.
- A short logout time is more secure, but operators then have to sign in more often. 480 minutes covers a working day.

## See also

- [Your own account: password, two-step verification, passkey and display](/getting-started/your-account)
- [Account locked or password forgotten](/security/account-locked)
- [Set up single sign-on (SSO) with Microsoft Entra ID](/security/sso-microsoft-entra)
- [Single sign-on with Authentik, Google or another OpenID Connect provider](/security/sso-openid-connect)
