---
title: "Your own account: password, two-factor authentication, passkey and appearance"
description: "Managing your own account: name, email address and language, changing your password, setting up two-factor authentication and passkeys, and choosing the appearance."
source: "KI 000016"
---

# Your own account: password, two-factor authentication, passkey and appearance

Besides the settings of the whole environment, every operator has settings for their own account. Here you change your name, email address and language, change your password, secure your account with two-factor authentication or a passkey, and choose the appearance. These settings only apply to you.

## Where to find it

Click your **avatar** (the circle with your initials) at the top right and choose **Settings**. On the left you see three pages: **Profile**, **Security** and **Appearance**.

## Profile

- **Name** – your full name as colleagues and requesters see it.
- **Email address** – the address you log in with and where you receive mail.

Click **Save** to keep the change.

If your environment has more than one language, choose under **Language** which language you see TicketFox in. This only applies to you.

## Changing your password

1. Go to **Security**.
2. Enter your **Current password**. The requirements are shown under the field for the new password; they are ticked off as you type.
3. Enter your new password twice, under **New password** and **Confirm password**.
4. Click **Save**.

The new password must meet your organisation's password policy. By default that is at least 12 characters, with upper and lower case letters and a digit. Passwords known from data breaches are refused. Your administrator can change this policy.

## Setting up two-factor authentication

With two-factor authentication you enter, besides your password, a code from an authenticator app on your phone when you log in, for example Microsoft Authenticator or Google Authenticator. Even if someone knows your password, they then cannot log in.

1. Go to **Security** and, under *Two-factor authentication*, click **Enable 2FA**.
2. Scan the QR code with your authenticator app. If scanning does not work, enter the key below the QR code manually in the app. Click **Continue**.
3. Enter the 6-digit code from the app and confirm.
4. Click **Show recovery codes** and keep the recovery codes in a safe place, for example in a password manager. With a recovery code you can get back in if you lose your phone. Each code works once.

If your recovery codes have run out or are no longer safe, create new ones with **Create new codes**. The old codes then stop working. With **Disable 2FA** you turn two-factor authentication off again. If your organisation has made it mandatory, you must set it up again straight away.

## Passkeys

With a passkey you log in without a password, using your fingerprint, face recognition, your device PIN or a security key.

1. Go to **Security** and find the *Passkeys* block.
2. Give the passkey a recognisable name under **Passkey name**, for example the name of your laptop or phone.
3. Click **Register passkey** and follow the steps of your browser or device.

On the login screen, you then choose **Log in with passkey**. A passkey you no longer use, for example from an old device, can be removed in the same block with **Delete passkey**.

## Appearance

On the **Appearance** page, choose *Light*, *Dark* or *System*. With System, TicketFox follows your computer's setting. You can also switch quickly via your avatar (*Dark mode* or *Light mode*) or with **Ctrl+D**.

With **Compact mode**, the input fields on cards (such as Requester and Details) are less tall and closer together, so more fits on the screen at once. You can also turn this on or off via your avatar.

Under **Timeline** is the checkbox **Show system actions**. If you clear it, the timeline of tickets, changes, problems and activities only shows the request, actions and replies. See [Showing or hiding system actions in the timeline](/tickets/system-actions-in-timeline).

## Two-factor authentication required

If your organisation has made two-factor authentication mandatory and you have not set it up yet, you are automatically sent to **Security** after logging in. You can only continue working once you have set it up. If you log in via single sign-on, this does not apply: your own identity provider then handles the second step.

## Common problems

- **The new password is refused.** Cause: it does not meet the password policy or appears in a known data breach. Solution: choose a longer, unique password. The error message under the field says what is missing.
- **The code from the app is not accepted.** Cause: usually your phone's clock is out of sync. Solution: set the time on your phone to automatic and try a new code.
- **Lost your phone.** Log in with one of your recovery codes and set up two-factor authentication again. If you have no recovery codes left, ask your administrator for help.
- **You do not see a Two-factor authentication or Passkeys block.** Cause: this option is not available in your environment. Solution: contact your administrator.

## See also

- [Login settings: password policy, two-factor authentication and automatic logout](/security/login-settings)
- [Account locked or password forgotten](/security/account-locked)
- [Keyboard shortcuts in TicketFox](/getting-started/keyboard-shortcuts)
- [Finding your way in TicketFox: main menu, sidebar and tabs](/getting-started/navigating)
